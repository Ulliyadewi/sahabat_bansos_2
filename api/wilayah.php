<?php
/**
 * Proxy API wilayah untuk menghindari kegagalan CORS dari browser.
 * Sumber data: Wilayah.id. Endpoint ini hanya mengizinkan level dan kode wilayah yang valid.
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=3600, s-maxage=3600');
header('X-Content-Type-Options: nosniff');

$level = strtolower(trim((string)($_GET['level'] ?? '')));
$code = trim((string)($_GET['code'] ?? ''));

function fetchWilayahJson(string $url): ?array {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'SahabatBansos/1.0'
        ]);
        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!is_string($body) || $http < 200 || $http >= 300) return null;
    } else {
        $context = stream_context_create(['http' => [
            'method' => 'GET',
            'timeout' => 15,
            'header' => "Accept: application/json\\r\\nUser-Agent: SahabatBansos/1.0\\r\\n"
        ]]);
        $body = @file_get_contents($url, false, $context);
        if (!is_string($body)) return null;
    }
    $data = json_decode($body, true);
    return is_array($data) ? $data : null;
}

function normalizeWilayahName(string $name): string {
    $name = mb_strtolower(trim($name));
    $name = preg_replace('/^(kabupaten|kab\\.?|kota|administrasi)\\s*/u', '', $name) ?? $name;
    return preg_replace('/[^a-z0-9]/u', '', $name) ?? '';
}

// Kepala Desa memiliki alamat tetap dari profil (tanpa kode wilayah di form).
// Cari kode pos dengan mencocokkan hierarki nama wilayah secara berurutan.
if ($level === 'postal_code_by_name') {
    $provinceName = trim((string)($_GET['province'] ?? ''));
    $regencyName = trim((string)($_GET['regency'] ?? ''));
    $districtName = trim((string)($_GET['district'] ?? ''));
    $villageName = trim((string)($_GET['village'] ?? ''));
    if ($provinceName === '' || $regencyName === '' || $districtName === '' || $villageName === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Alamat wilayah belum lengkap.', 'data' => null]);
        exit;
    }

    $base = 'https://api-wilayah-indo.pages.dev/api';
    $provinces = fetchWilayahJson($base . '/provinsi');
    $provinceRow = null;
    foreach (is_array($provinces) ? $provinces : [] as $row) {
        if (normalizeWilayahName((string)($row['nama'] ?? '')) === normalizeWilayahName($provinceName)) { $provinceRow = $row; break; }
    }

    $regencyRow = null;
    if ($provinceRow) {
        $regencies = fetchWilayahJson($base . '/kabupaten?provinsi=' . rawurlencode((string)$provinceRow['kode']));
        foreach (is_array($regencies) ? $regencies : [] as $row) {
            if (normalizeWilayahName((string)($row['nama'] ?? '')) === normalizeWilayahName($regencyName)) { $regencyRow = $row; break; }
        }
    }

    $districtRow = null;
    if ($regencyRow) {
        $districts = fetchWilayahJson($base . '/kecamatan?kabupaten=' . rawurlencode((string)$regencyRow['kode']));
        foreach (is_array($districts) ? $districts : [] as $row) {
            if (normalizeWilayahName((string)($row['nama'] ?? '')) === normalizeWilayahName($districtName)) { $districtRow = $row; break; }
        }
    }

    $villageRow = null;
    if ($districtRow) {
        $villages = fetchWilayahJson($base . '/desa?kecamatan=' . rawurlencode((string)$districtRow['kode']));
        foreach (is_array($villages) ? $villages : [] as $row) {
            if (normalizeWilayahName((string)($row['nama'] ?? '')) === normalizeWilayahName($villageName)) { $villageRow = $row; break; }
        }
    }

    $postalCode = preg_replace('/\\D+/', '', (string)($villageRow['kodepos'] ?? ''));
    if (strlen($postalCode) !== 5) {
        http_response_code(404);
        echo json_encode(['error' => 'Kode pos untuk alamat profil Kepala Desa belum ditemukan.', 'data' => null]);
        exit;
    }
    echo json_encode(['data' => ['kode_pos' => $postalCode]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Kode pos diperoleh dari kode desa/kelurahan yang dipilih.
// API publik ini memakai kode wilayah Kemendagri yang sama dengan format Wilayah.id.
if ($level === 'postal_code') {
    if (!preg_match('/^[0-9]{2}\\.[0-9]{2}\\.[0-9]{2}\\.[0-9]{4}$/', $code)) {
        http_response_code(400);
        echo json_encode(['error' => 'Kode desa/kelurahan tidak valid.', 'data' => null]);
        exit;
    }

    $url = 'https://api-wilayah-indo.pages.dev/api/detail?kode=' . rawurlencode($code);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_USERAGENT => 'SahabatBansos/1.0'
    ]);
    $body = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $detail = is_string($body) ? json_decode($body, true) : null;
    $postalCode = is_array($detail) ? preg_replace('/\\D+/', '', (string)($detail['kodepos'] ?? '')) : '';

    if ($http < 200 || $http >= 300 || strlen($postalCode) !== 5) {
        http_response_code(404);
        echo json_encode(['error' => 'Kode pos untuk desa/kelurahan ini belum tersedia.', 'data' => null]);
        exit;
    }

    echo json_encode(['data' => ['kode_pos' => $postalCode]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$allowedLevels = ['provinces', 'regencies', 'districts', 'villages'];
if (!in_array($level, $allowedLevels, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Level wilayah tidak valid.', 'data' => []]);
    exit;
}

if ($level === 'provinces') {
    $path = '/provinces.json';
} else {
    if ($code === '' || !preg_match('/^[0-9.]+$/', $code)) {
        http_response_code(400);
        echo json_encode(['error' => 'Kode wilayah tidak valid.', 'data' => []]);
        exit;
    }
    $path = '/' . $level . '/' . rawurlencode($code) . '.json';
}

$url = 'https://wilayah.id/api' . $path;
$body = false;
$upstreamStatus = 0;

if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_USERAGENT => 'SahabatBansos/1.0'
    ]);
    $body = curl_exec($ch);
    $upstreamStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
} else {
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 20,
            'header' => "Accept: application/json\r\nUser-Agent: SahabatBansos/1.0\r\n"
        ]
    ]);
    $body = @file_get_contents($url, false, $context);
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $upstreamStatus = (int)$m[1];
    }
}

$payload = is_string($body) ? json_decode($body, true) : null;
if ($upstreamStatus < 200 || $upstreamStatus >= 300 || !is_array($payload) || !isset($payload['data']) || !is_array($payload['data'])) {
    http_response_code(502);
    echo json_encode([
        'error' => 'Layanan data wilayah sedang tidak tersedia.',
        'upstream_status' => $upstreamStatus,
        'data' => []
    ]);
    exit;
}

echo json_encode(['data' => $payload['data']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
