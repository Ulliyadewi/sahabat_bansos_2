
<?php
require_once __DIR__ . '/actions/revision.php';
/**
 * page_data.php — memuat data sesuai halaman aktif agar perpindahan menu
 * tidak menjalankan query yang tidak diperlukan.
 */

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$user = current_user();
$page = (string)($_GET['page'] ?? ($user ? 'dashboard' : 'welcome'));

/**
 * PEMERIKSAAN DATABASE
 * Buka localhost:8000/?debug_notifications=1
 * untuk mengetahui apakah koneksi PDO menemukan tabel notifications.
 */
if (isset($_GET['debug_notifications']) && $_GET['debug_notifications'] === '1') {
    try {
        $check = $pdo->query("
            SELECT
                current_database() AS database_name,
                current_schema() AS current_schema,
                current_setting('search_path') AS search_path,
                to_regclass('public.notifications') AS notification_table,
                to_regclass('notifications') AS unqualified_table
        ");

        echo '<h3>Pemeriksaan Koneksi Database</h3>';
        echo '<pre>';
        print_r($check->fetch(PDO::FETCH_ASSOC));
        echo '</pre>';

    } catch (PDOException $e) {
        echo '<h3>Database Error</h3>';
        echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    }

    exit;
}

$allowedPages = [
    'welcome',
    'login',
    'register',
    'dashboard',
    'application',
    'survey',
    'review',
    'rules',
    'documents',
    'history',
    'village_history',
    'officers',
    'detail'
];

if (!in_array($page, $allowedPages, true)) {
    $page = $user ? 'dashboard' : 'welcome';
}

if (!$user && !in_array($page, ['welcome', 'login', 'register'], true)) {
    $page = 'welcome';
}

if ($user && in_array($page, ['login', 'register'], true)) {
    $page = 'dashboard';
}

if ($user && $page === 'rules' && $user['role'] !== 'admin_pakar') {
    $page = 'dashboard';
}

if ($user && $page === 'application' && $user['role'] !== 'masyarakat') {
    $page = 'dashboard';
}

if ($user && $page === 'village_history' && $user['role'] !== 'admin_pakar') {
    $page = 'dashboard';
}

if ($user && $page === 'officers' && $user['role'] !== 'admin_pakar') {
    $page = 'dashboard';
}

// Variabel default agar seluruh view tetap mendapat nilai yang konsisten.
$application = null;
$applicationDocuments = [];
$answersByParameter = [];
$historyRows = [];
$villageAccountHistory = [];
$pendingVillageAccounts = [];
$officers = [];
$verifiedVillages = [];
$uploadedApplicationDocuments = [];
$villageRegistrationDocuments = [];
$parameters = [];
$priorityCodes = [];
$notifications = [];
$unreadNotificationCount = 0;

// Ambil detail permohonan hanya pada halaman yang memerlukannya.
if ($user && in_array($page, ['survey', 'review', 'documents', 'detail'], true)) {
    $id = (int)($_GET['id'] ?? 0);
    $application = get_application($pdo, $id);

    if (!$application) {
        $loginError = 'Permohonan tidak ditemukan.';
        $page = 'dashboard';

    } elseif (
        $user['role'] === 'masyarakat'
        && (int)$application['id_user'] !== (int)$user['id_user']
        && (int)($application['id_user_pemohon'] ?? 0) !== (int)$user['id_user']
    ) {
        $loginError = 'Kamu hanya dapat melihat permohonan milikmu.';
        $page = 'dashboard';

    } elseif (
        $page === 'survey'
        && (
            $user['role'] !== 'petugas'
            || (int)$application['id_petugas'] !== (int)$user['id_user']
        )
    ) {
        $loginError = 'Hanya petugas yang ditugaskan dapat mengisi survei ini.';
        $page = 'dashboard';

    } elseif ($page === 'review' && $user['role'] !== 'admin_pakar') {
        $loginError = 'Halaman tinjauan hanya dapat diakses Admin/Pakar.';
        $page = 'dashboard';

    } else {
        // Ambil dokumen yang diunggah pada halaman detail dan review.
        if (in_array($page, ['detail', 'review'], true)) {
            $uploadedApplicationDocuments = fetch_uploaded_application_documents(
                $pdo,
                $id
            );

            // Bukti berkas pengajuan hanya dibuka Admin/Pakar melalui URL sementara.
            if ($user['role'] === 'admin_pakar') {
                foreach ($uploadedApplicationDocuments as &$uploadedDocument) {
                    $uploadedDocument['signed_url'] = create_private_storage_signed_url(
                        (string)$uploadedDocument['storage_bucket'],
                        (string)$uploadedDocument['storage_path'],
                        900
                    );
                }
                unset($uploadedDocument);
            }
        }

        if ($page === 'survey') {
            $answersByParameter = fetch_answers_by_parameter($pdo, $id);

            $parameters = $pdo->query(
                'SELECT * FROM parameter ORDER BY id_parameter'
            )->fetchAll();
        }

        if ($page === 'documents') {
            $isOwner = (
                $user['role'] === 'masyarakat'
                && (
                    (int)$application['id_user'] === (int)$user['id_user']
                    || (int)($application['id_user_pemohon'] ?? 0) === (int)$user['id_user']
                )
            );

            if ($user['role'] !== 'admin_pakar' && !$isOwner) {
                $loginError = 'Kamu tidak memiliki akses ke dokumen permohonan ini.';
                $page = 'dashboard';
            } else {
                $applicationDocuments = fetch_application_documents($pdo, $id);
            }
        }
    }
}

// Data riwayat hanya diambil ketika menu riwayat dibuka.
if ($user && $page === 'history') {
    $historyRows = fetch_history_rows($pdo, $user);
}

// Riwayat akun desa hanya diperlukan pada menu khusus Admin/Pakar.
if ($user && $user['role'] === 'admin_pakar' && $page === 'village_history') {
    $villageAccountHistory = fetch_village_account_history($pdo);
}

// Data CRUD petugas hanya dimuat pada halaman khusus Manajemen Petugas.
if ($user && $user['role'] === 'admin_pakar' && $page === 'officers') {
    $officers = fetch_officers($pdo);
    $verifiedVillages = fetch_verified_villages($pdo);
}

// Daftar akun menunggu verifikasi hanya diperlukan pada dashboard Admin/Pakar.
if ($user && $user['role'] === 'admin_pakar' && $page === 'dashboard') {
    $officers = fetch_officers($pdo);
    $verifiedVillages = fetch_verified_villages($pdo);
    $villageRegistrationDocuments = fetch_village_registration_documents($pdo);
    foreach ($villageRegistrationDocuments as &$registrationDocument) {
        $registrationDocument['signed_url'] = create_private_storage_signed_url(
            (string)$registrationDocument['storage_bucket'],
            (string)$registrationDocument['storage_path'],
            900
        );
    }
    unset($registrationDocument);

    $pendingVillageAccounts = $pdo->query("
        SELECT
            id_user,
            nama,
            username,
            nama_desa,
            kecamatan_desa,
            kabupaten_desa,
            provinsi_desa,
            nomor_identitas_desa
        FROM users
        WHERE role = 'masyarakat'
          AND jenis_akun = 'kepala_desa'
          AND status_verifikasi = 'menunggu'
        ORDER BY id_user ASC
    ")->fetchAll();
}

// Pencarian status publik hanya menjalankan query jika kode diberikan.
$statusCode = trim((string)($_GET['kode_pengajuan'] ?? ''));

$statusResult = $statusCode !== ''
    ? find_application_by_code($pdo, $statusCode)
    : null;

$statusNotFound = $statusCode !== '' && !$statusResult;

// Notifikasi terbaru dan jumlah yang belum dibaca untuk akun aktif.
// Pemanggilan cukup satu kali agar tidak terjadi query duplikat.
if ($user) {
    $notifications = fetch_user_notifications(
        $pdo,
        (int)$user['id_user'],
        8
    );

    $unreadNotificationCount = count_unread_notifications(
        $pdo,
        (int)$user['id_user']
    );
}
