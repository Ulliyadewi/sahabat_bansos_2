<?php
/** actions/application.php — pengajuan permohonan (masyarakat) & ambil tugas survei (petugas). */

function action_create_application(PDO $pdo, array $u, int $appId): void {
    require_role(['masyarakat']);
    $jenisAkun = $u['jenis_akun'] ?? 'warga';
    if ($jenisAkun === 'kepala_desa' && ($u['status_verifikasi'] ?? '') !== 'terverifikasi') {
        throw new RuntimeException('Akun kepala desa belum terverifikasi.');
    }

    $applicantName = trim((string)($_POST['nama_pemohon'] ?? ''));
    $applicantNik = preg_replace('/\D+/', '', (string)($_POST['nik_pemohon'] ?? ''));
    if ($jenisAkun === 'warga') {
        $applicantName = (string)$u['nama'];
        $applicantNik = (string)($u['nik'] ?? '');
        // Akun demo/akun lama dibuat sebelum kolom NIK tersedia. Minta NIK saat pengajuan pertama.
        if ($applicantNik === '') $applicantNik = preg_replace('/\\D+/', '', (string)($_POST['nik_pemohon'] ?? ''));
    }
    if ($applicantName === '' || !preg_match('/^[0-9]{16}$/', $applicantNik)) {
        throw new RuntimeException('Nama dan NIK pemohon wajib diisi. NIK harus terdiri dari 16 angka.');
    }

    $street = trim((string)($_POST['alamat_jalan'] ?? ''));
    $rt = trim((string)($_POST['rt'] ?? ''));
    $rw = trim((string)($_POST['rw'] ?? ''));
    $village = trim((string)($_POST['desa'] ?? ''));
    $district = trim((string)($_POST['kecamatan'] ?? ''));
    $city = trim((string)($_POST['kabupaten_kota'] ?? ''));
    $province = trim((string)($_POST['provinsi'] ?? ''));
    $postalCode = trim((string)($_POST['kode_pos'] ?? ''));
    $applicationReason = trim((string)($_POST['alasan_pengajuan'] ?? ''));

    if ($applicantName === '' || $street === '' || $rt === '' || $rw === '' || $village === '' || $district === '' || $city === '' || $province === '') {
        throw new RuntimeException('Nama pemohon dan seluruh alamat wajib diisi.');
    }
    if (mb_strlen($applicantName) > 100 || mb_strlen($street) > 200) throw new RuntimeException('Nama pemohon maksimal 100 karakter dan alamat jalan maksimal 200 karakter.');
    foreach ([$village,$district,$city,$province] as $location) if (mb_strlen($location) > 100) throw new RuntimeException('Nama wilayah maksimal 100 karakter.');
    if (strlen($rt) > 5 || strlen($rw) > 5 || strlen($postalCode) > 10) throw new RuntimeException('RT, RW, atau kode pos melebihi batas panjang isian.');
    if ($postalCode === '' || !preg_match('/^[0-9]{5}$/', $postalCode)) throw new RuntimeException('Kode pos wajib diisi dan harus terdiri dari 5 angka.');
    if ($applicationReason === '') throw new RuntimeException('Alasan pengajuan wajib diisi.');
    if (mb_strlen($applicationReason) > 1000) throw new RuntimeException('Alasan pengajuan maksimal 1000 karakter.');

    // Dokumen wajib untuk kedua jalur pengajuan: mandiri maupun melalui desa.
    $uploadedDocs = $_FILES['dokumen_pendukung'] ?? null;
    if (!$uploadedDocs || !is_array($uploadedDocs['name'] ?? null)) {
        throw new RuntimeException('Dokumen persyaratan wajib diunggah.');
    }
    $validDocumentNames = array_filter($uploadedDocs['name'], static fn($name) => trim((string)$name) !== '');
    if (!$validDocumentNames) throw new RuntimeException('Unggah minimal satu dokumen persyaratan.');

    $metode = $jenisAkun === 'kepala_desa' ? 'melalui_desa' : 'mandiri';
    if ($metode === 'melalui_desa') {
        $sameVillage = mb_strtolower($village) === mb_strtolower((string)$u['nama_desa']);
        $sameDistrict = mb_strtolower($district) === mb_strtolower((string)$u['kecamatan_desa']);
        $sameCity = mb_strtolower($city) === mb_strtolower((string)$u['kabupaten_desa']);
        $sameProvince = mb_strtolower($province) === mb_strtolower((string)$u['provinsi_desa']);
        if (!$sameVillage || !$sameDistrict || !$sameCity || !$sameProvince) {
            throw new RuntimeException('Wilayah pemohon harus sesuai dengan wilayah desa yang terdaftar pada akun kepala desa.');
        }
    }

    // Jika warga sudah memiliki akun, tautkan permohonan ke akun tersebut.
    // Jika belum, id_user_pemohon dibiarkan NULL; data pemohon tetap tersimpan melalui nama dan NIK.
    $beneficiaryUserId = null;
    if ($metode === 'mandiri') {
        $beneficiaryUserId = (int)$u['id_user'];
        $checkNik = $pdo->prepare('SELECT id_user FROM users WHERE nik=? AND id_user<>? LIMIT 1');
        $checkNik->execute([$applicantNik,(int)$u['id_user']]);
        if ($checkNik->fetchColumn()) throw new RuntimeException('NIK sudah digunakan oleh akun lain.');
    } else {
        $find = $pdo->prepare("SELECT id_user,jenis_akun FROM users WHERE nik=? AND role='masyarakat' LIMIT 1");
        $find->execute([$applicantNik]);
        $existing = $find->fetch();
        if ($existing && $existing['jenis_akun'] !== 'warga') {
            throw new RuntimeException('NIK pemohon terdaftar sebagai akun Kepala Desa, bukan akun warga. Periksa kembali NIK.');
        }
        if ($existing) $beneficiaryUserId = (int)$existing['id_user'];
    }

    $addressParts = [$street, 'RT ' . $rt . '/RW ' . $rw, 'Desa ' . $village, 'Kec. ' . $district, $city, $province];
    $addressParts[] = $postalCode;
    $address = implode(', ', $addressParts);

    $duplicate = $pdo->prepare("SELECT id_permohonan FROM permohonan WHERE nik_pemohon=? AND status IN ('menunggu_persetujuan','menunggu_petugas','sedang_disurvei','menunggu_analisis','perlu_perbaikan') LIMIT 1");
    $duplicate->execute([$applicantNik]);
    if ($duplicate->fetchColumn()) throw new RuntimeException('Masih ada pengajuan aktif dengan NIK tersebut. Periksa daftar pengajuan sebelum membuat pengajuan baru.');

    $pdo->beginTransaction();
    try {
        if ($metode === 'mandiri' && empty($u['nik'])) {
            $saveNik = $pdo->prepare('UPDATE users SET nik=? WHERE id_user=? AND nik IS NULL');
            $saveNik->execute([$applicantNik,(int)$u['id_user']]);
            $_SESSION['user']['nik'] = $applicantNik;
        }
        $q = $pdo->prepare("INSERT INTO permohonan (id_user,id_user_pemohon,metode_pengajuan,nama_pemohon,nik_pemohon,nama_pengaju,alasan_pengajuan,alamat_jalan,rt,rw,desa,kecamatan,kabupaten_kota,provinsi,kode_pos,alamat,status,tanggal_pengajuan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'menunggu_persetujuan',NOW())");
        $q->execute([(int)$u['id_user'],$beneficiaryUserId,$metode,$applicantName,$applicantNik,(string)$u['nama'],$applicationReason,$street,$rt,$rw,$village,$district,$city,$province,$postalCode,$address]);
        $id = (int)$pdo->lastInsertId('permohonan_id_permohonan_seq');
        $code = application_code($id);
        $up = $pdo->prepare('UPDATE permohonan SET kode_pengajuan=? WHERE id_permohonan=?');
        $up->execute([$code,$id]);
        upload_application_files($pdo, $id, (int)$u['id_user']);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    flash('Permohonan berhasil dikirim. Kode pengajuan: ' . $code . '. Status: menunggu persetujuan Admin.', 'success');
    redirect_to('dashboard');
}

function action_verify_village_account(PDO $pdo, array $u, int $appId): void {
    require_role(['admin_pakar']);
    $targetId = (int)($_POST['id_user'] ?? 0);
    $decision = (string)($_POST['keputusan_verifikasi'] ?? '');
    $note = trim((string)($_POST['catatan_verifikasi'] ?? ''));
    if ($targetId < 1 || !in_array($decision, ['terverifikasi','ditolak'], true)) throw new RuntimeException('Data verifikasi akun tidak valid.');
    if (mb_strlen($note) > 1000) throw new RuntimeException('Catatan verifikasi maksimal 1000 karakter.');
    if ($decision === 'ditolak' && $note === '') throw new RuntimeException('Catatan wajib diisi ketika pendaftaran ditolak.');
    $q = $pdo->prepare("UPDATE users SET status_verifikasi=?,catatan_verifikasi=?,nik=CASE WHEN ?='ditolak' THEN NULL ELSE nik END WHERE id_user=? AND role='masyarakat' AND jenis_akun='kepala_desa' AND status_verifikasi='menunggu'");
    $q->execute([$decision,$note !== '' ? $note : null,$decision,$targetId]);
    if ($q->rowCount() !== 1) throw new RuntimeException('Akun tidak ditemukan atau sudah diproses sebelumnya.');
    flash($decision === 'terverifikasi' ? 'Akun kepala desa berhasil diverifikasi.' : 'Pendaftaran akun kepala desa ditolak.', $decision === 'terverifikasi' ? 'success' : 'warning');
    redirect_to('dashboard');
}

/**
 * Memilih petugas secara otomatis berdasarkan wilayah dan beban tugas.
 *
 * Kriteria:
 * 1. Petugas harus terhubung dengan akun Kepala Desa terverifikasi.
 * 2. Kecamatan, kabupaten/kota, dan provinsi harus sama dengan pemohon.
 * 3. Petugas dengan tugas aktif paling sedikit diprioritaskan.
 * 4. Jika beban sama, petugas yang paling lama tidak menerima tugas dipilih.
 *
 * Fungsi dipanggil di dalam transaksi action_approve_application().
 */
function auto_assign_officer_for_application(PDO $pdo, array $application, int $adminId): array {
    // Kunci global transaksi agar dua persetujuan bersamaan tidak memilih
    // petugas yang sama-sama terlihat memiliki beban paling ringan.
    $pdo->query('SELECT pg_advisory_xact_lock(8675309, 1)');

    $sql = "
        SELECT
            pet.id_user,
            pet.nama,
            kepala.nama_desa,
            kepala.kecamatan_desa,
            kepala.kabupaten_desa,
            kepala.provinsi_desa,
            COUNT(tugas.id_permohonan) AS jumlah_tugas_aktif,
            MAX(tugas.tanggal_penugasan) AS penugasan_terakhir
        FROM users pet
        INNER JOIN users kepala
            ON kepala.id_user = pet.id_kepala_desa
           AND kepala.role = 'masyarakat'
           AND kepala.jenis_akun = 'kepala_desa'
           AND kepala.status_verifikasi = 'terverifikasi'
        LEFT JOIN permohonan tugas
            ON tugas.id_petugas = pet.id_user
           AND tugas.status NOT IN ('hasil_tersedia', 'ditolak')
        WHERE pet.role = 'petugas'
          AND lower(btrim(COALESCE(pet.kecamatan_desa, kepala.kecamatan_desa))) = lower(btrim(kepala.kecamatan_desa))
          AND lower(btrim(COALESCE(pet.kabupaten_desa, kepala.kabupaten_desa))) = lower(btrim(kepala.kabupaten_desa))
          AND lower(btrim(COALESCE(pet.provinsi_desa, kepala.provinsi_desa))) = lower(btrim(kepala.provinsi_desa))
          AND lower(btrim(kepala.kecamatan_desa)) = lower(btrim(:kecamatan))
          AND lower(btrim(kepala.kabupaten_desa)) = lower(btrim(:kabupaten))
          AND lower(btrim(kepala.provinsi_desa)) = lower(btrim(:provinsi))
        GROUP BY
            pet.id_user, pet.nama, kepala.nama_desa,
            kepala.kecamatan_desa, kepala.kabupaten_desa, kepala.provinsi_desa
        ORDER BY
            COUNT(tugas.id_permohonan) ASC,
            MAX(tugas.tanggal_penugasan) ASC NULLS FIRST,
            pet.id_user ASC
        LIMIT 1
    ";

    $candidateQuery = $pdo->prepare($sql);
    $candidateQuery->execute([
        ':kecamatan' => trim((string)$application['kecamatan']),
        ':kabupaten' => trim((string)$application['kabupaten_kota']),
        ':provinsi' => trim((string)$application['provinsi']),
    ]);
    $officer = $candidateQuery->fetch(PDO::FETCH_ASSOC);

    if (!$officer) {
        throw new RuntimeException(
            'Permohonan belum dapat disetujui karena belum ada petugas terverifikasi '
            . 'yang sesuai dengan kecamatan, kabupaten/kota, dan provinsi pemohon. '
            . 'Tambahkan atau verifikasi petugas pada wilayah tersebut, lalu coba kembali.'
        );
    }

    $update = $pdo->prepare(
        "UPDATE permohonan
         SET id_petugas = ?,
             id_admin_penugas = ?,
             tanggal_penugasan = NOW(),
             status = 'menunggu_petugas',
             alasan_penolakan = NULL
         WHERE id_permohonan = ?
           AND status = 'menunggu_persetujuan'"
    );
    $update->execute([
        (int)$officer['id_user'],
        $adminId,
        (int)$application['id_permohonan'],
    ]);

    if ($update->rowCount() !== 1) {
        throw new RuntimeException(
            'Status permohonan berubah saat proses penugasan. Muat ulang halaman dan periksa kembali.'
        );
    }

    log_application_history(
        $pdo,
        (int)$application['id_permohonan'],
        $adminId,
        'petugas_ditugaskan',
        'Sistem menugaskan ' . $officer['nama']
            . ' secara otomatis berdasarkan wilayah dan jumlah tugas aktif paling sedikit.',
        null,
        [
            'id_petugas' => (int)$officer['id_user'],
            'nama_petugas' => $officer['nama'],
            'jumlah_tugas_aktif_sebelum_penugasan' => (int)$officer['jumlah_tugas_aktif'],
            'kecamatan' => $officer['kecamatan_desa'],
            'kabupaten_kota' => $officer['kabupaten_desa'],
            'provinsi' => $officer['provinsi_desa'],
            'metode_penugasan' => 'otomatis_load_balancing',
        ]
    );

    return $officer;
}

function action_approve_application(PDO $pdo, array $u, int $appId): void {
    require_role(['admin_pakar']);

    if ($appId < 1) {
        throw new RuntimeException('ID permohonan tidak valid.');
    }

    $pdo->beginTransaction();
    try {
        // Kunci permohonan agar tidak disetujui dua kali secara bersamaan.
        $q = $pdo->prepare(
            "SELECT *
             FROM permohonan
             WHERE id_permohonan = ?
               AND status = 'menunggu_persetujuan'
             FOR UPDATE"
        );
        $q->execute([$appId]);
        $application = $q->fetch(PDO::FETCH_ASSOC);

        if (!$application) {
            throw new RuntimeException('Permohonan tidak lagi menunggu persetujuan atau tidak ditemukan.');
        }

        $officer = auto_assign_officer_for_application(
            $pdo,
            $application,
            (int)$u['id_user']
        );

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    flash(
        'Permohonan berhasil disetujui dan otomatis ditugaskan kepada '
        . $officer['nama'] . ' (' . $officer['nama_desa'] . ').',
        'success'
    );
    redirect_to('dashboard');
}

function action_reject_application(PDO $pdo, array $u, int $appId): void {
    require_role(['admin_pakar']);
    $availableReasons = [
        'Data alamat belum lengkap',
        'Data pemohon tidak sesuai',
        'Data permohonan ganda',
        'Tidak memenuhi persyaratan administrasi',
        'Lainnya',
    ];
    $selectedReasons = array_values(array_intersect($availableReasons, (array)($_POST['alasan_penolakan'] ?? [])));
    $otherReason = trim((string)($_POST['alasan_lainnya'] ?? ''));
    if (!$selectedReasons) throw new RuntimeException('Pilih minimal satu alasan penolakan.');
    if (in_array('Lainnya', $selectedReasons, true) && $otherReason === '') {
        throw new RuntimeException('Isi keterangan untuk alasan lainnya.');
    }
    if (mb_strlen($otherReason) > 1000) throw new RuntimeException('Keterangan alasan maksimal 1000 karakter.');

    $reasonText = implode("\n", array_filter($selectedReasons, static fn($reason) => $reason !== 'Lainnya'));
    if (in_array('Lainnya', $selectedReasons, true)) {
        $reasonText .= ($reasonText !== '' ? "\n" : '') . 'Lainnya: ' . $otherReason;
    }

    $q = $pdo->prepare("UPDATE permohonan SET status='ditolak', alasan_penolakan=? WHERE id_permohonan=? AND status='menunggu_persetujuan'");
    $q->execute([$reasonText, $appId]);
    if ($q->rowCount() !== 1) throw new RuntimeException('Permohonan tidak lagi menunggu persetujuan.');
    flash('Permohonan ditolak. Alasan penolakan dapat dilihat oleh pemohon.', 'warning');
    redirect_to('dashboard');
}

function action_take_survey(PDO $pdo, array $u, int $appId): void {
    require_role(['petugas']);
    $pdo->beginTransaction();
    try {
        $q=$pdo->prepare("SELECT p.id_permohonan
                           FROM permohonan p
                           JOIN users pet ON pet.id_user=p.id_petugas AND pet.role='petugas'
                           LEFT JOIN users kepala ON kepala.id_user=pet.id_kepala_desa
                                AND kepala.role='masyarakat'
                                AND kepala.jenis_akun='kepala_desa'
                           WHERE p.id_permohonan=?
                             AND p.id_petugas=?
                             AND p.status IN ('menunggu_petugas','perlu_perbaikan')
                             AND regexp_replace(regexp_replace(lower(btrim(p.kecamatan)), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')=regexp_replace(regexp_replace(lower(btrim(COALESCE(NULLIF(pet.kecamatan_desa,''), kepala.kecamatan_desa))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')
                             AND regexp_replace(regexp_replace(lower(btrim(p.kabupaten_kota)), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')=regexp_replace(regexp_replace(lower(btrim(COALESCE(NULLIF(pet.kabupaten_desa,''), kepala.kabupaten_desa))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')
                             AND regexp_replace(regexp_replace(lower(btrim(p.provinsi)), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')=regexp_replace(regexp_replace(lower(btrim(COALESCE(NULLIF(pet.provinsi_desa,''), kepala.provinsi_desa))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')
                           FOR UPDATE OF p");
        $q->execute([$appId,(int)$u['id_user']]);
        if (!$q->fetchColumn()) throw new RuntimeException('Tugas tidak tersedia: tugas harus ditetapkan Admin dan berada di kecamatan petugas sendiri.');
        $up=$pdo->prepare("UPDATE permohonan SET status='sedang_disurvei' WHERE id_permohonan=? AND id_petugas=? AND status IN ('menunggu_petugas','perlu_perbaikan')");
        $up->execute([$appId,(int)$u['id_user']]);
        if ($up->rowCount()!==1) throw new RuntimeException('Status permohonan sudah berubah.');
        $pdo->commit();
    } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    flash('Tugas survei dibuka.');
    header('Location: index.php?page=survey&id='.$appId); exit;
}
