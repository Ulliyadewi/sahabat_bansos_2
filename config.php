<?php
/**
 * Koneksi PostgreSQL Supabase menggunakan PDO.
 *
 * Buat file config.local.php dari config.local.example.php, lalu isi kredensial
 * database Supabase. Jangan commit config.local.php ke GitHub.
 */
$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

$dbHost = 'aws-1-ap-south-1.pooler.supabase.com';
$dbPort = 5432;
$dbName = 'postgres';
$dbUser = 'postgres.clryoykqngxzdufbfofu';
$dbPass = 'PakarBansos26_';

if ($dbHost === '' || $dbUser === '' || $dbPass === '') {
    http_response_code(500);
    exit(
        'Konfigurasi Supabase belum lengkap. Salin config.local.example.php menjadi ' .
        'config.local.php, lalu isi host, port, database, username, dan password Supabase.'
    );
}

try {
    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s;sslmode=require',
        $dbHost,
        $dbPort,
        $dbName
    );

    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Supabase connection error: ' . $e->getMessage());
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Koneksi Supabase</title>';
    echo '<body style="font-family:Arial,sans-serif;padding:36px">';
    echo '<h1>Database Supabase belum terhubung</h1>';
    echo '<p>Periksa konfigurasi pada <code>config.local.php</code>, kredensial database, jaringan, dan ekstensi PHP <code>pdo_pgsql</code>.</p>';
    echo '</body></html>';
    exit;
}
