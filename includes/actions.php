<?php
/**
 * actions.php — penerima semua request POST (dispatcher).
 * Logika tiap aksi ada di folder includes/actions/.
 * Untuk menambah aksi baru: buat fungsinya, lalu daftarkan di $handlers di bawah.
 */

require_once __DIR__ . '/survey_facts.php';
require_once __DIR__ . '/inference.php';
require_once __DIR__ . '/actions/auth.php';
require_once __DIR__ . '/actions/application.php';
require_once __DIR__ . '/actions/survey.php';
require_once __DIR__ . '/actions/review.php';
require_once __DIR__ . '/actions/document.php';
require_once __DIR__ . '/actions/rules.php';
require_once __DIR__ . '/actions/revision.php';

function dispatch_action(PDO $pdo): void {
    $action = (string)($_POST['action'] ?? '');

    // Aksi yang boleh dilakukan sebelum login / saat logout
    if ($action === 'login')  action_login($pdo);
    if ($action === 'register') action_register($pdo);
    if ($action === 'logout') action_logout();

    if (!current_user()) throw new RuntimeException('Silakan login terlebih dahulu.');
    $u     = current_user();
    $appId = (int)($_POST['id_permohonan'] ?? 0);

    $handlers = [
        'create_application' => 'action_create_application',
        'create_officer' => 'action_create_officer',
        'update_officer' => 'action_update_officer',
        'delete_officer' => 'action_delete_officer',
        'assign_officer' => 'action_assign_officer', // masyarakat / kepala desa terverifikasi
        'verify_village_account' => 'action_verify_village_account', // admin_pakar / kepala desa terverifikasi
        'approve_application' => 'action_approve_application', // admin_pakar
        'reject_application' => 'action_reject_application', // admin_pakar
        'take_survey'        => 'action_take_survey',        // petugas
        'save_survey'        => 'action_save_survey',        // petugas
        'classify'           => 'action_classify',           // admin_pakar
        'approve_analysis'   => 'action_approve_analysis',   // admin_pakar
        'return_survey'      => 'action_return_survey',
        'issue_document'     => 'action_issue_document',      // admin_pakar
        'save_rule'          => 'action_save_rule',
        'toggle_rule'        => 'action_toggle_rule',
    ];
    if (!isset($handlers[$action])) throw new RuntimeException('Tindakan tidak dikenali.');
    $handlers[$action]($pdo, $u, $appId);
}

/** Mengembalikan pesan error ('' jika tidak ada error). */
function handle_post_request(PDO $pdo): string {
    $postedToken = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'], (string)$postedToken)) {
        return 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    try {
        dispatch_action($pdo);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return $e->getMessage();
    }
    return '';
}
