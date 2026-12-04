<?php
/**
 * repository.php — semua query database yang dipakai ulang di banyak tempat.
 */

function latest_analysis(PDO $pdo, int $id): ?array {
    $q = $pdo->prepare('SELECT ha.*,u.nama AS nama_verifikator FROM hasil_analisis ha LEFT JOIN users u ON u.id_user=ha.id_pakar WHERE ha.id_permohonan = ? ORDER BY ha.id_hasil DESC LIMIT 1');
    $q->execute([$id]);
    $row = $q->fetch();
    return $row ?: null;
}

function get_application(PDO $pdo, int $id): ?array {
    $q = $pdo->prepare('SELECT p.*, u.nama AS nama_akun_pemohon, u.username, pet.nama AS nama_petugas FROM permohonan p JOIN users u ON u.id_user=p.id_user LEFT JOIN users pet ON pet.id_user=p.id_petugas WHERE p.id_permohonan=?');
    $q->execute([$id]);
    $application = $q->fetch();
    if (!$application) return null;
    if (empty($application['nama_pemohon'])) $application['nama_pemohon'] = $application['nama_akun_pemohon'];
    return $application;
}

function find_application_by_code(PDO $pdo, string $code): ?array {
    $normalized = strtoupper(trim($code));
    $normalized = preg_replace('/\s*-\s*/', '-', $normalized) ?? '';
    $normalized = preg_replace('/\s+/', '', $normalized) ?? '';
    if (!preg_match('/^SB-(?:(\d{8})-)?(\d+)$/', $normalized, $matches)) return null;

    $q = $pdo->prepare('SELECT p.*, u.nama AS nama_akun_pemohon, u.username, pet.nama AS nama_petugas FROM permohonan p JOIN users u ON u.id_user=p.id_user LEFT JOIN users pet ON pet.id_user=p.id_petugas WHERE p.kode_pengajuan=? OR p.id_permohonan=? LIMIT 1');
    $q->execute([$normalized, (int)$matches[2]]);
    $application = $q->fetch();
    if (!$application) return null;
    if (empty($application['nama_pemohon'])) $application['nama_pemohon'] = $application['nama_akun_pemohon'];
    return $application;
}

function save_analysis(PDO $pdo, int $appId, int $adminId, ?string $priority, string $analysisStatus, string $reason): int {
    $q = $pdo->prepare('INSERT INTO hasil_analisis (id_permohonan,id_pakar,kode_prioritas,status_analisis,alasan_hasil,tanggal_analisis) VALUES (?,?,?,?,?,NOW())');
    $q->execute([$appId, $adminId, $priority, $analysisStatus, $reason]);
    return (int)$pdo->lastInsertId('hasil_analisis_id_hasil_seq');
}

/** Daftar permohonan di dashboard, berbeda per peran. */
function fetch_dashboard_rows(PDO $pdo, array $user): array {
    if ($user['role'] === 'masyarakat') {
        $q = $pdo->prepare("SELECT p.*, u.nama AS nama_akun_pemohon, pet.nama AS nama_petugas FROM permohonan p JOIN users u ON u.id_user=p.id_user LEFT JOIN users pet ON pet.id_user=p.id_petugas WHERE p.status NOT IN ('hasil_tersedia','ditolak') AND (p.id_user=? OR p.id_user_pemohon=?) ORDER BY p.id_permohonan DESC");
        $q->execute([$user['id_user'], $user['id_user']]);
        return $q->fetchAll();
    }
    if ($user['role'] === 'petugas') {
        // Antrean berisi pekerjaan yang sudah ditugaskan Admin kepada akun ini.
        // Wilayah dibandingkan dengan snapshot wilayah kerja pada profil petugas,
        // sehingga perubahan status verifikasi akun Kepala Desa tidak menghilangkan antrean.
        $q = $pdo->prepare("SELECT p.*, u.nama AS nama_akun_pemohon, pet.nama AS nama_petugas
            FROM permohonan p
            JOIN users u ON u.id_user=p.id_user
            JOIN users pet ON pet.id_user=p.id_petugas AND pet.role='petugas'
            LEFT JOIN users kepala ON kepala.id_user=pet.id_kepala_desa
                 AND kepala.role='masyarakat'
                 AND kepala.jenis_akun='kepala_desa'
            WHERE p.status IN ('menunggu_petugas','sedang_disurvei','menunggu_analisis','perlu_perbaikan')
              AND p.id_petugas=?
              AND regexp_replace(regexp_replace(lower(btrim(p.kecamatan)), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')=regexp_replace(regexp_replace(lower(btrim(COALESCE(NULLIF(pet.kecamatan_desa,''), kepala.kecamatan_desa))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')
              AND regexp_replace(regexp_replace(lower(btrim(p.kabupaten_kota)), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')=regexp_replace(regexp_replace(lower(btrim(COALESCE(NULLIF(pet.kabupaten_desa,''), kepala.kabupaten_desa))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')
              AND regexp_replace(regexp_replace(lower(btrim(p.provinsi)), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')=regexp_replace(regexp_replace(lower(btrim(COALESCE(NULLIF(pet.provinsi_desa,''), kepala.provinsi_desa))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')
            ORDER BY CASE p.status WHEN 'perlu_perbaikan' THEN 1 WHEN 'menunggu_petugas' THEN 2 WHEN 'sedang_disurvei' THEN 3 WHEN 'menunggu_analisis' THEN 4 ELSE 5 END, p.tanggal_pengajuan ASC");
        $q->execute([$user['id_user']]);
        return $q->fetchAll();
    }

    return $pdo->query("SELECT p.*,u.nama AS nama_akun_pemohon,pet.nama AS nama_petugas FROM permohonan p JOIN users u ON u.id_user=p.id_user LEFT JOIN users pet ON pet.id_user=p.id_petugas WHERE p.status NOT IN ('hasil_tersedia','ditolak') ORDER BY CASE p.status
            WHEN 'menunggu_persetujuan' THEN 1
            WHEN 'menunggu_analisis' THEN 2
            WHEN 'sedang_disurvei' THEN 3
            WHEN 'menunggu_petugas' THEN 4
            WHEN 'perlu_perbaikan' THEN 5
            ELSE 6 END, p.id_permohonan DESC")->fetchAll();
}

function fetch_officers(PDO $pdo): array {
    return $pdo->query("SELECT
        u.id_user,u.nama,u.username,u.id_kepala_desa,
        COALESCE(NULLIF(u.nama_desa,''),h.nama_desa) AS nama_desa,
        COALESCE(NULLIF(u.kecamatan_desa,''),h.kecamatan_desa) AS kecamatan_desa,
        COALESCE(NULLIF(u.kabupaten_desa,''),h.kabupaten_desa) AS kabupaten_desa,
        COALESCE(NULLIF(u.provinsi_desa,''),h.provinsi_desa) AS provinsi_desa,
        h.nama AS nama_kepala_desa
        FROM users u
        LEFT JOIN users h ON h.id_user=u.id_kepala_desa
        WHERE u.role='petugas'
        ORDER BY COALESCE(NULLIF(u.kecamatan_desa,''),h.kecamatan_desa),u.nama")->fetchAll();
}

function fetch_village_registration_documents(PDO $pdo): array {
    return $pdo->query("SELECT d.id_dokumen_registrasi,d.id_user,d.nama_asli,d.storage_bucket,d.storage_path,d.mime_type,d.ukuran_bytes,d.tanggal_upload,u.nama AS nama_kepala_desa FROM dokumen_registrasi_kepala_desa d JOIN users u ON u.id_user=d.id_user ORDER BY d.id_user,d.tanggal_upload DESC")->fetchAll();
}
function fetch_verified_villages(PDO $pdo): array {
    return $pdo->query("SELECT id_user,nama,nama_desa,kecamatan_desa,kabupaten_desa,provinsi_desa FROM users WHERE role='masyarakat' AND jenis_akun='kepala_desa' AND status_verifikasi='terverifikasi' ORDER BY nama_desa")->fetchAll();
}

function fetch_history_rows(PDO $pdo, array $user): array {
    $completed = "p.status IN ('hasil_tersedia','ditolak')";
    if ($user['role'] === 'masyarakat') {
        $q = $pdo->prepare("SELECT p.*,u.nama AS nama_akun_pemohon,pet.nama AS nama_petugas FROM permohonan p JOIN users u ON u.id_user=p.id_user LEFT JOIN users pet ON pet.id_user=p.id_petugas WHERE ($completed) AND (p.id_user=? OR p.id_user_pemohon=?) ORDER BY p.id_permohonan DESC");
        $q->execute([$user['id_user'], $user['id_user']]);
        return $q->fetchAll();
    }

    if ($user['role'] === 'petugas') {
        $q = $pdo->prepare("SELECT p.*,u.nama AS nama_akun_pemohon,pet.nama AS nama_petugas FROM permohonan p JOIN users u ON u.id_user=p.id_user LEFT JOIN users pet ON pet.id_user=p.id_petugas WHERE ($completed) AND p.id_petugas=? ORDER BY p.id_permohonan DESC");
        $q->execute([$user['id_user']]);
        return $q->fetchAll();
    }
    return $pdo->query("SELECT p.*,u.nama AS nama_akun_pemohon,pet.nama AS nama_petugas FROM permohonan p JOIN users u ON u.id_user=p.id_user LEFT JOIN users pet ON pet.id_user=p.id_petugas WHERE $completed ORDER BY p.id_permohonan DESC")->fetchAll();
}

/** Riwayat pendaftaran akun kepala desa untuk menu Admin/Pakar. */
function fetch_village_account_history(PDO $pdo): array {
    return $pdo->query(
        "SELECT id_user,nama,username,nik,nama_desa,kecamatan_desa,kabupaten_desa,provinsi_desa,
                nomor_identitas_desa,status_verifikasi,catatan_verifikasi
         FROM users
         WHERE role='masyarakat' AND jenis_akun='kepala_desa'
         ORDER BY id_user DESC"
    )->fetchAll();
}

/** Jawaban survei per parameter (dipakai di halaman survei). */
function fetch_answers_by_parameter(PDO $pdo, int $appId): array {
    $q = $pdo->prepare('SELECT j.*, p.kode_parameter,p.nama_parameter FROM jawaban j JOIN parameter p ON p.id_parameter=j.id_parameter WHERE j.id_permohonan=? ORDER BY p.id_parameter');
    $q->execute([$appId]);
    $result = [];
    foreach ($q->fetchAll() as $ans) $result[(int)$ans['id_parameter']] = $ans;
    return $result;
}

/** Seluruh parameter beserta jawabannya (dipakai di halaman tinjauan). */
function fetch_review_answers(PDO $pdo, int $appId): array {
    $q = $pdo->prepare('SELECT p.kode_parameter,p.nama_parameter,j.nilai_jawaban,j.catatan FROM parameter p LEFT JOIN jawaban j ON j.id_parameter=p.id_parameter AND j.id_permohonan=? ORDER BY p.id_parameter');
    $q->execute([$appId]);
    return $q->fetchAll();
}

function fetch_rules(PDO $pdo): array {
    return $pdo->query('SELECT r.*, f.kode_fakta AS conclusion_code,f.nama_fakta AS conclusion_name FROM rule r JOIN fakta f ON f.id_fakta=r.id_fakta_kesimpulan ORDER BY r.id_rule')->fetchAll();
}

function fetch_rule_conditions(PDO $pdo, int $ruleId): array {
    $q = $pdo->prepare('SELECT rk.*,f.kode_fakta,f.nama_fakta FROM rule_kondisi rk JOIN fakta f ON f.id_fakta=rk.id_fakta WHERE rk.id_rule=? ORDER BY rk.urutan');
    $q->execute([$ruleId]);
    return $q->fetchAll();
}

/** Ambil seluruh kondisi rule dalam satu query untuk menghindari pola N+1. */
function fetch_all_rule_conditions(PDO $pdo): array {
    $rows = $pdo->query(
        'SELECT rk.*,f.kode_fakta,f.nama_fakta
         FROM rule_kondisi rk
         JOIN fakta f ON f.id_fakta=rk.id_fakta
         ORDER BY rk.id_rule,rk.urutan'
    )->fetchAll();

    $grouped = [];
    foreach ($rows as $row) {
        $grouped[(int)$row['id_rule']][] = $row;
    }
    return $grouped;
}

function count_status(PDO $pdo, string $where, array $params = []): int {
    $q = $pdo->prepare("SELECT COUNT(*) FROM permohonan p {$where}");
    $q->execute($params);
    return (int)$q->fetchColumn();
}


/** Rekomendasi yang tersimpan untuk satu versi hasil analisis. */
function fetch_analysis_recommendations(PDO $pdo, int $analysisId): array {
    $q = $pdo->prepare(
        'SELECT r.kode_rekomendasi,r.nama_rekomendasi,r.deskripsi,rh.alasan
         FROM rekomendasi_hasil rh
         JOIN rekomendasi r ON r.id_rekomendasi=rh.id_rekomendasi
         WHERE rh.id_hasil=? ORDER BY r.kode_rekomendasi'
    );
    $q->execute([$analysisId]);
    return $q->fetchAll();
}

/** Riwayat perubahan data dan keputusan pada suatu permohonan. */
function fetch_application_history(PDO $pdo, int $appId): array {
    $q = $pdo->prepare(
        'SELECT h.*,u.nama AS nama_aktor,u.role AS role_aktor
         FROM riwayat_permohonan h LEFT JOIN users u ON u.id_user=h.id_user
         WHERE h.id_permohonan=? ORDER BY h.tanggal_perubahan DESC,h.id_riwayat DESC'
    );
    $q->execute([$appId]);
    return $q->fetchAll();
}

/** Menulis satu peristiwa audit. Panggil di dalam transaksi aksi terkait. */
function log_application_history(PDO $pdo, int $appId, ?int $userId, string $event, string $description, $oldValue=null, $newValue=null, ?int $analysisId=null): void {
    $q = $pdo->prepare(
        'INSERT INTO riwayat_permohonan
         (id_permohonan,id_hasil,id_user,jenis_perubahan,keterangan,data_lama,data_baru,tanggal_perubahan)
         VALUES (?,?,?,?,?,?,?,NOW())'
    );
    $encode = static function ($value): ?string {
        if ($value === null) return null;
        if (is_string($value)) return $value;
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    };
    $q->execute([$appId,$analysisId,$userId,$event,$description,$encode($oldValue),$encode($newValue)]);
}

/** Mengubah fakta true dari Forward Chaining menjadi daftar rekomendasi + alasan. */
function build_recommendation_payload(PDO $pdo, array $inference): array {
    $trueFactIds = [];
    foreach (($inference['facts'] ?? []) as $factId => $value) {
        if ((string)$value === 'true') $trueFactIds[] = (int)$factId;
    }
    if (!$trueFactIds) return [];
    $marks = implode(',', array_fill(0, count($trueFactIds), '?'));
    $sql = "SELECT fr.id_fakta,fr.id_rekomendasi,fr.alasan_template,
                   f.kode_fakta,f.nama_fakta,r.kode_rekomendasi,r.nama_rekomendasi
            FROM fakta_rekomendasi fr
            JOIN fakta f ON f.id_fakta=fr.id_fakta
            JOIN rekomendasi r ON r.id_rekomendasi=fr.id_rekomendasi
            WHERE fr.id_fakta IN ($marks)
            ORDER BY r.kode_rekomendasi,f.id_fakta";
    $q=$pdo->prepare($sql); $q->execute($trueFactIds);
    $grouped=[];
    $derivedByFact=[];
    foreach (($inference['derived_facts'] ?? []) as $derived) $derivedByFact[(int)$derived['id_fakta']]=$derived;
    foreach ($q->fetchAll() as $row) {
        $factId=(int)$row['id_fakta'];
        $trigger='fakta survei';
        if (isset($derivedByFact[$factId])) {
            $ruleId=(int)$derivedByFact[$factId]['id_rule'];
            foreach (($inference['matched'] ?? []) as $matchedRule) {
                if ((int)$matchedRule['id_rule']===$ruleId) { $trigger='aturan '.$matchedRule['kode_rule']; break; }
            }
        }
        $reason = str_replace(['{fakta}','{kode_fakta}','{pemicu}'],[$row['nama_fakta'],$row['kode_fakta'],$trigger],(string)$row['alasan_template']);
        $rid=(int)$row['id_rekomendasi'];
        if (!isset($grouped[$rid])) $grouped[$rid]=['id_rekomendasi'=>$rid,'kode_rekomendasi'=>$row['kode_rekomendasi'],'nama_rekomendasi'=>$row['nama_rekomendasi'],'reasons'=>[]];
        $grouped[$rid]['reasons'][]=$reason;
    }
    $payload=[];
    foreach ($grouped as $item) {
        $item['alasan']=implode("\n",array_values(array_unique($item['reasons'])));
        unset($item['reasons']); $payload[]=$item;
    }
    return $payload;
}


/** Dokumen pemberitahuan yang sudah diterbitkan untuk satu permohonan. */
function fetch_uploaded_application_documents(PDO $pdo, int $appId): array {
    $q=$pdo->prepare('SELECT d.*,u.nama AS nama_pengunggah FROM dokumen_permohonan d LEFT JOIN users u ON u.id_user=d.diunggah_oleh WHERE d.id_permohonan=? ORDER BY d.tanggal_upload');
    $q->execute([$appId]); return $q->fetchAll();
}

function fetch_application_documents(PDO $pdo, int $appId): array {
    $q = $pdo->prepare(
        'SELECT d.*,u.nama AS nama_penerbit
         FROM dokumen_pemberitahuan d
         LEFT JOIN users u ON u.id_user=d.id_penerbit
         WHERE d.id_permohonan=? ORDER BY d.id_dokumen DESC'
    );
    $q->execute([$appId]);
    return $q->fetchAll();
}

/** Riwayat penerbitan dan pengunduhan dokumen. */
function fetch_document_history(PDO $pdo, int $documentId): array {
    $q = $pdo->prepare(
        'SELECT rd.*,u.nama AS nama_aktor
         FROM riwayat_dokumen rd LEFT JOIN users u ON u.id_user=rd.id_user
         WHERE rd.id_dokumen=? ORDER BY rd.tanggal_aktivitas DESC,rd.id_riwayat_dokumen DESC'
    );
    $q->execute([$documentId]);
    return $q->fetchAll();
}

function get_document(PDO $pdo, int $documentId): ?array {
    $q = $pdo->prepare(
        'SELECT d.*,p.id_user AS id_pengaju,p.id_user_pemohon,p.nama_pemohon,p.nik_pemohon,
                u.nama AS nama_penerbit
         FROM dokumen_pemberitahuan d
         JOIN permohonan p ON p.id_permohonan=d.id_permohonan
         LEFT JOIN users u ON u.id_user=d.id_penerbit
         WHERE d.id_dokumen=? LIMIT 1'
    );
    $q->execute([$documentId]);
    $row=$q->fetch();
    return $row ?: null;
}

/** Membuat snapshot surat dari hasil yang sudah diverifikasi. Panggil dalam transaksi. */
function issue_result_document(PDO $pdo, array $app, array $analysis, array $issuer): int {
    if (($analysis['status_analisis'] ?? '') !== 'terverifikasi') {
        throw new RuntimeException('Surat hanya dapat diterbitkan untuk hasil yang sudah terverifikasi.');
    }
    $existing=$pdo->prepare('SELECT id_dokumen FROM dokumen_pemberitahuan WHERE id_hasil=? LIMIT 1');
    $existing->execute([(int)$analysis['id_hasil']]);
    $existingId=$existing->fetchColumn();
    if ($existingId) throw new RuntimeException('Surat untuk versi hasil analisis ini sudah pernah diterbitkan.');

    $priorityName='Belum ditentukan';
    if (!empty($analysis['kode_prioritas'])) {
        $pq=$pdo->prepare('SELECT nama_fakta FROM fakta WHERE kode_fakta=? LIMIT 1');
        $pq->execute([$analysis['kode_prioritas']]);
        $priorityName=(string)($pq->fetchColumn() ?: $analysis['kode_prioritas']);
    }
    $recommendations=fetch_analysis_recommendations($pdo,(int)$analysis['id_hasil']);
    $recommendationLines=[];
    foreach ($recommendations as $rec) {
        $recommendationLines[]=[
            'kode'=>(string)$rec['kode_rekomendasi'],
            'nama'=>(string)$rec['nama_rekomendasi'],
            'alasan'=>(string)($rec['alasan'] ?? '')
        ];
    }
    $recipient=trim((string)($app['nama_pemohon'] ?? ''));
    if ($recipient==='') $recipient='Pemohon';
    $applicationCode=(string)($app['kode_pengajuan'] ?? ('#'.$app['id_permohonan']));
    $date=date('Y-m-d H:i:s');
    $snapshot=[
        'nama_desa'=>(string)($app['desa'] ?? 'Nama Desa'),
        'nama_kecamatan'=>(string)($app['kecamatan'] ?? 'Nama Kecamatan'),
        'nama_daerah'=>(string)($app['kabupaten_kota'] ?? 'Nama Daerah'),
        'alamat_kantor_desa'=>'Alamat Kantor Desa',
        'kontak_desa'=>'Kontak Desa',
        'nama_penerima'=>$recipient,
        'nik_pemohon'=>(string)($app['nik_pemohon'] ?? ''),
        'alamat_penerima'=>(string)($app['alamat'] ?? ''),
        'kode_pengajuan'=>$applicationCode,
        'tanggal_pengajuan'=>(string)($app['tanggal_pengajuan'] ?? ''),
        'hasil_prioritas'=>(string)($analysis['kode_prioritas'] ?? ''),
        'nama_prioritas'=>$priorityName,
        'skor_total'=>$analysis['skor_total'] ?? null,
        'ringkasan_hasil'=>(string)($analysis['alasan_hasil'] ?? ''),
        'rekomendasi'=>$recommendationLines,
        'tanggal_terbit'=>$date,
        'nama_penerbit'=>(string)($issuer['nama'] ?? 'Admin/Pakar')
    ];
    $body="PEMERINTAH KABUPATEN/KOTA {$snapshot['nama_daerah']}\n"
        ."KECAMATAN {$snapshot['nama_kecamatan']}\n"
        ."PEMERINTAH DESA {$snapshot['nama_desa']}\n"
        ."Alamat: {$snapshot['alamat_kantor_desa']}\nEmail/Telepon: {$snapshot['kontak_desa']}\n\n"
        ."SURAT PEMBERITAHUAN HASIL VERIFIKASI\nPERMOHONAN BANTUAN SOSIAL\n"
        ."Nomor: SB/PEMB/".date('Y')."/[NOMOR SURAT]\nLampiran: -\nPerihal: Pemberitahuan Hasil Verifikasi Permohonan Bantuan Sosial\n\n"
        ."Kepada Yth.\nBapak/Ibu {$recipient}\ndi Tempat\n\nDengan hormat,\n\n"
        ."A. IDENTITAS PEMOHON\nKeterangan | Data\nNama Lengkap | {$recipient}\nNIK | {$snapshot['nik_pemohon']}\nTempat, Tanggal Lahir | [Tempat, Tanggal Lahir]\nAlamat | {$snapshot['alamat_penerima']}\n"
        ."Nomor Permohonan: {$applicationCode}\nTanggal Pengajuan: {$snapshot['tanggal_pengajuan']}\n\n"
        ."B. HASIL VERIFIKASI DAN ANALISIS\nKeterangan | Hasil\nStatus Verifikasi | Disetujui\nKategori Prioritas | {$snapshot['hasil_prioritas']}\n"
        ."Skor Kerentanan | ".($snapshot['skor_total'] ?? '-')." / 100\n"
        ."Tanggal Verifikasi | ".date('d-m-Y',strtotime($date))."\nPetugas Survei | Belum ditentukan\nAdmin/Pakar Pemeriksa | {$snapshot['nama_penerbit']}\n\n"
        ."C. KETERANGAN HASIL VERIFIKASI\n{$snapshot['ringkasan_hasil']}\n\n"
        ."Hasil verifikasi dan kategori prioritas tersebut merupakan estimasi berdasarkan data permohonan, survei lapangan, dan analisis pada sistem Sahabat Bansos. "
        ."Penetapan kategori prioritas merupakan hasil estimasi sistem, bukan keputusan final penerimaan bantuan.\n\n"
        ."Diterbitkan pada: ".date('d-m-Y H:i',strtotime($date))."\nAdmin/Pakar Sahabat Bansos,\n{$snapshot['nama_penerbit']}";

    $q=$pdo->prepare(
        "INSERT INTO dokumen_pemberitahuan
         (id_permohonan,id_hasil,id_penerbit,nomor_surat,tanggal_terbit,nama_penerima,alamat_penerima,kode_pengajuan,hasil_prioritas,nama_prioritas,ringkasan_hasil,rekomendasi_snapshot,isi_surat,status_dokumen)
         VALUES (?,?,?, ?,?,?,?,?,?,?,?,?,?,'terbit')"
    );
    $q->execute([
        (int)$app['id_permohonan'],(int)$analysis['id_hasil'],(int)$issuer['id_user'],'TMP-'.bin2hex(random_bytes(8)),
        $date,$recipient,$snapshot['alamat_penerima'],$applicationCode,$snapshot['hasil_prioritas'],
        $priorityName,$snapshot['ringkasan_hasil'],json_encode($recommendationLines,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),$body
    ]);
    $documentId=(int)$pdo->lastInsertId('dokumen_pemberitahuan_id_dokumen_seq');
    $number='SB/PEMB/'.date('Y').'/'.str_pad((string)$documentId,6,'0',STR_PAD_LEFT);
    $up=$pdo->prepare('UPDATE dokumen_pemberitahuan SET nomor_surat=? WHERE id_dokumen=?');
    $up->execute([$number,$documentId]);
    $hist=$pdo->prepare("INSERT INTO riwayat_dokumen (id_dokumen,id_user,aktivitas,keterangan,tanggal_aktivitas) VALUES (?,?,'diterbitkan',?,NOW())");
    $hist->execute([$documentId,(int)$issuer['id_user'],'Surat pemberitahuan diterbitkan dengan nomor '.$number.'.']);
    return $documentId;
}

/** Membuat notifikasi untuk satu akun. Memerlukan tabel public.notifications. */
function create_user_notification(PDO $pdo, int $userId, ?int $appId, string $title, string $message, string $url = 'index.php?page=dashboard', string $type = 'info'): void {
    if ($userId < 1) return;
    $q = $pdo->prepare(
        'INSERT INTO notifications (id_user,id_permohonan,judul,pesan,url,tipe,dibuat_pada)
         VALUES (?,?,?,?,?,?,NOW())'
    );
    $q->execute([$userId,$appId,$title,$message,$url,$type]);
}

/** Kirim notifikasi ke akun pengaju dan akun warga yang ditautkan (jika tersedia). */
function notify_application_parties(PDO $pdo, array $app, string $title, string $message, string $url, string $type = 'info'): void {
    $recipientIds = array_values(array_unique(array_filter([
        (int)($app['id_user'] ?? 0),
        (int)($app['id_user_pemohon'] ?? 0),
    ], static fn($id) => $id > 0)));
    foreach ($recipientIds as $recipientId) {
        create_user_notification($pdo,$recipientId,(int)$app['id_permohonan'],$title,$message,$url,$type);
    }
}

/** Notifikasi terbaru milik akun yang sedang login. */
function fetch_user_notifications(PDO $pdo, int $userId, int $limit = 8): array {
    $q = $pdo->prepare(
        'SELECT id_notification,judul,pesan,url,tipe,dibaca_pada,dibuat_pada
         FROM notifications WHERE id_user=?
         ORDER BY dibuat_pada DESC,id_notification DESC LIMIT ?'
    );
    $q->bindValue(1,$userId,PDO::PARAM_INT);
    $q->bindValue(2,$limit,PDO::PARAM_INT);
    $q->execute();
    return $q->fetchAll();
}

function count_unread_notifications(PDO $pdo, int $userId): int {
    $q=$pdo->prepare('SELECT COUNT(*) FROM notifications WHERE id_user=? AND dibaca_pada IS NULL');
    $q->execute([$userId]);
    return (int)$q->fetchColumn();
}

function mark_all_user_notifications_read(PDO $pdo, int $userId): void {
    $q=$pdo->prepare('UPDATE notifications SET dibaca_pada=NOW() WHERE id_user=? AND dibaca_pada IS NULL');
    $q->execute([$userId]);
}


/** Membuat URL sementara untuk dokumen pada bucket privat Supabase Storage. */
function create_private_storage_signed_url(string $bucket, string $path, int $expiresIn = 900): ?string {
    $baseUrl = rtrim((string)(getenv('SUPABASE_URL') ?: ''), '/');
    $serviceKey = (string)(getenv('SUPABASE_SERVICE_ROLE_KEY') ?: '');
    if ($baseUrl === '' || $serviceKey === '') return null;
    $endpoint = $baseUrl . '/storage/v1/object/sign/' . rawurlencode($bucket) . '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['expiresIn' => max(60, min(3600, $expiresIn))]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$serviceKey, 'apikey: '.$serviceKey, 'Content-Type: application/json'],
        CURLOPT_TIMEOUT => 20
    ]);
    $response = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($response === false || $http < 200 || $http >= 300) return null;
    $payload = json_decode((string)$response, true);
    $signedPath = (string)($payload['signedURL'] ?? $payload['signedUrl'] ?? '');
    if ($signedPath === '') return null;
    if (str_starts_with($signedPath, 'http://') || str_starts_with($signedPath, 'https://')) return $signedPath;
    return $baseUrl . '/storage/v1' . (str_starts_with($signedPath, '/') ? $signedPath : '/'.$signedPath);
}

