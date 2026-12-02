<?php
/**
 * Koneksi PostgreSQL Supabase menggunakan PDO.
 *
 * Lokal: boleh menggunakan config.local.php (file ini jangan di-commit).
 * Railway: isi SUPABASE_DB_HOST, SUPABASE_DB_PORT, SUPABASE_DB_NAME,
 * SUPABASE_DB_USER, dan SUPABASE_DB_PASSWORD pada Service Variables.
 */

$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

// Environment Variables Railway diprioritaskan atas konfigurasi lokal.
$dbHost = getenv('SUPABASE_DB_HOST') ?: ($dbHost ?? '');
$dbPort = (int)(getenv('SUPABASE_DB_PORT') ?: ($dbPort ?? 5432));
$dbName = getenv('SUPABASE_DB_NAME') ?: ($dbName ?? 'postgres');
$dbUser = getenv('SUPABASE_DB_USER') ?: ($dbUser ?? '');
$dbPass = getenv('SUPABASE_DB_PASSWORD') ?: ($dbPass ?? '');

if ($dbHost === '' || $dbUser === '' || $dbPass === '') {
    http_response_code(500);
    error_log('Supabase database environment variables are incomplete.');
    exit('Konfigurasi database belum lengkap. Periksa Environment Variables Railway.');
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
        PDO::ATTR_PERSISTENT => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Supabase connection error: ' . $e->getMessage());
    echo 'Database tidak dapat dihubungkan. Periksa konfigurasi koneksi.';
    exit;
}
