
<?php
/**
 * includes/page_data.php
 *
 * Menyiapkan seluruh data yang diperlukan oleh halaman aplikasi.
 * Query hanya dijalankan ketika halaman dan role membutuhkannya.
 */

require_once __DIR__ . '/actions/revision.php';

/**
 * ---------------------------------------------------------
 * 1. DATA AWAL
 * ---------------------------------------------------------
 */

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$user = current_user();

$page = (string) (
    $_GET['page'] ?? ($user ? 'dashboard' : 'welcome')
);

$loginError = $loginError ?? '';

/**
 * ---------------------------------------------------------
 * 2. DEBUG KONEKSI DATABASE
 * ---------------------------------------------------------
 *
 * Akses:
 * localhost:8000/?debug_notifications=1
 */

if (
    isset($_GET['debug_notifications'])
    && $_GET['debug_notifications'] === '1'
) {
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

    } catch (Throwable $e) {
        echo '<h3>Database Error</h3>';
        echo '<pre>';
        echo htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            'UTF-8'
        );
        echo '</pre>';
    }

    exit;
}

/**
 * ---------------------------------------------------------
 * 3. VALIDASI HALAMAN
 * ---------------------------------------------------------
 */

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

/**
 * Pengguna yang belum login hanya boleh membuka halaman publik.
 */
if (
    !$user
    && !in_array($page, ['welcome', 'login', 'register'], true)
) {
    $page = 'welcome';
}

/**
 * Pengguna yang sudah login tidak perlu membuka halaman autentikasi.
 */
if (
    $user
    && in_array($page, ['login', 'register'], true)
) {
    $page = 'dashboard';
}

/**
 * Pembatasan akses berdasarkan role.
 */
if ($user) {

    if (
        $page === 'rules'
        && $user['role'] !== 'admin_pakar'
    ) {
        $page = 'dashboard';
    }

    if (
        $page === 'application'
        && $user['role'] !== 'masyarakat'
    ) {
        $page = 'dashboard';
    }

    if (
        $page === 'village_history'
        && $user['role'] !== 'admin_pakar'
    ) {
        $page = 'dashboard';
    }

    if (
        $page === 'officers'
        && $user['role'] !== 'admin_pakar'
    ) {
        $page = 'dashboard';
    }
}

/**
 * ---------------------------------------------------------
 * 4. VARIABEL DEFAULT
 * ---------------------------------------------------------
 *
 * Memastikan view tetap menerima array atau nilai default
 * meskipun data belum tersedia.
 */

$application = null;

$applicationDocuments = [];
$uploadedApplicationDocuments = [];
$villageRegistrationDocumentsForApplication = [];

$answersByParameter = [];
$parameters = [];

$historyRows = [];
$villageAccountHistory = [];

$pendingVillageAccounts = [];

$officers = [];
$verifiedVillages = [];

$villageRegistrationDocuments = [];

$priorityCodes = [];

$notifications = [];
$unreadNotificationCount = 0;

$statusCode = '';
$statusResult = null;
$statusNotFound = false;

/**
 * ---------------------------------------------------------
 * 5. HELPER PEMBUAT SIGNED URL
 * ---------------------------------------------------------
 *
 * Menghindari error apabila fungsi Storage belum tersedia.
 */

$createDocumentSignedUrl = static function (
    array $document
): ?string {

    if (
        !function_exists('create_private_storage_signed_url')
    ) {
        return null;
    }

    $bucket = trim(
        (string) ($document['storage_bucket'] ?? '')
    );

    $path = trim(
        (string) ($document['storage_path'] ?? '')
    );

    if ($bucket === '' || $path === '') {
        return null;
    }

    try {
        return create_private_storage_signed_url(
            $bucket,
            $path,
            900
        );

    } catch (Throwable $e) {
        error_log(
            '[STORAGE SIGNED URL] ' . $e->getMessage()
        );

        return null;
    }
};

/**
 * ---------------------------------------------------------
 * 6. DETAIL PERMOHONAN
 * ---------------------------------------------------------
 *
 * Digunakan pada:
 * - Survey
 * - Review
 * - Documents
 * - Detail
 */

if (
    $user
    && in_array(
        $page,
        ['survey', 'review', 'documents', 'detail'],
        true
    )
) {

    $id = max(0, (int) ($_GET['id'] ?? 0));

    if (
        $id <= 0
        || !function_exists('get_application')
    ) {

        $loginError = 'Permohonan tidak ditemukan.';
        $page = 'dashboard';

    } else {

        $application = get_application($pdo, $id);

        if (!$application) {

            $loginError = 'Permohonan tidak ditemukan.';
            $page = 'dashboard';

        } else {

            /**
             * Hak akses masyarakat:
             * hanya boleh melihat permohonan miliknya sendiri.
             */
            if ($user['role'] === 'masyarakat') {

                $isOwner = (
                    (int) ($application['id_user'] ?? 0)
                        === (int) $user['id_user']
                    ||
                    (int) ($application['id_user_pemohon'] ?? 0)
                        === (int) $user['id_user']
                );

                if (!$isOwner) {

                    $loginError =
                        'Kamu hanya dapat melihat permohonan milikmu.';

                    $page = 'dashboard';
                }
            }

            /**
             * Hak akses petugas survei.
             */
            if (
                $page === 'survey'
                && (
                    $user['role'] !== 'petugas'
                    || (int) ($application['id_petugas'] ?? 0)
                        !== (int) $user['id_user']
                )
            ) {

                $loginError =
                    'Hanya petugas yang ditugaskan dapat mengisi survei ini.';

                $page = 'dashboard';
            }

            /**
             * Hak akses tinjauan.
             */
            if (
                $page === 'review'
                && $user['role'] !== 'admin_pakar'
            ) {

                $loginError =
                    'Halaman tinjauan hanya dapat diakses Admin/Pakar.';

                $page = 'dashboard';
            }

            /**
             * -------------------------------------------------
             * 6A. DOKUMEN UNGGAHAN PERMOHONAN
             * -------------------------------------------------
             *
             * Fungsi fetch_uploaded_application_documents()
             * harus tersedia di repository.php.
             *
             * Jika belum tersedia, gunakan array kosong agar
             * halaman tidak berhenti dengan Fatal error.
             */

            if (
                in_array($page, ['detail', 'review'], true)
                && function_exists(
                    'fetch_uploaded_application_documents'
                )
            ) {

                try {

                    $uploadedApplicationDocuments =
                        fetch_uploaded_application_documents(
                            $pdo,
                            $id
                        );

                    if (!is_array($uploadedApplicationDocuments)) {
                        $uploadedApplicationDocuments = [];
                    }

                } catch (Throwable $e) {

                    $uploadedApplicationDocuments = [];

                    error_log(
                        '[APPLICATION DOCUMENTS] '
                        . $e->getMessage()
                    );
                }
            }

            /**
             * Signed URL hanya diberikan kepada Admin/Pakar.
             */
            if (
                $page !== 'dashboard'
                && $user['role'] === 'admin_pakar'
            ) {

                foreach (
                    $uploadedApplicationDocuments
                    as &$uploadedDocument
                ) {

                    $uploadedDocument['signed_url'] =
                        $createDocumentSignedUrl(
                            $uploadedDocument
                        );
                }

                unset($uploadedDocument);

                // Jika pengaju adalah Kepala Desa, tampilkan juga semua
                // berkas yang pernah diunggah ketika registrasi akunnya.
                if (function_exists('fetch_village_registration_documents')) {
                    try {
                        $villageRegistrationDocumentsForApplication =
                            fetch_village_registration_documents($pdo, (int)($application['id_user'] ?? 0));
                        foreach ($villageRegistrationDocumentsForApplication as &$registrationDocument) {
                            $registrationDocument['signed_url'] = $createDocumentSignedUrl($registrationDocument);
                        }
                        unset($registrationDocument);
                    } catch (Throwable $e) {
                        $villageRegistrationDocumentsForApplication = [];
                        error_log('[APPLICATION VILLAGE DOCUMENTS] ' . $e->getMessage());
                    }
                }
            }

            /**
             * -------------------------------------------------
             * 6B. DATA SURVEI
             * -------------------------------------------------
             */

            if (
                $page === 'survey'
                && $user['role'] === 'petugas'
            ) {

                if (
                    function_exists('fetch_answers_by_parameter')
                ) {

                    $answersByParameter =
                        fetch_answers_by_parameter(
                            $pdo,
                            $id
                        );
                }

                $parameters = $pdo->query(
                    'SELECT *
                     FROM parameter
                     ORDER BY id_parameter'
                )->fetchAll(PDO::FETCH_ASSOC);
            }

            /**
             * -------------------------------------------------
             * 6C. DOKUMEN HASIL PERMOHONAN
             * -------------------------------------------------
             */

            if ($page === 'documents') {

                $isOwner = (
                    $user['role'] === 'masyarakat'
                    && (
                        (int) ($application['id_user'] ?? 0)
                            === (int) $user['id_user']
                        ||
                        (int) ($application['id_user_pemohon'] ?? 0)
                            === (int) $user['id_user']
                    )
                );

                if (
                    $user['role'] !== 'admin_pakar'
                    && !$isOwner
                ) {

                    $loginError =
                        'Kamu tidak memiliki akses ke dokumen permohonan ini.';

                    $page = 'dashboard';

                } elseif (
                    function_exists('fetch_application_documents')
                ) {

                    $applicationDocuments =
                        fetch_application_documents(
                            $pdo,
                            $id
                        );
                }
            }
        }
    }
}

/**
 * ---------------------------------------------------------
 * 7. RIWAYAT PERMOHONAN
 * ---------------------------------------------------------
 */

if (
    $user
    && $page === 'history'
    && function_exists('fetch_history_rows')
) {

    $historyRows = fetch_history_rows(
        $pdo,
        $user
    );

    if (!is_array($historyRows)) {
        $historyRows = [];
    }
}

/**
 * ---------------------------------------------------------
 * 8. RIWAYAT AKUN KEPALA DESA
 * ---------------------------------------------------------
 */

if (
    $user
    && $user['role'] === 'admin_pakar'
    && $page === 'village_history'
    && function_exists('fetch_village_account_history')
) {

    $villageAccountHistory =
        fetch_village_account_history($pdo);

    if (!is_array($villageAccountHistory)) {
        $villageAccountHistory = [];
    }
}

/**
 * ---------------------------------------------------------
 * 9. MANAJEMEN PETUGAS
 * ---------------------------------------------------------
 */

if (
    $user
    && $user['role'] === 'admin_pakar'
    && $page === 'officers'
) {

    if (function_exists('fetch_officers')) {

        $officers = fetch_officers($pdo);

        if (!is_array($officers)) {
            $officers = [];
        }
    }

    if (function_exists('fetch_verified_villages')) {

        $verifiedVillages =
            fetch_verified_villages($pdo);

        if (!is_array($verifiedVillages)) {
            $verifiedVillages = [];
        }
    }
}

/**
 * ---------------------------------------------------------
 * 10. DASHBOARD ADMIN/PAKAR
 * ---------------------------------------------------------
 */

if (
    $user
    && $user['role'] === 'admin_pakar'
    && in_array($page, ['dashboard', 'village_history'], true)
) {

    /**
     * Daftar petugas.
     */
    if (function_exists('fetch_officers')) {

        $officers = fetch_officers($pdo);

        if (!is_array($officers)) {
            $officers = [];
        }
    }

    /**
     * Daftar desa yang sudah diverifikasi.
     */
    if (function_exists('fetch_verified_villages')) {

        $verifiedVillages =
            fetch_verified_villages($pdo);

        if (!is_array($verifiedVillages)) {
            $verifiedVillages = [];
        }
    }

    /**
     * Dokumen pendaftaran kepala desa.
     */
    if (
        function_exists(
            'fetch_village_registration_documents'
        )
    ) {

        try {

            $villageRegistrationDocuments =
                fetch_village_registration_documents($pdo);

            if (!is_array($villageRegistrationDocuments)) {
                $villageRegistrationDocuments = [];
            }

        } catch (Throwable $e) {

            $villageRegistrationDocuments = [];

            error_log(
                '[VILLAGE REGISTRATION DOCUMENTS] '
                . $e->getMessage()
            );
        }
    }

    /**
     * Signed URL dokumen pendaftaran desa.
     */
    foreach (
        $villageRegistrationDocuments
        as &$registrationDocument
    ) {

        $registrationDocument['signed_url'] =
            $createDocumentSignedUrl(
                $registrationDocument
            );
    }

    unset($registrationDocument);

    /**
     * Akun kepala desa yang menunggu verifikasi.
     */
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
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * ---------------------------------------------------------
 * 11. PENCARIAN STATUS PUBLIK
 * ---------------------------------------------------------
 */

$statusCode = trim(
    (string) ($_GET['kode_pengajuan'] ?? '')
);

if (
    $statusCode !== ''
    && function_exists('find_application_by_code')
) {

    $statusResult = find_application_by_code(
        $pdo,
        $statusCode
    );
}

$statusNotFound = (
    $statusCode !== ''
    && !$statusResult
);

/**
 * ---------------------------------------------------------
 * 12. NOTIFIKASI
 * ---------------------------------------------------------
 *
 * Tidak memanggil fungsi yang belum tersedia.
 * Jika fungsi belum ada, notifikasi sementara ditampilkan kosong.
 */

if ($user) {

    if (function_exists('fetch_user_notifications')) {

        try {

            $notifications = fetch_user_notifications(
                $pdo,
                (int) $user['id_user'],
                8
            );

            if (!is_array($notifications)) {
                $notifications = [];
            }

        } catch (Throwable $e) {

            $notifications = [];

            error_log(
                '[USER NOTIFICATIONS] '
                . $e->getMessage()
            );
        }
    }

    if (function_exists('count_unread_notifications')) {

        try {

            $unreadNotificationCount =
                count_unread_notifications(
                    $pdo,
                    (int) $user['id_user']
                );

        } catch (Throwable $e) {

            $unreadNotificationCount = 0;

            error_log(
                '[UNREAD NOTIFICATIONS] '
                . $e->getMessage()
            );
        }
    }
}

/**
 * ---------------------------------------------------------
 * SELESAI
 * ---------------------------------------------------------
 */
