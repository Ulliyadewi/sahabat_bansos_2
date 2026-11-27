<?php
/**
 * page_data.php — menyiapkan data halaman: flash, user, halaman aktif,
 * permohonan yang dibuka, parameter, dan kode prioritas.
 * Variabel hasilnya dipakai langsung oleh file di folder views/.
 */

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$user         = current_user();
$page         = (string)($_GET['page'] ?? ($user ? 'dashboard' : 'welcome'));
$allowedPages = ['welcome', 'login', 'register', 'dashboard', 'application', 'survey', 'review', 'rules', 'documents', 'history', 'village_history', 'detail'];
if (!in_array($page, $allowedPages, true)) $page = $user ? 'dashboard' : 'welcome';
if (!$user && !in_array($page, ['welcome', 'login', 'register'], true)) $page = 'welcome';
if ($user && in_array($page, ['login', 'register'], true)) $page = 'dashboard';
if ($user && $page === 'rules' && $user['role'] !== 'admin_pakar') $page = 'dashboard';
if ($user && $page === 'application' && $user['role'] !== 'masyarakat') $page = 'dashboard';
if ($user && $page === 'village_history' && $user['role'] !== 'admin_pakar') $page = 'dashboard';

$application        = null;
$applicationDocuments = [];
$answersByParameter = [];
if ($user && in_array($page, ['survey', 'review', 'documents', 'detail'], true)) {
    $id = (int)($_GET['id'] ?? 0);
    $application = get_application($pdo, $id);
    if (!$application) {
        $loginError = 'Permohonan tidak ditemukan.'; $page = 'dashboard';
    } elseif ($user['role'] === 'masyarakat' && (int)$application['id_user'] !== (int)$user['id_user'] && (int)($application['id_user_pemohon'] ?? 0) !== (int)$user['id_user']) {
        $loginError = 'Kamu hanya dapat melihat permohonan milikmu.'; $page = 'dashboard';
    } elseif ($page === 'survey' && ($user['role'] !== 'petugas' || (int)$application['id_petugas'] !== (int)$user['id_user'])) {
        $loginError = 'Hanya petugas yang ditugaskan dapat mengisi survei ini.'; $page = 'dashboard';
    } elseif ($page === 'review' && $user['role'] !== 'admin_pakar') {
        $loginError = 'Halaman tinjauan hanya dapat diakses Admin/Pakar.'; $page = 'dashboard';
    } else {
        $answersByParameter = fetch_answers_by_parameter($pdo, $id);
        if ($page === 'documents') {
            $isOwner = $user['role'] === 'masyarakat' && ((int)$application['id_user'] === (int)$user['id_user'] || (int)($application['id_user_pemohon'] ?? 0) === (int)$user['id_user']);
            if ($user['role'] !== 'admin_pakar' && !$isOwner) { $loginError = 'Kamu tidak memiliki akses ke dokumen permohonan ini.'; $page = 'dashboard'; }
            else { $applicationDocuments = fetch_application_documents($pdo, $id); }
        }
    }
}

$historyRows = $user ? fetch_history_rows($pdo, $user) : [];
$villageAccountHistory = ($user && $user['role'] === 'admin_pakar') ? fetch_village_account_history($pdo) : [];
$statusCode = trim((string)($_GET['kode_pengajuan'] ?? ''));
$statusResult = $statusCode !== '' ? find_application_by_code($pdo, $statusCode) : null;
$statusNotFound = $statusCode !== '' && !$statusResult;
$parameters    = $pdo->query('SELECT * FROM parameter ORDER BY id_parameter')->fetchAll();
$priorityCodes = $pdo->query("SELECT kode_fakta,nama_fakta FROM fakta WHERE kode_fakta LIKE 'PRI%' ORDER BY kode_fakta")->fetchAll();

$pendingVillageAccounts = [];
if ($user && $user['role'] === 'admin_pakar') {
    $pendingVillageAccounts = $pdo->query("SELECT id_user,nama,username,nama_desa,kecamatan_desa,kabupaten_desa,provinsi_desa,nomor_identitas_desa FROM users WHERE role='masyarakat' AND jenis_akun='kepala_desa' AND status_verifikasi='menunggu' ORDER BY id_user ASC")->fetchAll();
}
