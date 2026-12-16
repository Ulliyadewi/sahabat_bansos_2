
<?php
/**
 * includes/notifications.php
 *
 * Pengelolaan notifikasi pengguna.
 * Mendukung beberapa variasi nama kolom PostgreSQL.
 * Jika tabel notifications belum tersedia, fungsi mengembalikan
 * array kosong agar halaman tidak mengalami fatal error.
 */

/**
 * Mengambil struktur kolom tabel notifications.
 */
function get_notification_schema(PDO $pdo): ?array
{
    static $schema = null;
    static $checked = false;

    if ($checked) {
        return $schema;
    }

    $checked = true;

    try {
        $tableCheck = $pdo->query("
            SELECT to_regclass('public.notifications')
        ");

        if (!$tableCheck || !$tableCheck->fetchColumn()) {
            $schema = null;
            return null;
        }

        $columnQuery = $pdo->prepare("
            SELECT column_name
            FROM information_schema.columns
            WHERE table_schema = 'public'
              AND table_name = 'notifications'
        ");

        $columnQuery->execute();

        $columns = $columnQuery->fetchAll(PDO::FETCH_COLUMN);

        if (!$columns) {
            $schema = null;
            return null;
        }

        $schema = [
            'columns' => $columns,
            'user' => null,
            'id' => null,
            'title' => null,
            'message' => null,
            'created' => null,
            'read' => null,
        ];

        $candidates = [
            'user' => [
                'id_user',
                'user_id',
                'id_penerima',
                'recipient_id',
            ],
            'id' => [
                'id_notification',
                'id_notifications',
                'id_notifikasi',
                'id',
            ],
            'title' => [
                'title',
                'judul',
                'subject',
            ],
            'message' => [
                'message',
                'pesan',
                'isi',
                'body',
                'deskripsi',
            ],
            'created' => [
                'created_at',
                'tanggal_dibuat',
                'created_on',
                'waktu_dibuat',
            ],
            'read' => [
                'is_read',
                'dibaca',
                'sudah_dibaca',
                'read_at',
                'tanggal_dibaca',
                'waktu_dibaca',
            ],
        ];

        foreach ($candidates as $type => $names) {
            foreach ($names as $name) {
                if (in_array($name, $columns, true)) {
                    $schema[$type] = $name;
                    break;
                }
            }
        }

        // Kolom pemilik/penerima merupakan syarat utama.
        if (!$schema['user']) {
            error_log(
                '[NOTIFICATIONS] Kolom penerima tidak ditemukan pada public.notifications.'
            );

            $schema = null;
            return null;
        }

        return $schema;

    } catch (Throwable $e) {
        error_log(
            '[NOTIFICATIONS] Gagal membaca struktur tabel: ' . $e->getMessage()
        );

        $schema = null;
        return null;
    }
}

/**
 * Mengamankan nama kolom untuk digunakan dalam query SQL.
 * Nama kolom berasal dari information_schema, bukan input pengguna.
 */
function notification_quote_identifier(string $identifier): string
{
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
        throw new InvalidArgumentException('Nama kolom notifikasi tidak valid.');
    }

    return '"' . $identifier . '"';
}

/**
 * Menentukan apakah sebuah notifikasi sudah dibaca.
 */
function notification_is_read(array $notification, ?string $readColumn): bool
{
    if (!$readColumn || !array_key_exists($readColumn, $notification)) {
        return false;
    }

    $value = $notification[$readColumn];

    // Kolom timestamp: NULL berarti belum dibaca.
    if (
        in_array($readColumn, ['read_at', 'tanggal_dibaca', 'waktu_dibaca'], true)
    ) {
        return $value !== null && $value !== '';
    }

    if (is_bool($value)) {
        return $value;
    }

    $normalized = strtolower(trim((string)$value));

    return in_array(
        $normalized,
        ['1', 'true', 't', 'yes', 'ya', 'read', 'dibaca', 'sudah_dibaca'],
        true
    );
}

/**
 * Mengambil notifikasi milik satu pengguna.
 *
 * @param PDO $pdo
 * @param int $userId
 * @param int $limit Jumlah maksimal notifikasi.
 * @return array
 */
function fetch_user_notifications(
    PDO $pdo,
    int $userId,
    int $limit = 8
): array {
    if ($userId <= 0) {
        return [];
    }

    $schema = get_notification_schema($pdo);

    if (!$schema) {
        return [];
    }

    $limit = max(1, min($limit, 100));

    try {
        $userColumn = notification_quote_identifier($schema['user']);

        $orderColumn = $schema['created']
            ? notification_quote_identifier($schema['created'])
            : (
                $schema['id']
                    ? notification_quote_identifier($schema['id'])
                    : $userColumn
            );

        $sql = "
            SELECT *
            FROM public.notifications
            WHERE {$userColumn} = :user_id
            ORDER BY {$orderColumn} DESC
            LIMIT :limit
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);

        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['notification_id'] = $schema['id']
                ? ($row[$schema['id']] ?? null)
                : null;

            $row['notification_title'] = $schema['title']
                ? ($row[$schema['title']] ?? 'Notifikasi')
                : 'Notifikasi';

            $row['notification_message'] = $schema['message']
                ? ($row[$schema['message']] ?? '')
                : '';

            $row['notification_created_at'] = $schema['created']
                ? ($row[$schema['created']] ?? null)
                : null;

            $row['notification_is_read'] = notification_is_read(
                $row,
                $schema['read']
            );
        }

        unset($row);

        return $rows;

    } catch (Throwable $e) {
        error_log(
            '[NOTIFICATIONS] Gagal mengambil notifikasi: ' . $e->getMessage()
        );

        return [];
    }
}

/**
 * Menghitung jumlah notifikasi yang belum dibaca.
 *
 * @param PDO $pdo
 * @param int $userId
 * @return int
 */
function count_unread_notifications(PDO $pdo, int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }

    $schema = get_notification_schema($pdo);

    if (!$schema || !$schema['read']) {
        return 0;
    }

    try {
        $userColumn = notification_quote_identifier($schema['user']);
        $readColumn = notification_quote_identifier($schema['read']);

        $sql = "
            SELECT {$readColumn}
            FROM public.notifications
            WHERE {$userColumn} = :user_id
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        $count = 0;

        while (($value = $stmt->fetchColumn()) !== false) {
            $isRead = notification_is_read(
                [$schema['read'] => $value],
                $schema['read']
            );

            if (!$isRead) {
                $count++;
            }
        }

        return $count;

    } catch (Throwable $e) {
        error_log(
            '[NOTIFICATIONS] Gagal menghitung notifikasi: ' . $e->getMessage()
        );

        return 0;
    }
}

/**
 * Mengirim notifikasi kepada pihak yang terkait dengan permohonan.
 *
 * Jika tabel notifications belum tersedia atau skemanya tidak dikenali,
 * fungsi ini tidak menggagalkan proses utama persetujuan permohonan.
 */
if (!function_exists('notify_application_parties')) {
    function notify_application_parties(
        PDO $pdo,
        array $application,
        string $title,
        string $message,
        ?string $url = null,
        string $type = 'info'
    ): int {
        $schema = get_notification_schema($pdo);
        if (!$schema) {
            return 0;
        }

        $recipients = array_values(array_unique(array_filter([
            (int) ($application['id_user'] ?? 0),
            (int) ($application['id_user_pemohon'] ?? 0),
            (int) ($application['id_petugas'] ?? 0),
        ], static fn (int $id): bool => $id > 0)));

        if (!$recipients) {
            return 0;
        }

        $columns = $schema['columns'];
        $values = [];
        $params = [];

        $addColumn = static function (string $column, string $placeholder, $value) use (&$columns, &$values, &$params): void {
            if (in_array($column, $columns, true)) {
                $values[] = notification_quote_identifier($column);
                $params[$placeholder] = $value;
            }
        };

        $userColumn = $schema['user'];
        $titleColumn = $schema['title'];
        $messageColumn = $schema['message'];

        if (!$userColumn || !$titleColumn || !$messageColumn) {
            error_log('[NOTIFICATIONS] Kolom penerima, judul, atau pesan tidak lengkap; notifikasi dilewati.');
            return 0;
        }

        $addColumn($userColumn, ':recipient', null);
        $addColumn($titleColumn, ':title', $title);
        $addColumn($messageColumn, ':message', $message);

        if ($schema['created']) {
            $addColumn($schema['created'], ':created_at', date('Y-m-d H:i:s'));
        }

        // Isi kolom opsional hanya jika memang tersedia pada tabel.
        foreach (['url', 'link', 'action_url', 'tautan'] as $candidate) {
            if (in_array($candidate, $columns, true) && $url !== null) {
                $addColumn($candidate, ':url', $url);
                break;
            }
        }

        foreach (['type', 'tipe', 'jenis', 'kategori'] as $candidate) {
            if (in_array($candidate, $columns, true)) {
                $addColumn($candidate, ':type', $type);
                break;
            }
        }

        if ($schema['read']) {
            $readColumn = $schema['read'];
            if (in_array($readColumn, ['read_at', 'tanggal_dibaca', 'waktu_dibaca'], true)) {
                $addColumn($readColumn, ':read_value', null);
            } else {
                $addColumn($readColumn, ':read_value', false);
            }
        }

        $quotedColumns = implode(', ', $values);
        $placeholders = implode(', ', array_keys($params));
        $sql = 'INSERT INTO public.notifications (' . $quotedColumns . ') VALUES (' . $placeholders . ')';

        $inserted = 0;
        try {
            $stmt = $pdo->prepare($sql);
            foreach ($recipients as $recipientId) {
                $rowParams = $params;
                $rowParams[':recipient'] = $recipientId;
                $stmt->execute($rowParams);
                $inserted++;
            }
        } catch (Throwable $e) {
            // Notifikasi bersifat pendukung; jangan membatalkan verifikasi hasil.
            error_log('[NOTIFICATIONS] Gagal menyimpan notifikasi: ' . $e->getMessage());
        }

        return $inserted;
    }
}

