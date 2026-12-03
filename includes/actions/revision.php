<?php
/** Fitur revisi: akun petugas, penugasan Admin, dan dokumen permohonan. */

/** Simpan dokumen pendukung pendaftaran Kepala Desa pada bucket privat. */
function upload_village_registration_files(PDO $pdo, int $userId, array $files): void {
    $baseUrl = rtrim((string)(getenv('SUPABASE_URL') ?: ''), '/');
    $serviceKey = (string)(getenv('SUPABASE_SERVICE_ROLE_KEY') ?: '');
    if ($baseUrl === '' || $serviceKey === '') throw new RuntimeException('Unggah dokumen belum dikonfigurasi pada server.');
    $names = $files['name'] ?? [];
    $validNames = array_filter($names, static fn($name) => trim((string)$name) !== '');
    if (count($validNames) > 5) throw new RuntimeException('Maksimal 5 dokumen pendaftaran dapat diunggah.');
    $allowed = ['application/pdf'=>'pdf', 'image/jpeg'=>'jpg', 'image/png'=>'png'];
    for ($i = 0; $i < count($names); $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Dokumen pendaftaran gagal diunggah.');
        $size = (int)$files['size'][$i];
        if ($size < 1 || $size > 5 * 1024 * 1024) throw new RuntimeException('Ukuran setiap dokumen maksimal 5 MB.');
        $tmp = $files['tmp_name'][$i];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset($allowed[$mime])) throw new RuntimeException('Format dokumen hanya PDF, JPG, atau PNG.');
        $original = basename((string)$files['name'][$i]);
        $path = 'registrasi-kepala-desa/' . $userId . '/' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        $bytes = file_get_contents($tmp);
        if ($bytes === false) throw new RuntimeException('Berkas pendaftaran tidak dapat dibaca.');
        $ch = curl_init($baseUrl . '/storage/v1/object/dokumen-permohonan/' . $path);
        curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$bytes, CURLOPT_RETURNTRANSFER=>true, CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$serviceKey, 'apikey: '.$serviceKey, 'Content-Type: '.$mime, 'x-upsert: false'], CURLOPT_TIMEOUT=>45]);
        $response = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($response === false || $http < 200 || $http >= 300) throw new RuntimeException('Supabase Storage menolak dokumen pendaftaran (HTTP '.$http.'). '.$error);
        $q = $pdo->prepare('INSERT INTO dokumen_registrasi_kepala_desa (id_user,nama_asli,storage_bucket,storage_path,mime_type,ukuran_bytes) VALUES (?,?,?,?,?,?)');
        $q->execute([$userId, $original, 'dokumen-permohonan', $path, $mime, $size]);
    }
}

function action_create_officer(PDO $pdo, array $u, int $appId): void {
    require_role(['admin_pakar']);
    $name=trim((string)($_POST['nama_petugas'] ?? ''));
    $username=trim((string)($_POST['username_petugas'] ?? ''));
    $password=(string)($_POST['password_petugas'] ?? '');
    $headId=(int)($_POST['id_kepala_desa'] ?? 0);
    if ($name==='' || mb_strlen($name)>100) throw new RuntimeException('Nama petugas wajib diisi (maksimal 100 karakter).');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/',$username)) throw new RuntimeException('Username petugas harus 3–50 karakter.');
    if (strlen($password)<8) throw new RuntimeException('Password petugas minimal 8 karakter.');
    $head=$pdo->prepare("SELECT id_user,nama_desa,kecamatan_desa,kabupaten_desa,provinsi_desa FROM users WHERE id_user=? AND role='masyarakat' AND jenis_akun='kepala_desa' AND status_verifikasi='terverifikasi'");
    $head->execute([$headId]); $village=$head->fetch();
    if (!$village) throw new RuntimeException('Pilih akun Kepala Desa yang sudah terverifikasi.');
    $q=$pdo->prepare('SELECT 1 FROM users WHERE username=? LIMIT 1'); $q->execute([$username]);
    if ($q->fetchColumn()) throw new RuntimeException('Username sudah digunakan.');
    $q=$pdo->prepare("INSERT INTO users (nama,username,password_hash,role,jenis_akun,status_verifikasi,id_kepala_desa,nama_desa,kecamatan_desa,kabupaten_desa,provinsi_desa) VALUES (?,?,?,'petugas','warga','terverifikasi',?,?,?,?,?)");
    $q->execute([$name,$username,password_hash($password,PASSWORD_DEFAULT),$headId,$village['nama_desa'],$village['kecamatan_desa'],$village['kabupaten_desa'],$village['provinsi_desa']]);
    flash('Akun petugas berhasil dibuat dan dikaitkan dengan desa '.$village['nama_desa'].'.');
    redirect_to('dashboard');
}

function action_assign_officer(PDO $pdo, array $u, int $appId): void {
    require_role(['admin_pakar']);
    $officerId=(int)($_POST['id_petugas_tujuan'] ?? 0);
    if ($appId<1 || $officerId<1) throw new RuntimeException('Permohonan dan petugas wajib dipilih.');
    $pdo->beginTransaction();
    try {
        $q=$pdo->prepare("SELECT * FROM permohonan WHERE id_permohonan=? AND status IN ('menunggu_petugas','perlu_perbaikan') FOR UPDATE");
        $q->execute([$appId]); $app=$q->fetch();
        if (!$app) throw new RuntimeException('Permohonan tidak tersedia untuk penugasan.');
        $q=$pdo->prepare("SELECT id_user,nama,id_kepala_desa,nama_desa,kecamatan_desa,kabupaten_desa,provinsi_desa FROM users WHERE id_user=? AND role='petugas'");
        $q->execute([$officerId]); $officer=$q->fetch();
        if (!$officer || empty($officer['id_kepala_desa'])) throw new RuntimeException('Petugas belum terhubung dengan akun Kepala Desa.');
        $same = mb_strtolower(trim((string)$app['desa']))===mb_strtolower(trim((string)$officer['nama_desa']))
            && mb_strtolower(trim((string)$app['kecamatan']))===mb_strtolower(trim((string)$officer['kecamatan_desa']))
            && mb_strtolower(trim((string)$app['kabupaten_kota']))===mb_strtolower(trim((string)$officer['kabupaten_desa']))
            && mb_strtolower(trim((string)$app['provinsi']))===mb_strtolower(trim((string)$officer['provinsi_desa']));
        if (!$same) throw new RuntimeException('Petugas hanya dapat ditugaskan untuk permohonan dari kabupaten/kota dan provinsi wilayah tugasnya.');
        $up=$pdo->prepare("UPDATE permohonan SET id_petugas=?,id_admin_penugas=?,tanggal_penugasan=NOW(),status='menunggu_petugas' WHERE id_permohonan=?");
        $up->execute([$officerId,(int)$u['id_user'],$appId]);
        log_application_history($pdo,$appId,(int)$u['id_user'],'petugas_ditugaskan','Admin menugaskan '.$officer['nama'].' untuk survei.',null,['id_petugas'=>$officerId]);
        $pdo->commit();
    } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    flash('Petugas berhasil ditugaskan.');
    redirect_to('dashboard');
}

function upload_application_files(PDO $pdo, int $applicationId, int $userId): void {
    if (empty($_FILES['dokumen_pendukung']) || !is_array($_FILES['dokumen_pendukung']['name'] ?? null)) return;
    $baseUrl=rtrim((string)(getenv('SUPABASE_URL') ?: ''),'/');
    $serviceKey=(string)(getenv('SUPABASE_SERVICE_ROLE_KEY') ?: '');
    if ($baseUrl==='' || $serviceKey==='') throw new RuntimeException('Unggah dokumen belum dikonfigurasi. Admin perlu mengisi SUPABASE_URL dan SUPABASE_SERVICE_ROLE_KEY pada server.');
    $bucket='dokumen-permohonan';
    $files=$_FILES['dokumen_pendukung']; $count=count($files['name']);
    if ($count>5) throw new RuntimeException('Maksimal 5 dokumen dapat diunggah.');
    $allowed=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
    for($i=0;$i<$count;$i++){
        if(($files['error'][$i] ?? UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) continue;
        if($files['error'][$i]!==UPLOAD_ERR_OK) throw new RuntimeException('Salah satu dokumen gagal diunggah.');
        $size=(int)$files['size'][$i]; if($size<1 || $size>5*1024*1024) throw new RuntimeException('Ukuran setiap dokumen maksimal 5 MB.');
        $tmp=$files['tmp_name'][$i]; $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if(!isset($allowed[$mime])) throw new RuntimeException('Format dokumen hanya PDF, JPG, atau PNG.');
        $original=basename((string)$files['name'][$i]);
        $safe=preg_replace('/[^A-Za-z0-9._-]/','_', $original) ?: 'dokumen';
        $path=$applicationId.'/'.$userId.'/'.bin2hex(random_bytes(12)).'.'.$allowed[$mime];
        $bytes=file_get_contents($tmp); if($bytes===false) throw new RuntimeException('Berkas tidak dapat dibaca.');
        $ch=curl_init($baseUrl.'/storage/v1/object/'.$bucket.'/'.$path);
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$bytes,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$serviceKey,'apikey: '.$serviceKey,'Content-Type: '.$mime,'x-upsert: false'],CURLOPT_TIMEOUT=>45]);
        $response=curl_exec($ch); $http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $err=curl_error($ch); curl_close($ch);
        if($response===false || $http<200 || $http>=300) throw new RuntimeException('Supabase Storage menolak unggahan dokumen (HTTP '.$http.'). '.($err?:'Periksa bucket privat dokumen-permohonan.'));
        $q=$pdo->prepare('INSERT INTO dokumen_permohonan (id_permohonan,nama_asli,nama_file,storage_bucket,storage_path,mime_type,ukuran_bytes,diunggah_oleh) VALUES (?,?,?,?,?,?,?,?)');
        $q->execute([$applicationId,$original,$safe,$bucket,$path,$mime,$size,$userId]);
    }
}

function fetch_officers_for_admin(PDO $pdo): array {
    return $pdo->query("SELECT u.id_user,u.nama,u.username,u.id_kepala_desa,u.nama_desa,u.kecamatan_desa,u.kabupaten_desa, h.nama AS nama_kepala_desa FROM users u LEFT JOIN users h ON h.id_user=u.id_kepala_desa WHERE u.role='petugas' ORDER BY u.nama")->fetchAll();
}
