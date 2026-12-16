<?php
/**
 * ============================================================
 * REPOSITORY.PHP
 * SAHABAT BANSOS
 * ============================================================
 * Seluruh query database yang digunakan berulang kali.
 */

if (!function_exists('latest_analysis')) {
    function latest_analysis(PDO $pdo, int $id): ?array
    {
        $sql = "
            SELECT
                ha.*,
                u.nama AS nama_verifikator
            FROM public.hasil_analisis ha
            LEFT JOIN public.users u
                ON u.id_user = ha.id_pakar
            WHERE ha.id_permohonan = :id
            ORDER BY ha.id_hasil DESC
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}


if (!function_exists('get_application')) {
    function get_application(PDO $pdo, int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = "
            SELECT
                p.*,
                u.nama AS nama_akun_pemohon,
                u.username,
                pet.nama AS nama_petugas

            FROM public.permohonan p

            LEFT JOIN public.users u
                ON u.id_user = p.id_user

            LEFT JOIN public.users pet
                ON pet.id_user = p.id_petugas

            WHERE p.id_permohonan = :id
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $application = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$application) {
            return null;
        }

        if (empty($application['nama_pemohon'])) {
            $application['nama_pemohon'] =
                $application['nama_akun_pemohon'] ?? '';
        }

        return $application;
    }
}


if (!function_exists('find_application_by_code')) {
    function find_application_by_code(PDO $pdo, string $code): ?array
    {
        $normalized = strtoupper(trim($code));
        $normalized = preg_replace('/\s*-\s*/', '-', $normalized) ?? '';
        $normalized = preg_replace('/\s+/', '', $normalized) ?? '';

        if (!preg_match('/^SB-(?:(\d{8})-)?(\d+)$/', $normalized, $matches)) {
            return null;
        }

        $sql = "
            SELECT
                p.*,
                u.nama AS nama_akun_pemohon,
                u.username,
                pet.nama AS nama_petugas

            FROM public.permohonan p

            LEFT JOIN public.users u
                ON u.id_user = p.id_user

            LEFT JOIN public.users pet
                ON pet.id_user = p.id_petugas

            WHERE p.kode_pengajuan = :kode
               OR p.id_permohonan = :id

            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'kode' => $normalized,
            'id' => (int)$matches[2]
        ]);

        $application = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$application) {
            return null;
        }

        if (empty($application['nama_pemohon'])) {
            $application['nama_pemohon'] =
                $application['nama_akun_pemohon'] ?? '';
        }

        return $application;
    }
}


if (!function_exists('save_analysis')) {
    function save_analysis(
        PDO $pdo,
        int $appId,
        int $adminId,
        ?string $priority,
        string $analysisStatus,
        string $reason
    ): int {
        $sql = "
            INSERT INTO public.hasil_analisis
            (
                id_permohonan,
                id_pakar,
                kode_prioritas,
                status_analisis,
                alasan_hasil,
                tanggal_analisis
            )
            VALUES (?, ?, ?, ?, ?, NOW())
            RETURNING id_hasil
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $appId,
            $adminId,
            $priority,
            $analysisStatus,
            $reason
        ]);

        return (int)$stmt->fetchColumn();
    }
}


/* ============================================================
   DASHBOARD
============================================================ */

if (!function_exists('fetch_dashboard_rows')) {
    function fetch_dashboard_rows(PDO $pdo, array $user): array
    {
        $role = $user['role'] ?? '';
        $userId = (int)($user['id_user'] ?? 0);

        if ($role === 'masyarakat') {
            $sql = "
                SELECT
                    p.*,
                    u.nama AS nama_akun_pemohon,
                    pengaju.nama AS nama_pengaju,
                    pet.nama AS nama_petugas

                FROM public.permohonan p

                LEFT JOIN public.users u
                    ON u.id_user = COALESCE(
                        p.id_user_pemohon,
                        p.id_user
                    )

                LEFT JOIN public.users pengaju
                    ON pengaju.id_user = p.id_user

                LEFT JOIN public.users pet
                    ON pet.id_user = p.id_petugas

                WHERE
                    p.id_user = :id
                    OR p.id_user_pemohon = :id

                ORDER BY p.id_permohonan DESC
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $userId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($role === 'petugas') {
            $sql = "
                SELECT
                    p.*,
                    u.nama AS nama_akun_pemohon,
                    pet.nama AS nama_petugas

                FROM public.permohonan p

                LEFT JOIN public.users u
                    ON u.id_user = COALESCE(
                        p.id_user_pemohon,
                        p.id_user
                    )

                LEFT JOIN public.users pet
                    ON pet.id_user = p.id_petugas

                WHERE
                    -- Petugas hanya melihat permohonan yang secara eksplisit
                    -- sudah ditugaskan Admin kepada akun petugas yang login.
                    p.id_petugas = :id

                ORDER BY
                    CASE p.status
                        WHEN 'menunggu_petugas' THEN 1
                        WHEN 'perlu_perbaikan' THEN 2
                        WHEN 'sedang_disurvei' THEN 3
                        WHEN 'menunggu_analisis' THEN 4
                        ELSE 5
                    END,
                    p.tanggal_pengajuan ASC
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $userId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($role === 'admin_pakar') {
            $sql = "
                SELECT
                    p.*,
                    u.nama AS nama_akun_pemohon,
                    pet.nama AS nama_petugas

                FROM public.permohonan p

                LEFT JOIN public.users u
                    ON u.id_user = COALESCE(
                        p.id_user_pemohon,
                        p.id_user
                    )

                LEFT JOIN public.users pet
                    ON pet.id_user = p.id_petugas

                ORDER BY
                    CASE p.status
                        WHEN 'menunggu_persetujuan' THEN 1
                        WHEN 'menunggu_analisis' THEN 2
                        WHEN 'sedang_disurvei' THEN 3
                        WHEN 'menunggu_petugas' THEN 4
                        WHEN 'perlu_perbaikan' THEN 5
                        ELSE 6
                    END,
                    p.id_permohonan DESC
            ";

            return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        }

        return [];
    }
}


/* ============================================================
   RIWAYAT PERMOHONAN
============================================================ */

if (!function_exists('fetch_history_rows')) {
    function fetch_history_rows(PDO $pdo, array $user): array
    {
        $role = $user['role'] ?? '';
        $userId = (int)($user['id_user'] ?? 0);

        $completed = "
            p.status IN ('hasil_tersedia', 'ditolak')
        ";

        $base = "
            SELECT
                p.*,
                u.nama AS nama_akun_pemohon,
                pet.nama AS nama_petugas

            FROM public.permohonan p

            LEFT JOIN public.users u
                ON u.id_user = COALESCE(
                    p.id_user_pemohon,
                    p.id_user
                )

            LEFT JOIN public.users pet
                ON pet.id_user = p.id_petugas

            WHERE
        ";

        if ($role === 'masyarakat') {
            $stmt = $pdo->prepare(
                $base . " ($completed)
                    AND (
                        p.id_user = :id
                        OR p.id_user_pemohon = :id
                    )
                    ORDER BY p.id_permohonan DESC"
            );

            $stmt->execute(['id' => $userId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($role === 'petugas') {
            $stmt = $pdo->prepare(
                $base . " ($completed)
                    AND p.id_petugas = :id
                    ORDER BY p.id_permohonan DESC"
            );

            $stmt->execute(['id' => $userId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($role === 'admin_pakar') {
            return $pdo->query(
                $base . " $completed
                    ORDER BY p.id_permohonan DESC"
            )->fetchAll(PDO::FETCH_ASSOC);
        }

        return [];
    }
}


/* ============================================================
   AKUN KEPALA DESA
============================================================ */

if (!function_exists('fetch_village_account_history')) {
    function fetch_village_account_history(PDO $pdo): array
    {
        $sql = "
            SELECT
                id_user,
                nama,
                username,
                nik,
                nama_desa,
                kecamatan_desa,
                kabupaten_desa,
                provinsi_desa,
                nomor_identitas_desa,
                status_verifikasi,
                catatan_verifikasi

            FROM public.users

            WHERE
                role = 'masyarakat'
                AND jenis_akun = 'kepala_desa'

            ORDER BY id_user DESC
        ";

        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}


/* ============================================================
   JAWABAN SURVEI
============================================================ */

if (!function_exists('fetch_answers_by_parameter')) {
    function fetch_answers_by_parameter(PDO $pdo, int $appId): array
    {
        $sql = "
            SELECT
                j.*,
                p.kode_parameter,
                p.nama_parameter

            FROM public.jawaban j

            INNER JOIN public.parameter p
                ON p.id_parameter = j.id_parameter

            WHERE j.id_permohonan = ?

            ORDER BY p.id_parameter
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$appId]);

        $result = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $answer) {
            $result[(int)$answer['id_parameter']] = $answer;
        }

        return $result;
    }
}


if (!function_exists('fetch_review_answers')) {
    function fetch_review_answers(PDO $pdo, int $appId): array
    {
        $sql = "
            SELECT
                p.kode_parameter,
                p.nama_parameter,
                j.id_jawaban,
                j.nilai_jawaban,
                j.catatan

            FROM public.parameter p

            LEFT JOIN public.jawaban j
                ON j.id_parameter = p.id_parameter
                AND j.id_permohonan = ?

            ORDER BY p.id_parameter
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$appId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


/* ============================================================
   BASIS ATURAN PAKAR
============================================================ */

if (!function_exists('fetch_rules')) {
    function fetch_rules(PDO $pdo): array
    {
        $sql = "
            SELECT
                r.id_rule,
                r.kode_rule,
                r.nama_rule,
                r.jenis_rule,
                r.aktif,
                r.id_fakta_kesimpulan,

                f.kode_fakta AS conclusion_code,
                f.nama_fakta AS conclusion_name

            FROM public.rule r

            LEFT JOIN public.fakta f
                ON f.id_fakta = r.id_fakta_kesimpulan

            ORDER BY r.id_rule
        ";

        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}


if (!function_exists('fetch_rule_conditions')) {
    function fetch_rule_conditions(PDO $pdo, int $ruleId): array
    {
        $sql = "
            SELECT
                rk.*,
                f.kode_fakta,
                f.nama_fakta

            FROM public.rule_kondisi rk

            INNER JOIN public.fakta f
                ON f.id_fakta = rk.id_fakta

            WHERE rk.id_rule = ?

            ORDER BY rk.urutan
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$ruleId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


if (!function_exists('fetch_all_rule_conditions')) {
    function fetch_all_rule_conditions(PDO $pdo): array
    {
        $sql = "
            SELECT
                rk.*,
                f.kode_fakta,
                f.nama_fakta

            FROM public.rule_kondisi rk

            INNER JOIN public.fakta f
                ON f.id_fakta = rk.id_fakta

            ORDER BY
                rk.id_rule,
                rk.urutan
        ";

        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int)$row['id_rule']][] = $row;
        }

        return $grouped;
    }
}


/* ============================================================
   HITUNG STATUS
============================================================ */

if (!function_exists('count_status')) {
    function count_status(
        PDO $pdo,
        string $where,
        array $params = []
    ): int {
        $sql = "
            SELECT COUNT(*)
            FROM public.permohonan p
            $where
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }
}


/* ============================================================
   REKOMENDASI HASIL ANALISIS
============================================================ */

if (!function_exists('fetch_analysis_recommendations')) {
    function fetch_analysis_recommendations(
        PDO $pdo,
        int $analysisId
    ): array {
        $sql = "
            SELECT
                r.kode_rekomendasi,
                r.nama_rekomendasi,
                r.deskripsi,
                rh.alasan

            FROM public.rekomendasi_hasil rh

            INNER JOIN public.rekomendasi r
                ON r.id_rekomendasi = rh.id_rekomendasi

            WHERE rh.id_hasil = ?

            ORDER BY r.kode_rekomendasi
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$analysisId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


/* ============================================================
   RIWAYAT PERUBAHAN PERMOHONAN
============================================================ */

if (!function_exists('fetch_application_history')) {
    function fetch_application_history(PDO $pdo, int $appId): array
    {
        $sql = "
            SELECT
                h.*,
                u.nama AS nama_aktor,
                u.role AS role_aktor

            FROM public.riwayat_permohonan h

            LEFT JOIN public.users u
                ON u.id_user = h.id_user

            WHERE h.id_permohonan = ?

            ORDER BY
                h.tanggal_perubahan DESC,
                h.id_riwayat DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$appId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


/* ============================================================
   MENYIMPAN RIWAYAT PERUBAHAN
============================================================ */

if (!function_exists('log_application_history')) {
    function log_application_history(
        PDO $pdo,
        int $appId,
        ?int $userId,
        string $event,
        string $description,
        $oldValue = null,
        $newValue = null,
        ?int $analysisId = null
    ): void {
        $encode = static function ($value): ?string {
            if ($value === null) {
                return null;
            }

            if (is_string($value)) {
                return $value;
            }

            return json_encode(
                $value,
                JSON_UNESCAPED_UNICODE |
                JSON_UNESCAPED_SLASHES
            );
        };

        $sql = "
            INSERT INTO public.riwayat_permohonan
            (
                id_permohonan,
                id_hasil,
                id_user,
                jenis_perubahan,
                keterangan,
                data_lama,
                data_baru,
                tanggal_perubahan
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $appId,
            $analysisId,
            $userId,
            $event,
            $description,
            $encode($oldValue),
            $encode($newValue)
        ]);
    }
}


/* ============================================================
   REKOMENDASI BERDASARKAN FAKTA
============================================================ */

if (!function_exists('build_recommendation_payload')) {
    function build_recommendation_payload(
        PDO $pdo,
        array $inference
    ): array {
        $trueFactIds = [];

        foreach (($inference['facts'] ?? []) as $factId => $value) {
            if ((string)$value === 'true') {
                $trueFactIds[] = (int)$factId;
            }
        }

        if (!$trueFactIds) {
            return [];
        }

        $marks = implode(
            ',',
            array_fill(0, count($trueFactIds), '?')
        );

        $sql = "
            SELECT
                fr.id_fakta,
                fr.id_rekomendasi,
                fr.alasan_template,

                f.kode_fakta,
                f.nama_fakta,

                r.kode_rekomendasi,
                r.nama_rekomendasi

            FROM public.fakta_rekomendasi fr

            INNER JOIN public.fakta f
                ON f.id_fakta = fr.id_fakta

            INNER JOIN public.rekomendasi r
                ON r.id_rekomendasi = fr.id_rekomendasi

            WHERE fr.id_fakta IN ($marks)

            ORDER BY
                r.kode_rekomendasi,
                f.id_fakta
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($trueFactIds);

        $derivedByFact = [];

        foreach (($inference['derived_facts'] ?? []) as $derived) {
            $derivedByFact[(int)$derived['id_fakta']] = $derived;
        }

        $grouped = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $factId = (int)$row['id_fakta'];

            $trigger = 'fakta survei';

            if (isset($derivedByFact[$factId])) {
                $ruleId = (int)$derivedByFact[$factId]['id_rule'];

                foreach (($inference['matched'] ?? []) as $matchedRule) {
                    if ((int)$matchedRule['id_rule'] === $ruleId) {
                        $trigger = 'aturan ' . $matchedRule['kode_rule'];
                        break;
                    }
                }
            }

            $reason = str_replace(
                ['{fakta}', '{kode_fakta}', '{pemicu}'],
                [
                    $row['nama_fakta'],
                    $row['kode_fakta'],
                    $trigger
                ],
                (string)$row['alasan_template']
            );

            $recommendationId = (int)$row['id_rekomendasi'];

            if (!isset($grouped[$recommendationId])) {
                $grouped[$recommendationId] = [
                    'id_rekomendasi' => $recommendationId,
                    'kode_rekomendasi' => $row['kode_rekomendasi'],
                    'nama_rekomendasi' => $row['nama_rekomendasi'],
                    'reasons' => []
                ];
            }

            $grouped[$recommendationId]['reasons'][] = $reason;
        }

        $result = [];

        foreach ($grouped as $item) {
            $item['alasan'] = implode(
                "\n",
                array_unique($item['reasons'])
            );

            unset($item['reasons']);

            $result[] = $item;
        }

        return $result;
    }
}


/* ============================================================
   DOKUMEN PEMBERITAHUAN
============================================================ */

if (!function_exists('fetch_application_documents')) {
    function fetch_application_documents(PDO $pdo, int $appId): array
    {
        $sql = "
            SELECT
                d.*,
                u.nama AS nama_penerbit

            FROM public.dokumen_pemberitahuan d

            LEFT JOIN public.users u
                ON u.id_user = d.id_penerbit

            WHERE d.id_permohonan = ?

            ORDER BY d.id_dokumen DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$appId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


if (!function_exists('fetch_document_history')) {
    function fetch_document_history(PDO $pdo, int $documentId): array
    {
        $sql = "
            SELECT
                rd.*,
                u.nama AS nama_aktor

            FROM public.riwayat_dokumen rd

            LEFT JOIN public.users u
                ON u.id_user = rd.id_user

            WHERE rd.id_dokumen = ?

            ORDER BY
                rd.tanggal_aktivitas DESC,
                rd.id_riwayat_dokumen DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$documentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


if (!function_exists('get_document')) {
    function get_document(PDO $pdo, int $documentId): ?array
    {
        $sql = "
            SELECT
                d.*,
                p.id_user AS id_pengaju,
                p.id_user_pemohon,
                p.nama_pemohon,
                p.nik_pemohon,
                u.nama AS nama_penerbit

            FROM public.dokumen_pemberitahuan d

            INNER JOIN public.permohonan p
                ON p.id_permohonan = d.id_permohonan

            LEFT JOIN public.users u
                ON u.id_user = d.id_penerbit

            WHERE d.id_dokumen = ?

            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$documentId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

/**
 * Menerbitkan surat hasil verifikasi dan menyimpan snapshot data.
 *
 * Dipanggil di dalam transaksi oleh proses persetujuan maupun
 * penerbitan dokumen manual. Tidak mengubah hasil analisis atau
 * struktur database.
 */
if (!function_exists('issue_result_document')) {
    function issue_result_document(
        PDO $pdo,
        array $application,
        array $analysis,
        array $issuer
    ): int {
        $applicationId = (int) ($application['id_permohonan'] ?? 0);
        $analysisId = (int) ($analysis['id_hasil'] ?? 0);

        if ($applicationId <= 0 || $analysisId <= 0) {
            throw new RuntimeException('Data permohonan atau hasil analisis tidak valid untuk penerbitan surat.');
        }

        if (($analysis['status_analisis'] ?? '') !== 'terverifikasi') {
            throw new RuntimeException('Surat hanya dapat diterbitkan untuk hasil analisis yang sudah terverifikasi.');
        }

        // Cegah penerbitan ganda untuk hasil analisis yang sama.
        $existing = $pdo->prepare(
            'SELECT id_dokumen
             FROM public.dokumen_pemberitahuan
             WHERE id_hasil = ?
             LIMIT 1'
        );
        $existing->execute([$analysisId]);
        $existingId = $existing->fetchColumn();

        if ($existingId !== false) {
            return (int) $existingId;
        }

        $priorityCode = trim((string) ($analysis['kode_prioritas'] ?? ''));
        if ($priorityCode === '') {
            throw new RuntimeException('Kode prioritas belum tersedia. Hasil analisis perlu diperiksa.');
        }

        $priorityInfo = function_exists('priority_assistance_status')
            ? priority_assistance_status($priorityCode)
            : [];
        $priorityName = (string) ($priorityInfo['label'] ?? $priorityCode);

        $recipient = trim((string) (
            $application['nama_pemohon']
            ?? $application['nama_akun_pemohon']
            ?? ''
        ));
        if ($recipient === '') {
            $recipient = 'Pemohon';
        }

        $address = trim((string) ($application['alamat'] ?? ''));
        $applicationCode = trim((string) ($application['kode_pengajuan'] ?? ''));
        if ($applicationCode === '' && function_exists('application_code')) {
            $applicationCode = application_code(
                $applicationId,
                $application['tanggal_pengajuan'] ?? null
            );
        }

        $issuerId = (int) ($issuer['id_user'] ?? 0);
        $score = $analysis['skor_total'] ?? null;
        $reason = trim((string) ($analysis['alasan_hasil'] ?? ''));

        $recommendations = fetch_analysis_recommendations($pdo, $analysisId);
        $recommendationSnapshot = json_encode(
            $recommendations,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        if ($recommendationSnapshot === false) {
            throw new RuntimeException('Snapshot rekomendasi gagal disiapkan.');
        }

        $summary = $reason !== ''
            ? $reason
            : 'Hasil analisis ' . $priorityCode . ' telah diverifikasi oleh Admin/Pakar.';

        if ($score !== null) {
            $summary .= "\nSkor kerentanan: "
                . number_format((float) $score, 2, ',', '.')
                . ' dari 100.';
        }

        $letterBody = "Surat pemberitahuan hasil verifikasi permohonan bantuan sosial.\n"
            . "Pemohon: " . $recipient . "\n"
            . "Nomor pengajuan: " . ($applicationCode !== '' ? $applicationCode : '-') . "\n"
            . "Hasil prioritas: " . $priorityCode . " - " . $priorityName . "\n"
            . $summary;

        // Nomor memuat ID permohonan dan ID hasil agar unik serta dapat dilacak.
        $letterNumber = sprintf(
            'SB-HV-%s-%06d-%06d',
            date('Ymd'),
            $applicationId,
            $analysisId
        );

        $insert = $pdo->prepare(
            'INSERT INTO public.dokumen_pemberitahuan (
                id_permohonan,
                id_hasil,
                id_penerbit,
                nomor_surat,
                tanggal_terbit,
                nama_penerima,
                alamat_penerima,
                kode_pengajuan,
                hasil_prioritas,
                nama_prioritas,
                ringkasan_hasil,
                rekomendasi_snapshot,
                isi_surat,
                status_dokumen
            ) VALUES (
                :id_permohonan,
                :id_hasil,
                :id_penerbit,
                :nomor_surat,
                CURRENT_TIMESTAMP,
                :nama_penerima,
                :alamat_penerima,
                :kode_pengajuan,
                :hasil_prioritas,
                :nama_prioritas,
                :ringkasan_hasil,
                :rekomendasi_snapshot,
                :isi_surat,
                :status_dokumen
            )
            RETURNING id_dokumen'
        );

        $insert->execute([
            'id_permohonan' => $applicationId,
            'id_hasil' => $analysisId,
            'id_penerbit' => $issuerId > 0 ? $issuerId : null,
            'nomor_surat' => $letterNumber,
            'nama_penerima' => function_exists('mb_substr')
                ? mb_substr($recipient, 0, 100, 'UTF-8')
                : substr($recipient, 0, 100),
            'alamat_penerima' => $address !== '' ? $address : null,
            'kode_pengajuan' => $applicationCode !== '' ? $applicationCode : null,
            'hasil_prioritas' => $priorityCode,
            'nama_prioritas' => $priorityName,
            'ringkasan_hasil' => $summary,
            'rekomendasi_snapshot' => $recommendationSnapshot,
            'isi_surat' => $letterBody,
            'status_dokumen' => 'terbit',
        ]);

        $documentId = $insert->fetchColumn();
        if (!$documentId) {
            throw new RuntimeException('Dokumen hasil gagal disimpan ke database.');
        }

        return (int) $documentId;
    }
}

/* ============================================================
   MANAJEMEN PETUGAS DAN WILAYAH KEPALA DESA
   ============================================================ */

/**
 * Mengambil akun Kepala Desa yang sudah terverifikasi.
 * Daftar ini digunakan pada form tambah dan edit petugas.
 */
if (!function_exists('fetch_verified_villages')) {
    function fetch_verified_villages(PDO $pdo): array
    {
        $sql = "
            SELECT
                id_user,
                nama,
                username,
                nama_desa,
                kecamatan_desa,
                kabupaten_desa,
                provinsi_desa,
                nomor_identitas_desa
            FROM public.users
            WHERE role = 'masyarakat'
              AND jenis_akun = 'kepala_desa'
              AND status_verifikasi = 'terverifikasi'
              AND NULLIF(TRIM(COALESCE(nama_desa, '')), '') IS NOT NULL
              AND NULLIF(TRIM(COALESCE(kecamatan_desa, '')), '') IS NOT NULL
            ORDER BY
                LOWER(COALESCE(nama_desa, '')) ASC,
                LOWER(COALESCE(kecamatan_desa, '')) ASC,
                nama ASC
        ";

        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}

/**
 * Mengambil seluruh akun petugas untuk tabel Manajemen Petugas.
 * Nama dan wilayah Kepala Desa terverifikasi dijadikan sumber utama.
 * Kolom wilayah pada akun petugas menjadi fallback untuk data lama.
 */
if (!function_exists('fetch_officers')) {
    function fetch_officers(PDO $pdo): array
    {
        $sql = "
            SELECT
                officer.id_user,
                officer.nama,
                officer.username,
                officer.id_kepala_desa,
                COALESCE(NULLIF(village.nama_desa, ''), officer.nama_desa) AS nama_desa,
                COALESCE(NULLIF(village.kecamatan_desa, ''), officer.kecamatan_desa) AS kecamatan_desa,
                COALESCE(NULLIF(village.kabupaten_desa, ''), officer.kabupaten_desa) AS kabupaten_desa,
                COALESCE(NULLIF(village.provinsi_desa, ''), officer.provinsi_desa) AS provinsi_desa,
                village.nama AS nama_kepala_desa,
                village.status_verifikasi AS status_kepala_desa
            FROM public.users AS officer
            LEFT JOIN public.users AS village
                ON village.id_user = officer.id_kepala_desa
               AND village.role = 'masyarakat'
               AND village.jenis_akun = 'kepala_desa'
            WHERE officer.role = 'petugas'
            ORDER BY officer.nama ASC, officer.id_user ASC
        ";

        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}

/**
 * Alias kompatibilitas untuk kode lama yang memakai nama fungsi ini.
 */
if (!function_exists('fetch_officers_for_admin')) {
    function fetch_officers_for_admin(PDO $pdo): array
    {
        return fetch_officers($pdo);
    }
}


/* ============================================================
   DOKUMEN UNGGAHAN DAN STORAGE PRIVAT
============================================================ */

if (!function_exists('fetch_uploaded_application_documents')) {
    function fetch_uploaded_application_documents(PDO $pdo, int $appId): array
    {
        if ($appId < 1) return [];
        $sql = "
            SELECT d.*, u.nama AS nama_pengunggah
            FROM public.dokumen_permohonan d
            LEFT JOIN public.users u ON u.id_user = d.diunggah_oleh
            WHERE d.id_permohonan = :id
            ORDER BY d.tanggal_upload ASC, d.id_dokumen_permohonan ASC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $appId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('fetch_village_registration_documents')) {
    /**
     * Ambil seluruh dokumen registrasi Kepala Desa.
     * $userId null berarti seluruh akun; angka tertentu membatasi satu akun.
     */
    function fetch_village_registration_documents(PDO $pdo, ?int $userId = null): array
    {
        $sql = "
            SELECT d.*,
                   COALESCE(to_jsonb(d)->>'tanggal_upload', to_jsonb(d)->>'created_at') AS tanggal_upload,
                   u.nama AS nama_pemilik, u.username,
                   u.nama_desa, u.kecamatan_desa, u.kabupaten_desa,
                   u.provinsi_desa, u.status_verifikasi
            FROM public.dokumen_registrasi_kepala_desa d
            INNER JOIN public.users u ON u.id_user = d.id_user
        ";
        if ($userId !== null && $userId > 0) {
            $sql .= ' WHERE d.id_user = :id_user';
        }
        $sql .= " ORDER BY COALESCE(to_jsonb(d)->>'tanggal_upload', to_jsonb(d)->>'created_at') DESC NULLS LAST, d.id_user DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($userId !== null && $userId > 0 ? ['id_user' => $userId] : []);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('create_private_storage_signed_url')) {
    function create_private_storage_signed_url(string $bucket, string $path, int $expiresIn = 900): ?string
    {
        $baseUrl = defined('SUPABASE_URL') ? (string) constant('SUPABASE_URL') : (string) (getenv('SUPABASE_URL') ?: '');
        $serviceKey = defined('SUPABASE_SERVICE_ROLE_KEY') ? (string) constant('SUPABASE_SERVICE_ROLE_KEY') : (string) (getenv('SUPABASE_SERVICE_ROLE_KEY') ?: '');
        $baseUrl = rtrim(trim($baseUrl), '/');
        $bucket = trim($bucket);
        $path = ltrim(trim($path), '/');
        if ($baseUrl === '' || $serviceKey === '' || $bucket === '' || $path === '') return null;
        if (!function_exists('curl_init')) throw new RuntimeException('Ekstensi PHP cURL belum aktif.');

        $encodedBucket = rawurlencode($bucket);
        $encodedPath = implode('/', array_map('rawurlencode', explode('/', $path)));
        $endpoint = $baseUrl . '/storage/v1/object/sign/' . $encodedBucket . '/' . $encodedPath;
        $payload = json_encode(['expiresIn' => max(60, min(3600, $expiresIn))], JSON_UNESCAPED_SLASHES);
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $serviceKey,
                'apikey: ' . $serviceKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        if ($response === false) throw new RuntimeException('Gagal menghubungi Supabase Storage: ' . $curlError);
        $result = json_decode((string) $response, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $message = is_array($result) ? (string) ($result['message'] ?? $result['error'] ?? $result['msg'] ?? '') : '';
            throw new RuntimeException('Supabase gagal membuat signed URL (HTTP ' . $httpCode . '). ' . ($message ?: 'Periksa bucket dan hak akses Storage.'));
        }
        $signedPath = is_array($result) ? (string) ($result['signedURL'] ?? $result['signedUrl'] ?? '') : '';
        if ($signedPath === '') throw new RuntimeException('Supabase tidak mengembalikan signed URL.');
        if (preg_match('~^https?://~i', $signedPath)) return $signedPath;
        if (strpos($signedPath, '/storage/v1/') === 0) return $baseUrl . $signedPath;
        if (strpos($signedPath, '/object/') === 0) return $baseUrl . '/storage/v1' . $signedPath;
        return $baseUrl . '/storage/v1/' . ltrim($signedPath, '/');
    }
}
