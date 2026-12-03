<?php
/** actions/auth.php — autentikasi dan pendaftaran akun Tahap 2. */

function action_login(PDO $pdo): void {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $q = $pdo->prepare('SELECT id_user,nama,nik,username,password_hash,role,jenis_akun,status_verifikasi,catatan_verifikasi,nama_desa,kecamatan_desa,kabupaten_desa,provinsi_desa,id_kepala_desa FROM users WHERE username=? LIMIT 1');
    $q->execute([$username]);
    $u = $q->fetch();
    $ok = $u && (password_verify($password, $u['password_hash']) || hash_equals((string)$u['password_hash'], $password));
    if (!$ok) throw new RuntimeException('Username atau password tidak sesuai.');

    if (($u['jenis_akun'] ?? 'warga') === 'kepala_desa') {
        if ($u['status_verifikasi'] === 'menunggu') throw new RuntimeException('Akun kepala desa masih menunggu verifikasi Admin.');
        if ($u['status_verifikasi'] === 'ditolak') {
            $reason = trim((string)($u['catatan_verifikasi'] ?? ''));
            throw new RuntimeException('Pendaftaran akun kepala desa ditolak.' . ($reason !== '' ? ' Alasan: ' . $reason : ''));
        }
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id_user' => (int)$u['id_user'], 'nama' => $u['nama'], 'nik' => $u['nik'] ?? null,
        'username' => $u['username'], 'role' => $u['role'],
        'jenis_akun' => $u['jenis_akun'] ?? 'warga',
        'status_verifikasi' => $u['status_verifikasi'] ?? 'terverifikasi',
        'nama_desa' => $u['nama_desa'] ?? null,
        'kecamatan_desa' => $u['kecamatan_desa'] ?? null,
        'kabupaten_desa' => $u['kabupaten_desa'] ?? null,
        'provinsi_desa' => $u['provinsi_desa'] ?? null,
        'id_kepala_desa' => isset($u['id_kepala_desa']) ? (int)$u['id_kepala_desa'] : null
    ];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    redirect_to('dashboard');
}

function action_register(PDO $pdo): void {
    if (current_user()) redirect_to('dashboard');

    $accountName = trim((string)($_POST['nama_akun'] ?? ''));
    $nik = preg_replace('/\\D+/', '', (string)($_POST['nik'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');
    $jenisAkun = (string)($_POST['jenis_akun'] ?? 'warga');
    $namaDesa = trim((string)($_POST['nama_desa'] ?? ''));
    $kecamatan = trim((string)($_POST['kecamatan_desa'] ?? ''));
    $kabupaten = trim((string)($_POST['kabupaten_desa'] ?? ''));
    $provinsi = trim((string)($_POST['provinsi_desa'] ?? ''));
    $nomorIdentitas = trim((string)($_POST['nomor_identitas_desa'] ?? ''));
    $registrationDocuments = $_FILES['dokumen_kepala_desa'] ?? null;

    if (!in_array($jenisAkun, ['warga','kepala_desa'], true)) throw new RuntimeException('Jenis akun tidak valid.');
    if ($accountName === '' || $nik === '' || $username === '' || $password === '') throw new RuntimeException('Nama lengkap, NIK, username, dan password wajib diisi.');
    if (!preg_match('/^[0-9]{16}$/', $nik)) throw new RuntimeException('NIK harus terdiri dari tepat 16 angka.');
    if (mb_strlen($accountName) > 100) throw new RuntimeException('Nama akun maksimal 100 karakter.');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) throw new RuntimeException('Username harus 3–50 karakter dan hanya berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
    if (strlen($password) < 8) throw new RuntimeException('Password minimal 8 karakter.');
    if ($password !== $passwordConfirm) throw new RuntimeException('Konfirmasi password tidak sama.');

    if ($jenisAkun === 'kepala_desa') {
        if ($namaDesa === '' || $kecamatan === '' || $kabupaten === '' || $provinsi === '' || $nomorIdentitas === '') {
            throw new RuntimeException('Identitas desa dan nomor identitas/SK kepala desa wajib diisi.');
        }
        foreach ([$namaDesa,$kecamatan,$kabupaten,$provinsi,$nomorIdentitas] as $value) {
            if (mb_strlen($value) > 100) throw new RuntimeException('Setiap informasi identitas desa maksimal 100 karakter.');
        }
    } else {
        $namaDesa = $kecamatan = $kabupaten = $provinsi = $nomorIdentitas = null;
    }

    $check = $pdo->prepare('SELECT 1 FROM users WHERE username=? LIMIT 1');
    $check->execute([$username]);
    if ($check->fetchColumn()) throw new RuntimeException('Username sudah digunakan. Silakan pilih username lain.');
    $check = $pdo->prepare('SELECT 1 FROM users WHERE nik=? LIMIT 1');
    $check->execute([$nik]);
    if ($check->fetchColumn()) throw new RuntimeException('NIK sudah terdaftar pada akun lain.');

    // Satu wilayah administratif desa hanya boleh memiliki satu akun Kepala Desa.
    // Normalisasi huruf besar/kecil dan spasi mengikuti unique index di PostgreSQL.
    if ($jenisAkun === 'kepala_desa') {
        $villageCheck = $pdo->prepare(
            "SELECT 1 FROM users
             WHERE jenis_akun='kepala_desa'
               AND lower(btrim(nama_desa))=lower(btrim(?))
               AND lower(btrim(kecamatan_desa))=lower(btrim(?))
               AND lower(btrim(kabupaten_desa))=lower(btrim(?))
               AND lower(btrim(provinsi_desa))=lower(btrim(?))
               AND status_verifikasi IN ('menunggu','terverifikasi')
             LIMIT 1"
        );
        $villageCheck->execute([$namaDesa,$kecamatan,$kabupaten,$provinsi]);
        if ($villageCheck->fetchColumn()) {
            throw new RuntimeException('Desa tersebut sudah memiliki akun Kepala Desa. Hubungi Admin jika akun perlu diperbarui atau dialihkan.');
        }
    }

    if ($jenisAkun === 'kepala_desa') {
        if (empty($registrationDocuments) || !is_array($registrationDocuments['name'] ?? null)) throw new RuntimeException('Dokumen identitas/SK Kepala Desa wajib disertakan.');
        $validFiles = array_filter($registrationDocuments['name'], static fn($name) => trim((string)$name) !== '');
        if (!$validFiles) throw new RuntimeException('Unggah minimal satu dokumen identitas/SK Kepala Desa.');
    }

    $status = $jenisAkun === 'kepala_desa' ? 'menunggu' : 'terverifikasi';
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare("INSERT INTO users (nama,nik,username,password_hash,role,jenis_akun,status_verifikasi,nama_desa,kecamatan_desa,kabupaten_desa,provinsi_desa,nomor_identitas_desa) VALUES (?,?, ?,?,'masyarakat',?,?,?,?,?,?,?)");
        $query->execute([$accountName,$nik,$username,password_hash($password,PASSWORD_DEFAULT),$jenisAkun,$status,$namaDesa,$kecamatan,$kabupaten,$provinsi,$nomorIdentitas]);
        $newUserId = (int)$pdo->lastInsertId('users_id_user_seq');
        if ($jenisAkun === 'kepala_desa') upload_village_registration_files($pdo, $newUserId, $registrationDocuments);
        // Jika warga baru mendaftar setelah pernah diajukan Kepala Desa, tautkan riwayatnya berdasarkan NIK.
        if ($jenisAkun === 'warga') {
            $link = $pdo->prepare('UPDATE permohonan SET id_user_pemohon=? WHERE nik_pemohon=? AND id_user_pemohon IS NULL');
            $link->execute([$newUserId,$nik]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        // 23505 = unique_violation PostgreSQL; menangani dua pendaftaran bersamaan.
        if ($jenisAkun === 'kepala_desa' && $e instanceof PDOException && $e->getCode() === '23505') {
            throw new RuntimeException('Desa tersebut sudah memiliki akun Kepala Desa. Hubungi Admin jika akun perlu diperbarui atau dialihkan.');
        }
        throw $e;
    }

    if ($jenisAkun === 'kepala_desa') {
        flash('Pendaftaran berhasil. Akun kepala desa menunggu verifikasi Admin sebelum dapat digunakan untuk login.', 'success');
    } else {
        flash('Akun masyarakat berhasil dibuat. Silakan login untuk mengajukan bantuan secara mandiri.', 'success');
    }
    header('Location: index.php?page=login');
    exit;
}

function action_logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: index.php');
    exit;
}
