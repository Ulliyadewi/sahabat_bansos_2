<?php
/** Penerbitan dokumen hasil oleh Admin/Pakar. */
function action_issue_document(PDO $pdo, array $u, int $appId): void {
    require_role(['admin_pakar']);
    $app=get_application($pdo,$appId);
    if (!$app || $app['status']!=='hasil_tersedia') {
        throw new RuntimeException('Surat hanya dapat diterbitkan setelah hasil permohonan disetujui.');
    }
    $analysis=latest_analysis($pdo,$appId);
    if (!$analysis || ($analysis['status_analisis'] ?? '')!=='terverifikasi') {
        throw new RuntimeException('Hasil analisis belum terverifikasi.');
    }
    $pdo->beginTransaction();
    try {
        $documentId=issue_result_document($pdo,$app,$analysis,$u);
        log_application_history($pdo,$appId,(int)$u['id_user'],'dokumen_diterbitkan',
            'Admin/Pakar menerbitkan surat pemberitahuan hasil.',null,['id_dokumen'=>$documentId],(int)$analysis['id_hasil']);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    flash('Surat pemberitahuan berhasil diterbitkan.');
    header('Location: index.php?page=review&id='.$appId);
    exit;
}
