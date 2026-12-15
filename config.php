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
    exit('Konfigurasi database belum lengkap. Periksa Environment Variables.');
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

    echo 'Database tidak dapat dihubungkan. Periksa konfigurasi koneksi.';
    exit;
}