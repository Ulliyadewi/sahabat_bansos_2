<?php
/**
 * actions.php — penerima semua request POST (dispatcher).
 * Logika tiap aksi ada di folder includes/actions/.
 * Untuk menambah aksi baru: buat fungsinya, lalu daftarkan di $handlers di bawah.
 */

require_once __DIR__ . '/repository.php';
require_once __DIR__ . '/survey_facts.php';
require_once __DIR__ . '/inference.php';

require_once __DIR__ . '/actions/auth.php';
require_once __DIR__ . '/actions/application.php';
require_once __DIR__ . '/actions/survey.php';
require_once __DIR__ . '/actions/review.php';
require_once __DIR__ . '/actions/document.php';
require_once __DIR__ . '/actions/rules.php';
require_once __DIR__ . '/actions/revision.php';

/**
 * Menjalankan aksi berdasarkan nilai POST "action".
 */
function dispatch_action(PDO $pdo): void
{
    $action = (string) ($_POST['action'] ?? '');

    // Aksi autentikasi yang boleh dilakukan sebelum login.
    if ($action === 'login') {
        action_login($pdo);
        return;
    }

    if ($action === 'register') {
        action_register($pdo);
        return;
    }

    if ($action === 'logout') {
        action_logout();
        return;
    }

    if (!current_user()) {
        throw new RuntimeException('Silakan login terlebih dahulu.');
    }

    $user = current_user();
    $appId = (int) ($_POST['id_permohonan'] ?? 0);

    $handlers = [
        'create_application'     => 'action_create_application',
        'create_officer'         => 'action_create_officer',
        'update_officer'         => 'action_update_officer',
        'delete_officer'         => 'action_delete_officer',
        'assign_officer'         => 'action_assign_officer',
        'verify_village_account' => 'action_verify_village_account',
        'approve_application'    => 'action_approve_application',
        'reject_application'     => 'action_reject_application',
        'take_survey'            => 'action_take_survey',
        'save_survey'            => 'action_save_survey',
        'classify'               => 'action_classify',
        'approve_analysis'       => 'action_approve_analysis',
        'return_survey'          => 'action_return_survey',
        'issue_document'         => 'action_issue_document',
        'save_rule'              => 'action_save_rule',
        'toggle_rule'            => 'action_toggle_rule',
    ];

    if (!isset($handlers[$action])) {
        throw new RuntimeException('Tindakan tidak dikenali.');
    }

    $handler = $handlers[$action];

    if (!function_exists($handler)) {
        throw new RuntimeException(
            'Handler aksi "' . $action . '" tidak ditemukan. Periksa file includes/actions/.'
        );
    }

    // Pesan default keberhasilan dipasang sebelum handler dijalankan.
    // Handler yang sudah memiliki pesan khusus dapat menimpanya melalui flash().
    // Jika handler gagal, handle_post_request() akan menghapus pesan ini.
    $successMessages = [
        'create_application'     => 'Permohonan berhasil dikirim. Kamu dapat memantau statusnya melalui menu Riwayat Pengajuan.',
        'create_officer'         => 'Akun petugas berhasil ditambahkan.',
        'update_officer'         => 'Data petugas berhasil diperbarui.',
        'delete_officer'         => 'Akun petugas berhasil dihapus.',
        'assign_officer'         => 'Petugas survei berhasil ditetapkan untuk permohonan ini.',
        'verify_village_account' => 'Proses verifikasi akun Kepala Desa berhasil disimpan.',
        'approve_application'    => 'Permohonan berhasil disetujui dan diteruskan ke antrean petugas.',
        'reject_application'     => 'Permohonan berhasil diproses dengan keputusan penolakan.',
        'take_survey'            => 'Tugas survei berhasil diambil dan siap dikerjakan.',
        'save_survey'            => 'Hasil survei berhasil disimpan dan dikirim untuk ditinjau Admin/Pakar.',
        'classify'               => 'Analisis sistem pakar berhasil dijalankan.',
        'approve_analysis'       => 'Hasil analisis berhasil disetujui.',
        'return_survey'          => 'Hasil survei berhasil dikembalikan kepada petugas untuk diperbaiki.',
        'issue_document'         => 'Dokumen hasil berhasil diterbitkan.',
        'save_rule'              => 'Aturan sistem pakar berhasil disimpan.',
        'toggle_rule'            => 'Status aturan berhasil diperbarui.',
    ];

    if (isset($successMessages[$action])) {
        flash($successMessages[$action], 'success');
    }

    $handler($pdo, $user, $appId);
}

/**
 * Membatalkan transaksi secara aman.
 *
 * Koneksi PDO dapat terputus sebelum rollback dijalankan. Karena itu,
 * kegagalan rollback tidak boleh menimpa exception asli yang menyebabkan
 * proses aksi gagal.
 */
function safe_rollback(PDO $pdo): void
{
    try {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    } catch (Throwable $rollbackError) {
        error_log(
            '[SAHABAT BANSOS] Rollback gagal: '
            . $rollbackError->getMessage()
        );
    }
}

/**
 * Mengembalikan pesan error (string kosong jika tidak ada error).
 */
function handle_post_request(PDO $pdo): string
{
    $sessionToken = (string) ($_SESSION['csrf'] ?? '');
    $postedToken = (string) ($_POST['csrf'] ?? '');

    if (
        $sessionToken === ''
        || $postedToken === ''
        || !hash_equals($sessionToken, $postedToken)
    ) {
        return 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }

    try {
        dispatch_action($pdo);
    } catch (Throwable $error) {
        // Jangan pernah menampilkan notifikasi berhasil jika aksi gagal.
        unset($_SESSION['flash']);

        // Rollback hanya upaya pemulihan. Jangan biarkan error rollback
        // menggantikan pesan error utama.
        safe_rollback($pdo);

        error_log(
            '[SAHABAT BANSOS] Aksi POST gagal. action='
            . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($_POST['action'] ?? ''))
            . '; error=' . $error->getMessage()
            . '; file=' . $error->getFile()
            . '; line=' . $error->getLine()
        );

        return $error->getMessage();
    }

    return '';
}
