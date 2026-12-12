
<?php
/**
 * actions/review.php
 * Admin/Pakar menjalankan inferensi dan memverifikasi hasil.
 */

function action_classify(PDO $pdo, array $u, int $appId): void
{
    require_role(['admin_pakar']);

    $app = get_application($pdo, $appId);

    if (!$app || $app['status'] !== 'menunggu_analisis') {
        throw new RuntimeException('Permohonan belum menunggu analisis.');
    }

    // Pastikan seluruh parameter survei sudah tersimpan.
    $totalParams = (int)$pdo->query(
        'SELECT COUNT(*) FROM parameter'
    )->fetchColumn();

    $answerQ = $pdo->prepare(
        'SELECT COUNT(*)
         FROM jawaban
         WHERE id_permohonan = ?'
    );

    $answerQ->execute([$appId]);

    if ((int)$answerQ->fetchColumn() !== $totalParams) {
        throw new RuntimeException(
            'Data survei belum lengkap. Pastikan seluruh parameter telah diisi petugas.'
        );
    }

    $pdo->beginTransaction();

    try {
        // 1. Jalankan Forward Chaining untuk memperoleh fakta turunan.
        $inference = run_inference($pdo, $appId);

        // 2. Hapus fakta inferensi lama.
        $delete = $pdo->prepare(
            "DELETE FROM fakta_pemohon
             WHERE id_permohonan = ?
               AND sumber = 'inferensi'"
        );

        $delete->execute([$appId]);

        // 3. Simpan fakta hasil inferensi terbaru.
        $insert = $pdo->prepare(
            "INSERT INTO fakta_pemohon
                (id_permohonan,id_fakta,id_jawaban,id_rule,nilai,sumber)
             VALUES (?, ?, NULL, ?, ?, 'inferensi')
             ON CONFLICT (id_permohonan,id_fakta)
             DO UPDATE SET
                id_jawaban = NULL,
                id_rule = EXCLUDED.id_rule,
                nilai = EXCLUDED.nilai,
                sumber = 'inferensi'"
        );

        foreach ($inference['derived_facts'] as $fact) {
            $insert->execute([
                $appId,
                $fact['id_fakta'],
                $fact['id_rule'],
                $fact['nilai'],
            ]);
        }

        // 4. Ambil jawaban survei untuk menghitung skor.
        $answerRows = fetch_review_answers($pdo, $appId);

        $scoreAnswers = [];

        foreach ($answerRows as $answerRow) {
            $scoreAnswers[
                (string)$answerRow['kode_parameter']
            ] = (string)($answerRow['nilai_jawaban'] ?? '');
        }

        // 5. Hitung skor K01-K10.
        $scoreResult = calculate_vulnerability_scores($scoreAnswers);

        // 6. Tentukan prioritas hanya berdasarkan skor.
        $priorityCode = priority_from_score(
            (int)$scoreResult['total']
        );

        // 7. Susun keterangan rule yang terpenuhi.
        $matchedDescriptions = [];

        foreach ($inference['matched'] as $rule) {
            $matchedDescriptions[] =
                $rule['kode_rule']
                . ' - '
                . $rule['nama_rule']
                . ' (kesimpulan: '
                . $rule['kode_kesimpulan']
                . ')';
        }

        if (!empty($matchedDescriptions)) {
            $reason = "Aturan indikator yang terpenuhi:\n- "
                . implode("\n- ", $matchedDescriptions);
        } else {
            $reason = 'Tidak ada aturan indikator aktif yang cocok '
                . 'dengan fakta hasil survei. Admin/Pakar perlu '
                . 'melakukan peninjauan manual.';
        }

        // 8. Tambahkan informasi skor dan prioritas.
        $reason .= "\nSkor kerentanan "
            . $scoreResult['total']
            . "/100 menghasilkan "
            . $priorityCode
            . " berdasarkan rentang skor P1-P10.";

        $reason .= "\nKesimpulan prioritas: "
            . priority_explanation(
                [
                    'kode_prioritas' => $priorityCode,
                    'skor_total' => $scoreResult['total'],
                    'skor_detail' => json_encode(
                        $scoreResult['scores'],
                        JSON_UNESCAPED_UNICODE
                    ),
                ],
                $answerRows
            );

        // 9. Simpan hasil analisis.
        $analysisId = save_analysis(
            $pdo,
            $appId,
            (int)$u['id_user'],
            $priorityCode,
            'perlu_verifikasi',
            $reason
        );

        $scoreUpdate = $pdo->prepare(
            'UPDATE hasil_analisis
             SET skor_total = ?, skor_detail = ?
             WHERE id_hasil = ?'
        );

        $scoreUpdate->execute([
            $scoreResult['total'],
            json_encode(
                $scoreResult['scores'],
                JSON_UNESCAPED_UNICODE
            ),
            $analysisId,
        ]);

        // 10. Simpan snapshot rule yang terpenuhi.
        $snapshotInsert = $pdo->prepare(
            'INSERT INTO hasil_rule_snapshot
                (
                    id_hasil,
                    id_rule_asal,
                    kode_rule,
                    nama_rule,
                    jenis_rule,
                    kode_kesimpulan,
                    nama_kesimpulan,
                    kondisi_snapshot
                )
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($inference['matched'] as $matchedRule) {
            $ruleConditions = fetch_rule_conditions(
                $pdo,
                (int)$matchedRule['id_rule']
            );

            $conditionSnapshot = [];

            foreach ($ruleConditions as $condition) {
                $conditionSnapshot[] = [
                    'urutan' => (int)$condition['urutan'],
                    'kode_fakta' => $condition['kode_fakta'],
                    'operator' => $condition['operator'],
                    'nilai_kondisi' => $condition['nilai_kondisi'],
                    'operator_logika' => $condition['operator_logika'],
                ];
            }

            $snapshotInsert->execute([
                $analysisId,
                (int)$matchedRule['id_rule'],
                $matchedRule['kode_rule'],
                $matchedRule['nama_rule'],
                $matchedRule['jenis_rule'],
                $matchedRule['kode_kesimpulan'],
                $matchedRule['nama_kesimpulan'],
                json_encode(
                    $conditionSnapshot,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ),
            ]);
        }

        // 11. Buat rekomendasi berdasarkan fakta input dan fakta turunan.
        $pdo->prepare(
            'DELETE FROM rekomendasi_hasil WHERE id_hasil = ?'
        )->execute([$analysisId]);

        $recommendations = build_recommendation_payload(
            $pdo,
            $inference
        );

        $saveRecommendation = $pdo->prepare(
            'INSERT INTO rekomendasi_hasil
                (id_hasil,id_rekomendasi,alasan)
             VALUES (?,?,?)'
        );

        foreach ($recommendations as $recommendation) {
            $saveRecommendation->execute([
                $analysisId,
                $recommendation['id_rekomendasi'],
                $recommendation['alasan'],
            ]);
        }

        // 12. Catat riwayat analisis.
        log_application_history(
            $pdo,
            $appId,
            (int)$u['id_user'],
            'analisis_dijalankan',
            'Admin/Pakar menjalankan Forward Chaining dan menghasilkan '
                . $analysisId,
            null,
            [
                'kode_prioritas_otomatis' => $priorityCode,
                'skor_total' => $scoreResult['total'],
                'jumlah_rule_terpenuhi' => count($inference['matched']),
                'jumlah_rekomendasi' => count($recommendations),
            ],
            $analysisId
        );

        $pdo->commit();

        flash(
            'Analisis selesai. Periksa hasil Forward Chaining, skor, '
            . 'dan rekomendasi sebelum menyetujui hasil.'
        );

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }

    header('Location: index.php?page=review&id=' . $appId);
    exit;
}

/**
 * Admin/Pakar menyetujui hasil analisis.
 */
function action_approve_analysis(PDO $pdo, array $u, int $appId): void
{
    require_role(['admin_pakar']);

    $app = get_application($pdo, $appId);

    if (!$app || $app['status'] !== 'menunggu_analisis') {
        throw new RuntimeException(
            'Permohonan tidak sedang menunggu tinjauan.'
        );
    }

    $latest = latest_analysis($pdo, $appId);

    if (!$latest) {
        throw new RuntimeException(
            'Jalankan analisis terlebih dahulu sebelum menyetujui hasil.'
        );
    }

    // Pastikan kode prioritas merupakan PRI01-PRI10 yang tersedia.
    $allowed = $pdo->query(
        "SELECT kode_fakta
         FROM fakta
         WHERE kode_fakta LIKE 'PRI%'
         ORDER BY kode_fakta"
    )->fetchAll(PDO::FETCH_COLUMN);

    $priority = trim(
        (string)($latest['kode_prioritas'] ?? '')
    );

    if (
        $priority === ''
        || !in_array($priority, $allowed, true)
    ) {
        throw new RuntimeException(
            'Kode prioritas hasil perhitungan skor tidak valid. '
            . 'Periksa kembali perhitungan K01-K10 dan data fakta PRI.'
        );
    }

    $reason = trim(
        (string)($_POST['catatan_admin'] ?? '')
    );

    if ($reason === '') {
        $reason = trim(
            (string)($latest['alasan_hasil'] ?? '')
        );
    }

    if ($reason === '') {
        $reason = 'Hasil analisis diverifikasi berdasarkan data '
            . 'survei, perhitungan skor, dan aturan sistem pakar.';
    }

    $pdo->beginTransaction();

    try {
        $oldVerification = [
            'kode_prioritas' => $latest['kode_prioritas'] ?? null,
            'status_analisis' => $latest['status_analisis'] ?? null,
            'alasan_hasil' => $latest['alasan_hasil'] ?? null,
        ];

        $newVerification = [
            'kode_prioritas' => $priority,
            'status_analisis' => 'terverifikasi',
            'alasan_hasil' => $reason,
        ];

        $q = $pdo->prepare(
            "UPDATE hasil_analisis
             SET
                id_pakar = ?,
                kode_prioritas = ?,
                status_analisis = 'terverifikasi',
                alasan_hasil = ?,
                tanggal_analisis = NOW()
             WHERE id_hasil = ?"
        );

        $q->execute([
            $u['id_user'],
            $priority,
            $reason,
            $latest['id_hasil'],
        ]);

        // Ubah status permohonan.
        $status = $pdo->prepare(
            "UPDATE permohonan
             SET status = 'hasil_tersedia'
             WHERE id_permohonan = ?
               AND status = 'menunggu_analisis'"
        );

        $status->execute([$appId]);

        if ($status->rowCount() !== 1) {
            throw new RuntimeException(
                'Status permohonan berubah. Muat ulang halaman sebelum melanjutkan.'
            );
        }

        // Catat verifikasi.
        log_application_history(
            $pdo,
            $appId,
            (int)$u['id_user'],
            'hasil_diverifikasi',
            'Admin/Pakar menetapkan hasil akhir '
                . $priority
                . ' dan menyetujui analisis.',
            $oldVerification,
            $newVerification,
            (int)$latest['id_hasil']
        );

        // Terbitkan surat setelah hasil diverifikasi.
        $verifiedAnalysis = $latest;
        $verifiedAnalysis['status_analisis'] = 'terverifikasi';
        $verifiedAnalysis['kode_prioritas'] = $priority;
        $verifiedAnalysis['alasan_hasil'] = $reason;

        $documentId = issue_result_document(
            $pdo,
            $app,
            $verifiedAnalysis,
            $u
        );

        log_application_history(
            $pdo,
            $appId,
            (int)$u['id_user'],
            'dokumen_diterbitkan',
            'Surat pemberitahuan hasil diterbitkan otomatis setelah verifikasi.',
            null,
            ['id_dokumen' => $documentId],
            (int)$latest['id_hasil']
        );

        // Kirim notifikasi kepada pemohon.
        $priorityLabel = preg_replace('/^PRI/', 'P', $priority);

        notify_application_parties(
            $pdo,
            $app,
            'Hasil permohonan telah diverifikasi',
            'Hasil analisis '
                . $priorityLabel
                . ' telah diverifikasi. Surat pemberitahuan tersedia '
                . 'untuk diunduh dalam format PDF.',
            'download_document.php?id=' . $documentId,
            'success'
        );

        $pdo->commit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }

    flash(
        'Hasil telah diverifikasi. Surat PDF diterbitkan dan notifikasi dikirim.'
    );

    header('Location: index.php?page=review&id=' . $appId);
    exit;
}

/**
 * Admin/Pakar mengembalikan survei untuk diperbaiki.
 */
function action_return_survey(PDO $pdo, array $u, int $appId): void
{
    require_role(['admin_pakar']);

    $app = get_application($pdo, $appId);

    if (!$app || $app['status'] !== 'menunggu_analisis') {
        throw new RuntimeException(
            'Permohonan tidak sedang menunggu tinjauan.'
        );
    }

    $note = trim(
        (string)($_POST['catatan_admin'] ?? '')
    );

    if ($note === '') {
        throw new RuntimeException(
            'Tuliskan bagian survei yang perlu diperbaiki '
            . 'agar petugas mendapat arahan yang jelas.'
        );
    }

    $latest = latest_analysis($pdo, $appId);

    $pdo->beginTransaction();

    try {
        if ($latest) {
            $q = $pdo->prepare(
                "UPDATE hasil_analisis
                 SET
                    id_pakar = ?,
                    status_analisis = 'perlu_perbaikan',
                    alasan_hasil = ?,
                    tanggal_analisis = NOW()
                 WHERE id_hasil = ?"
            );

            $q->execute([
                $u['id_user'],
                $note,
                $latest['id_hasil'],
            ]);

        } else {
            save_analysis(
                $pdo,
                $appId,
                (int)$u['id_user'],
                null,
                'perlu_perbaikan',
                $note
            );
        }

        $pdo->prepare(
            "UPDATE permohonan
             SET status = 'perlu_perbaikan'
             WHERE id_permohonan = ?
               AND status = 'menunggu_analisis'"
        )->execute([$appId]);

        log_application_history(
            $pdo,
            $appId,
            (int)$u['id_user'],
            'survei_dikembalikan',
            'Admin/Pakar mengembalikan survei kepada petugas untuk diperbaiki.',
            null,
            ['catatan' => $note],
            $latest ? (int)$latest['id_hasil'] : null
        );

        $pdo->commit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }

    flash(
        'Permohonan dikembalikan kepada petugas untuk diperbaiki.',
        'warning'
    );

    redirect_to('dashboard');
}
