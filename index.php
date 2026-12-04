<?php
/**
 * index.php — pintu masuk aplikasi (front controller).
 * Hanya merangkai bagian-bagian: config → helper → aksi POST → data halaman → tampilan.
 */
$requestStartedAt = microtime(true);
session_start();

$databaseStartedAt = microtime(true);
require __DIR__ . '/config.php';
$databaseConnectedAt = microtime(true);
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/repository.php';
require_once __DIR__ . '/includes/actions/revision.php'; // fungsi URL privat dokumen untuk tampilan Admin
require __DIR__ . '/includes/constants.php';
require_once __DIR__ . '/includes/inference.php';
require_once __DIR__ . '/includes/survey_facts.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// 1) Proses form (POST)
$loginError = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require __DIR__ . '/includes/actions.php';
    $loginError = handle_post_request($pdo);
}

// 2) Siapkan data halaman
$pageDataStartedAt = microtime(true);
require __DIR__ . '/includes/page_data.php';
$pageDataFinishedAt = microtime(true);

// 3) Tampilkan
// app.php hanya menyatukan lapisan tampilan; pemrosesan request tetap dilakukan di atas.
$renderStartedAt = microtime(true);
require __DIR__ . '/views/app.php';
$renderFinishedAt = microtime(true);

// Catat durasi server di Railway Logs tanpa menyimpan data pribadi pengguna.
error_log(sprintf(
    '[PERFORMANCE] page=%s role=%s db_connect=%.3fs page_data=%.3fs render=%.3fs total=%.3fs',
    preg_replace('/[^a-z_]/i', '', (string)$page),
    preg_replace('/[^a-z_]/i', '', (string)($user['role'] ?? 'guest')),
    $databaseConnectedAt - $databaseStartedAt,
    $pageDataFinishedAt - $pageDataStartedAt,
    $renderFinishedAt - $renderStartedAt,
    $renderFinishedAt - $requestStartedAt
));
