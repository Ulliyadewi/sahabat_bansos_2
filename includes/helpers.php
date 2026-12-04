<?php
/**
 * helpers.php — fungsi bantu umum (escape, sesi, redirect, label status).
 */

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Normalisasi nama wilayah untuk pencocokan lintas sumber data administrasi. */
function normalize_region_name($value): string {
    $name = mb_strtolower(trim((string)($value ?? '')));
    $name = preg_replace('/^(provinsi|kabupaten|kab\\.?|kota|administrasi|kecamatan|kec\\.?|kelurahan|kel\\.?|desa)\\s*/u', '', $name) ?? $name;
    return preg_replace('/[^a-z0-9]/u', '', $name) ?? '';
}

function application_code(int $id, ?string $date = null): string {
    $timestamp = $date ? strtotime($date) : time();
    $day = $timestamp !== false ? date('Ymd', $timestamp) : date('Ymd');
    return 'SB-' . $day . '-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_role(array $roles): void {
    $u = current_user();
    if (!$u || !in_array($u['role'], $roles, true)) {
        throw new RuntimeException('Kamu tidak memiliki akses untuk tindakan ini.');
    }
}

function redirect_to(string $page = 'dashboard'): never {
    header('Location: index.php?page=' . urlencode($page));
    exit;
}

function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function status_label(string $status): string {
    $labels = [
        'menunggu_persetujuan' => 'Menunggu Persetujuan Admin',
        'ditolak'              => 'Ditolak',
        'menunggu_petugas'    => 'Menunggu Petugas',
        'sedang_disurvei'     => 'Sedang Disurvei',
        'menunggu_analisis'   => 'Menunggu Tinjauan Admin',
        'perlu_perbaikan'     => 'Perlu Perbaikan',
        'hasil_tersedia'      => 'Hasil Disetujui',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
    ];
    return $labels[$status] ?? ucwords(str_replace('_', ' ', $status));
}

function status_class(string $status): string {
    return match ($status) {
        'menunggu_persetujuan' => 'warning',
        'ditolak'              => 'danger',
        'hasil_tersedia'    => 'success',
        'menunggu_analisis' => 'info',
        'sedang_disurvei'   => 'warning',
        'perlu_perbaikan'   => 'danger',
        default             => 'muted',
    };
}

function page_title(string $page): string {
    return match ($page) {
        'survey' => 'Form Survei Lapangan',
        'review' => 'Tinjauan Permohonan',
        'rules'  => 'Basis Aturan Pakar',
        'documents' => 'Arsip Dokumen Hasil',
        'history' => 'Riwayat Pengajuan',
        'village_history' => 'Riwayat Pendaftaran Kepala Desa',
        'officers' => 'Manajemen Petugas',
        'detail' => 'Detail Pengajuan',
        default  => 'Dashboard',
    };
}
