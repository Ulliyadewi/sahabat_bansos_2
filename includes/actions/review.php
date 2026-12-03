<?php
/** actions/review.php — Admin/Pakar menjalankan inferensi dan memverifikasi hasil. */

function action_classify(PDO $pdo, array $u, int $appId): void {
    require_role(['admin_pakar']);
    $app = get_application($pdo, $appId);
    if (!$app || $app['status'] !== 'menunggu_analisis') {
        throw new RuntimeException('Permohonan belum menunggu analisis.');
    }

    // Pastikan seluruh parameter survei sudah tersimpan sebelum inferensi dijalankan.
    $totalParams = (int)$pdo->query('SELECT COUNT(*) FROM parameter')->fetchColumn();
    $answerQ = $pdo->prepare('SELECT COUNT(*) FROM jawaban WHERE id_permohonan=?');
    $answerQ->execute([$appId]);
    if ((int)$answerQ->fetchColumn() !== $totalParams) {
        throw new RuntimeException('Data survei belum lengkap. Pastikan seluruh parameter telah diisi petugas.');
    }

    $pdo->beginTransaction();
    try {
        $inference = run_inference($pdo, $appId);

        // Hapus kesimpulan inferensi sebelumnya agar hasil terbaru tidak bercampur.
        $delete = $pdo->prepare("DELETE FROM fakta_pemohon WHERE id_permohonan=? AND sumber='inferensi'");
        $delete->execute([$appId]);

        // Simpan seluruh fakta kesimpulan yang dihasilkan Forward Chaining.
        $insert = $pdo->prepare(
            "INSERT INTO fakta_pemohon (id_permohonan,id_fakta,id_jawaban,id_rule,nilai,sumber)
             VALUES (?, ?, NULL, ?, ?, 'inferensi')
             ON CONFLICT (id_permohonan,id_fakta)
              DO UPDATE SET id_jawaban=NULL,id_rule=EXCLUDED.id_rule,nilai=EXCLUDED.nilai,sumber='inferensi'"
        );
        foreach ($inference['derived_facts'] as $fact) {
            $insert->execute([$appId, $fact['id_fakta'], $fact['id_rule'], $fact['nilai']]);
        }

        $priorityRules = $inference['matched_priority'];
        $answerRows = fetch_review_answers($pdo, $appId);
        $scoreAnswers = [];
        foreach ($answerRows as $answerRow) {
            $scoreAnswers[(string)$answerRow['kode_parameter']] = (string)($answerRow['nilai_jawaban'] ?? '');
        }
        $scoreResult = calculate_vulnerability_scores($scoreAnswers);
        $priorityCode = priority_from_score((int)$scoreResult['total']);

        $matchedDescriptions = [];
        foreach ($inference['matched'] as $rule) {
            $matchedDescriptions[] = $rule['kode_rule'] . ' - ' . $rule['nama_rule']
                . ' (kesimpulan: ' . $rule['kode_kesimpulan'] . ')';
        }

        if ($matchedDescriptions) {
            $reason = "Aturan yang terpenuhi:\n- " . implode("\n- ", $matchedDescriptions);
        } else {
            $reason = 'Tidak ada aturan aktif yang cocok dengan fakta hasil survei. Admin/Pakar perlu melakukan peninjauan manual.';
        }

        $reason .= "\nSkor kerentanan {$scoreResult['total']}/100 menghasilkan {$priorityCode} sesuai rentang skor P1-P10.";
        $reason .= "\nKesimpulan prioritas: " . priority_explanation(
            ['kode_prioritas' => $priorityCode, 'skor_total' => $scoreResult['total'], 'skor_detail' => json_encode($scoreResult['scores'])],
            $answerRows
        );

        $analysisId = save_analysis($pdo, $appId, (int)$u['id_user'], $priorityCode, 'perlu_verifikasi', $reason);
        $scoreUpdate = $pdo->prepare('UPDATE hasil_analisis SET skor_total=?, skor_detail=? WHERE id_hasil=?');
        $scoreUpdate->execute([$scoreResult['total'], json_encode($scoreResult['scores'], JSON_UNESCAPED_UNICODE), $analysisId]);

        // Simpan snapshot setiap rule yang terpenuhi beserta kondisi IF-nya.
        // Jika Admin mengubah rule di kemudian hari, jejak analisis lama tetap utuh.
        $snapshotInsert = $pdo->prepare(
            'INSERT INTO hasil_rule_snapshot
             (id_hasil,id_rule_asal,kode_rule,nama_rule,jenis_rule,kode_kesimpulan,nama_kesimpulan,kondisi_snapshot)
             VALUES (?,?,?,?,?,?,?,?)'
        );
        foreach ($inference['matched'] as $matchedRule) {
            $ruleConditions = fetch_rule_conditions($pdo, (int)$matchedRule['id_rule']);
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
                $analysisId, (int)$matchedRule['id_rule'], $matchedRule['kode_rule'],
                $matchedRule['nama_rule'], $matchedRule['jenis_rule'],
                $matchedRule['kode_kesimpulan'], $matchedRule['nama_kesimpulan'],
                json_encode($conditionSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        }

        // Hubungkan fakta input dan fakta hasil inferensi dengan rekomendasi yang relevan.
        $pdo->prepare('DELETE FROM rekomendasi_hasil WHERE id_hasil=?')->execute([$analysisId]);
        $recommendations = build_recommendation_payload($pdo, $inference);
        $saveRecommendation = $pdo->prepare('INSERT INTO rekomendasi_hasil (id_hasil,id_rekomendasi,alasan) VALUES (?,?,?)');
        foreach ($recommendations as $recommendation) {
            $saveRecommendation->execute([$analysisId,$recommendation['id_rekomendasi'],$recommendation['alasan']]);
        }
        log_application_history($pdo,$appId,(int)$u['id_user'],'analisis_dijalankan',
            'Admin/Pakar menjalankan Forward Chaining dan menghasilkan '.$analysisId,
            null,['kode_prioritas_otomatis'=>$priorityCode,'jumlah_rule_terpenuhi'=>count($inference['matched']),'jumlah_rekomendasi'=>count($recommendations)],$analysisId);
        $pdo->commit();

        flash('Forward Chaining selesai. Periksa seluruh aturan yang terpenuhi sebelum menyetujui hasil.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    header('Location: index.php?page=review&id=' . $appId);
    exit;
}

function action_approve_analysis(PDO $pdo, array $u, int $appId): void {
    require_role(['admin_pakar']);
    $app = get_application($pdo, $appId);
    if (!$app || $app['status'] !== 'menunggu_analisis') {
        throw new RuntimeException('Permohonan tidak sedang menunggu tinjauan.');
    }

    $latest = latest_analysis($pdo, $appId);
    if (!$latest) {
        throw new RuntimeException('Jalankan Forward Chaining terlebih dahulu sebelum menyetujui hasil.');
    }

    $allowed = $pdo->query("SELECT kode_fakta FROM fakta WHERE kode_fakta LIKE 'PRI%' ORDER BY kode_fakta")->fetchAll(PDO::FETCH_COLUMN);
    $priority = trim((string)($latest['kode_prioritas'] ?? ''));
    if ($priority === '' || !in_array($priority, $allowed, true)) {
        throw new RuntimeException('Forward Chaining belum menghasilkan kode prioritas PRI yang valid. Periksa rule prioritas sebelum menyetujui hasil.');
    }

    $reason = trim((string)($_POST['catatan_admin'] ?? ''));
    if ($reason === '') {
        $reason = trim((string)($latest['alasan_hasil'] ?? ''));
    }
    if ($reason === '') {
        $reason = 'Hasil analisis diverifikasi berdasarkan data survei dan aturan sistem pakar.';
    }

    $pdo->beginTransaction();
    try {
        $oldVerification = ['kode_prioritas'=>$latest['kode_prioritas'] ?? null,'status_analisis'=>$latest['status_analisis'] ?? null,'alasan_hasil'=>$latest['alasan_hasil'] ?? null];
        $newVerification = ['kode_prioritas'=>$priority,'status_analisis'=>'terverifikasi','alasan_hasil'=>$reason];
        $q = $pdo->prepare(
            "UPDATE hasil_analisis
             SET id_pakar=?, kode_prioritas=?, status_analisis='terverifikasi', alasan_hasil=?, tanggal_analisis=NOW()
             WHERE id_hasil=?"
        );
        $q->execute([$u['id_user'], $priority, $reason, $latest['id_hasil']]);

        $status = $pdo->prepare("UPDATE permohonan SET status='hasil_tersedia' WHERE id_permohonan=? AND status='menunggu_analisis'");
        $status->execute([$appId]);
        if ($status->rowCount() !== 1) {
            throw new RuntimeException('Status permohonan berubah. Muat ulang halaman sebelum melanjutkan.');
        }
        log_application_history($pdo,$appId,(int)$u['id_user'],'hasil_diverifikasi',
            'Admin/Pakar menetapkan hasil akhir '.$priority.' dan menyetujui analisis.',$oldVerification,$newVerification,(int)$latest['id_hasil']);

        // Surat PDF diterbitkan otomatis setelah verifikasi Admin/Pakar, bukan saat inferensi mentah selesai.
        $verifiedAnalysis = $latest;
        $verifiedAnalysis['status_analisis'] = 'terverifikasi';
        $verifiedAnalysis['kode_prioritas'] = $priority;
        $verifiedAnalysis['alasan_hasil'] = $reason;
        $documentId = issue_result_document($pdo,$app,$verifiedAnalysis,$u);
        log_application_history($pdo,$appId,(int)$u['id_user'],'dokumen_diterbitkan',
            'Surat pemberitahuan hasil diterbitkan otomatis setelah verifikasi.',null,['id_dokumen'=>$documentId],(int)$latest['id_hasil']);

        $priorityLabel = preg_replace('/^PRI/','P',$priority);
        notify_application_parties(
            $pdo,$app,
            'Hasil permohonan telah diverifikasi',
            'Hasil analisis '.$priorityLabel.' telah diverifikasi. Surat pemberitahuan resmi tersedia untuk diunduh dalam format PDF.',
            'download_document.php?id='.$documentId,
            'success'
        );
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    flash('Hasil telah diverifikasi. Surat PDF diterbitkan otomatis dan notifikasi dikirim kepada akun pemohon serta Kepala Desa jika terhubung.');
    header('Location: index.php?page=review&id=' . $appId);
    exit;
}

function action_return_survey(PDO $pdo, array $u, int $appId): void {
    require_role(['admin_pakar']);
    $app = get_application($pdo, $appId);
    if (!$app || $app['status'] !== 'menunggu_analisis') {
        throw new RuntimeException('Permohonan tidak sedang menunggu tinjauan.');
    }

    $note = trim((string)($_POST['catatan_admin'] ?? ''));
    if ($note === '') {
        throw new RuntimeException('Tuliskan bagian survei yang perlu diperbaiki agar petugas mendapat arahan yang jelas.');
    }

    $latest = latest_analysis($pdo, $appId);
    $pdo->beginTransaction();
    try {
        if ($latest) {
            $q = $pdo->prepare("UPDATE hasil_analisis SET id_pakar=?, status_analisis='perlu_perbaikan', alasan_hasil=?, tanggal_analisis=NOW() WHERE id_hasil=?");
            $q->execute([$u['id_user'], $note, $latest['id_hasil']]);
        } else {
            save_analysis($pdo, $appId, (int)$u['id_user'], null, 'perlu_perbaikan', $note);
        }
        $pdo->prepare("UPDATE permohonan SET status='perlu_perbaikan' WHERE id_permohonan=? AND status='menunggu_analisis'")->execute([$appId]);
        log_application_history($pdo,$appId,(int)$u['id_user'],'survei_dikembalikan',
            'Admin/Pakar mengembalikan survei kepada petugas untuk diperbaiki.',null,['catatan'=>$note],$latest ? (int)$latest['id_hasil'] : null);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    flash('Permohonan dikembalikan kepada petugas untuk diperbaiki.', 'warning');
    redirect_to('dashboard');
}
