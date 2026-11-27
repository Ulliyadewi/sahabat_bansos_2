<?php
/**
 * index.php — pintu masuk aplikasi (front controller).
 * Hanya merangkai bagian-bagian: config → helper → aksi POST → data halaman → tampilan.
 */
session_start();
require __DIR__ . '/config.php';
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/repository.php';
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
require __DIR__ . '/includes/page_data.php';

// 3) Tampilkan
// app.php hanya menyatukan lapisan tampilan; pemrosesan request tetap dilakukan di atas.
require __DIR__ . '/views/app.php';
