<?php
/** actions/survey.php — petugas menyimpan hasil survei & mengirim ke Admin. */

function action_save_survey(PDO $pdo, array $u, int $appId): void {
    require_role(['petugas']);
    $app = get_application($pdo, $appId);
    if (!$app || (int)$app['id_petugas'] !== (int)$u['id_user']) {
        throw new RuntimeException('Permohonan ini bukan tanggung jawab kamu.');
    }
    if (!in_array($app['status'], ['sedang_disurvei', 'perlu_perbaikan'], true)) {
        throw new RuntimeException('Status permohonan tidak mengizinkan perubahan survei.');
    }

    $params = $pdo->query('SELECT id_parameter,kode_parameter,nama_parameter FROM parameter ORDER BY id_parameter')->fetchAll();
    $pdo->beginTransaction();

    // 1) Simpan jawaban per parameter
    $answerIds = [];
    foreach ($params as $p) {
        $key   = 'par_' . (int)$p['id_parameter'];
        $value = trim((string)($_POST[$key] ?? ''));
        if ($value === '') throw new RuntimeException('Semua 10 parameter survei wajib diisi.');
        $note = trim((string)($_POST['catatan_' . (int)$p['id_parameter']] ?? ''));

        $q = $pdo->prepare('INSERT INTO jawaban (id_permohonan,id_parameter,nilai_jawaban,catatan) VALUES (?,?,?,?) ON CONFLICT (id_permohonan,id_parameter)
            DO UPDATE SET nilai_jawaban=EXCLUDED.nilai_jawaban,catatan=EXCLUDED.catatan');
        $q->execute([$appId, $p['id_parameter'], $value, $note !== '' ? $note : null]);

        $aq = $pdo->prepare('SELECT id_jawaban FROM jawaban WHERE id_permohonan=? AND id_parameter=?');
        $aq->execute([$appId, $p['id_parameter']]);
        $answerIds[(int)$p['id_parameter']] = (int)$aq->fetchColumn();
    }

    // 2) Ubah jawaban menjadi fakta (lihat includes/survey_facts.php)
    $pdo->prepare('DELETE FROM fakta_pemohon WHERE id_permohonan=?')->execute([$appId]);
    $answers = [];
    foreach ($params as $p) {
        $answers[(string)$p['kode_parameter']] = trim((string)($_POST['par_' . (int)$p['id_parameter']] ?? ''));
    }
    $factMap        = build_fact_map($answers);
    $factAnswerParam = fact_answer_param_map();

    $insertFact = $pdo->prepare("INSERT INTO fakta_pemohon (id_permohonan,id_fakta,id_jawaban,id_rule,nilai,sumber) VALUES (?,?,?,NULL,?,'input')");
    foreach ($factMap as $factId => $value) {
        $pId      = $factAnswerParam[$factId] ?? null;
        $answerId = $pId ? ($answerIds[$pId] ?? null) : null;
        $insertFact->execute([$appId, $factId, $answerId, $value]);
    }

    // 3) Kirim ke Admin
    $pdo->prepare("UPDATE permohonan SET status='menunggu_analisis' WHERE id_permohonan=?")->execute([$appId]);
    $pdo->commit();

    flash('Hasil survei tersimpan dan berhasil diajukan ke Admin/Pakar.');
    redirect_to('dashboard');
}
