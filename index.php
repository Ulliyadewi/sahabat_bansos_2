<?php
/**
 * index.php — pintu masuk aplikasi (front controller).
 * Urutan pemuatan: config → constants/helpers → repository →
 * fungsi survei/skor → mesin inference → page data → actions → view.
 */

// Buffer output sejak awal agar whitespace dari file PHP yang di-include
// tidak mengirim response sebelum redirect, cookie, dan session selesai.
if (ob_get_level() === 0) {
    ob_start();
}

$requestStartedAt = microtime(true);

// Seluruh waktu aplikasi ditampilkan dan dicatat menggunakan WIB.
date_default_timezone_set('Asia/Jakarta');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// 1. Koneksi database.
$databaseStartedAt = microtime(true);
require __DIR__ . '/config.php';

// NOW()/CURRENT_TIMESTAMP PostgreSQL mengikuti zona waktu sesi koneksi.
// Ini menjaga waktu insert/update baru tetap sesuai WIB (UTC+7).
if (isset($pdo) && $pdo instanceof PDO) {
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
}

$databaseConnectedAt = microtime(true);

// 2. Konfigurasi dan helper umum.
require_once __DIR__ . '/includes/constants.php';
require_once __DIR__ . '/includes/helpers.php';

// 3. Repository dimuat sebelum page_data dan fungsi analisis.
require_once __DIR__ . '/includes/repository.php';
require_once __DIR__ . '/includes/notifications.php';

// 4. Fungsi pemetaan jawaban survei, perhitungan skor, dan prioritas.
//    priority_assistance_status() dan priority_explanation() didefinisikan di sini.
require_once __DIR__ . '/includes/survey_facts.php';

// 5. Mesin Forward Chaining.
//    run_inference() didefinisikan di sini.
require_once __DIR__ . '/includes/inference.php';

// 6. Data halaman.
require_once __DIR__ . '/includes/page_data.php';

// 7. CSRF token.
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// 8. Proses request POST.
$loginError = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require __DIR__ . '/includes/actions.php';
    $loginError = handle_post_request($pdo);
}

// 9. Muat ulang data hanya setelah POST.
// Pada request GET, page_data.php sudah dijalankan sekali di atas.
// Menjalankannya lagi pada setiap GET menggandakan query database.
$pageDataStartedAt = microtime(true);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require __DIR__ . '/includes/page_data.php';
}
$pageDataFinishedAt = microtime(true);

// 10. Tampilkan halaman.
$renderStartedAt = microtime(true);
require __DIR__ . '/views/app.php';
$renderFinishedAt = microtime(true);

// 11. Catat performa server.
error_log(sprintf(
    '[PERFORMANCE] page=%s role=%s db_connect=%.3fs page_data=%.3fs render=%.3fs total=%.3fs',
    preg_replace('/[^a-z_]/i', '', (string)($page ?? '')),
    preg_replace('/[^a-z_]/i', '', (string)($user['role'] ?? 'guest')),
    $databaseConnectedAt - $databaseStartedAt,
    $pageDataFinishedAt - $pageDataStartedAt,
    $renderFinishedAt - $renderStartedAt,
    $renderFinishedAt - $requestStartedAt
));
