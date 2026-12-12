<?php
declare(strict_types=1);
/** Halaman publik pemeriksaan identitas surat melalui QR. */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/constants.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/repository.php';

$code = trim((string)($_GET['code'] ?? ''));
$stmt = $pdo->prepare("
    SELECT d.nomor_surat, d.tanggal_terbit, d.status_dokumen,
           d.hasil_prioritas, d.nama_prioritas, d.kode_pengajuan,
           d.nama_penerima, u.nama AS nama_penerbit
    FROM public.dokumen_pemberitahuan d
    LEFT JOIN public.users u ON u.id_user = d.id_penerbit
    WHERE d.nomor_surat = ?
    LIMIT 1
");
$stmt->execute([$code]);
$row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
function vh($v): string { return htmlspecialchars((string)($v ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Verifikasi Dokumen Sahabat Bansos</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f8f5;color:#23342c;margin:0;padding:32px}
main{max-width:680px;margin:auto;background:#fff;border:1px solid #dce8e0;border-radius:14px;padding:28px}
h1{color:#145b45;font-size:22px}.status{display:inline-block;padding:7px 12px;border-radius:30px;background:#e8f5ed;color:#176346;font-weight:bold}
table{width:100%;border-collapse:collapse;margin-top:18px}td{padding:10px;border-bottom:1px solid #e5ece7;vertical-align:top}td:first-child{width:36%;color:#68796f}
small{color:#6b7c72}
</style></head><body><main>
<h1>Verifikasi Dokumen Sahabat Bansos</h1>
<?php if ($row && $row['status_dokumen'] === 'terbit'): ?>
<p class="status">Dokumen tercatat dalam sistem</p>
<table>
<tr><td>Nomor surat</td><td><?= vh($row['nomor_surat']) ?></td></tr>
<tr><td>Tanggal terbit</td><td><?= vh($row['tanggal_terbit']) ?></td></tr>
<tr><td>Kode permohonan</td><td><?= vh($row['kode_pengajuan']) ?></td></tr>
<tr><td>Nama pemohon</td><td><?= vh($row['nama_penerima']) ?></td></tr>
<tr><td>Kategori prioritas</td><td><?= vh($row['hasil_prioritas']) ?> — <?= vh($row['nama_prioritas']) ?></td></tr>
<tr><td>Penerbit</td><td><?= vh($row['nama_penerbit']) ?></td></tr>
</table>
<?php else: ?>
<p class="status" style="background:#fdecec;color:#9b2c2c">Dokumen tidak ditemukan atau tidak berstatus terbit</p>
<?php endif; ?>
<p><small>Halaman ini hanya memeriksa keberadaan dan status dokumen dalam basis data Sahabat Bansos. Ini bukan pengganti pengesahan pejabat berwenang.</small></p>
</main></body></html>
