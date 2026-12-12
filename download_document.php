<?php
declare(strict_types=1);

/**
 * download_document.php
 * PDF surat hasil verifikasi Sahabat Bansos.
 *
 * Dependencies:
 *   composer require dompdf/dompdf:^3.1 endroid/qr-code:^5.0
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/constants.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/repository.php';

$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit('Library PDF/QR belum terpasang. Jalankan composer install di folder project.');
}
require_once $autoload;

use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function pdf_h($value): string {
    return htmlspecialchars((string)($value ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pdf_date($value, string $format = 'd-m-Y'): string {
    if (!$value) return '—';
    $time = strtotime((string)$value);
    return $time ? date($format, $time) : '—';
}

function pdf_absolute_url(string $path): string {
    if (defined('APP_BASE_URL') && APP_BASE_URL) {
        return rtrim((string)APP_BASE_URL, '/') . '/' . ltrim($path, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $scriptDir = $scriptDir === '/' ? '' : rtrim($scriptDir, '/');
    return $scheme . '://' . $host . $scriptDir . '/' . ltrim($path, '/');
}

$user = function_exists('current_user') ? current_user() : ($_SESSION['user'] ?? null);
if (!$user || empty($user['id_user'])) {
    http_response_code(401);
    exit('Silakan login terlebih dahulu.');
}

$documentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$documentId || $documentId < 1) {
    http_response_code(400);
    exit('ID dokumen tidak valid.');
}

$document = get_document($pdo, (int)$documentId);
if (!$document) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

/* Hak akses: Admin/Pakar boleh melihat semua; masyarakat hanya dokumen permohonannya. */
$role = (string)($user['role'] ?? '');
$userId = (int)$user['id_user'];
$isOwner = $userId === (int)($document['id_pengaju'] ?? 0)
    || $userId === (int)($document['id_user_pemohon'] ?? 0);
if ($role !== 'admin_pakar' && !$isOwner) {
    http_response_code(403);
    exit('Anda tidak memiliki akses ke dokumen ini.');
}

/* Ambil data pemohon dan petugas dari data permohonan yang tersimpan. */
$app = get_application($pdo, (int)$document['id_permohonan']);
$analysis = latest_analysis($pdo, (int)$document['id_permohonan']);
$answers = fetch_review_answers($pdo, (int)$document['id_permohonan']);
$recommendations = $analysis
    ? fetch_analysis_recommendations($pdo, (int)$analysis['id_hasil'])
    : [];

if (($document['status_dokumen'] ?? '') !== 'terbit') {
    http_response_code(409);
    exit('Dokumen belum berstatus terbit.');
}

$number = (string)($document['nomor_surat'] ?? '');

/*
 * URL publik Railway untuk verifikasi QR.
 * Jangan memakai HTTP_HOST dari request lokal, agar QR yang dibuat saat
 * pengujian localhost tetap mengarah ke aplikasi yang sudah dideploy.
 */
$publicBaseUrl = 'https://sahabatbansos2-production.up.railway.app';
$verifyUrl = rtrim($publicBaseUrl, '/') . '/verify_document.php?code=' . rawurlencode($number);

$qrDataUri = '';
try {
    $qr = new QrCode(
        data: $verifyUrl,
        encoding: new Encoding('UTF-8'),
        errorCorrectionLevel: ErrorCorrectionLevel::High,
        size: 280,
        margin: 10
    );
    // SVG writer tidak membutuhkan ekstensi PHP GD seperti PngWriter.
    $qrResult = (new SvgWriter())->write($qr);
    $qrDataUri = $qrResult->getDataUri();
} catch (Throwable $e) {
    error_log('[SAHABAT BANSOS] QR gagal dibuat: ' . get_class($e) . ': ' . $e->getMessage());
}

$recipient = (string)($document['nama_penerima'] ?? $app['nama_pemohon'] ?? 'Pemohon');
$address = (string)($document['alamat_penerima'] ?? $app['alamat'] ?? '—');
$applicationCode = (string)($document['kode_pengajuan'] ?? $app['kode_pengajuan'] ?? '—');
$priorityCode = (string)($document['hasil_prioritas'] ?? '-');
$priorityName = (string)($document['nama_prioritas'] ?? $priorityCode);
$score = $analysis['skor_total'] ?? null;
$issuerName = (string)($document['nama_penerbit'] ?? $user['nama'] ?? 'Admin/Pakar');
$officerName = (string)($app['nama_petugas'] ?? '—');
$issueDate = $document['tanggal_terbit'] ?? date('Y-m-d H:i:s');

/* Ambil aturan yang benar-benar tercatat sebagai fakta inferensi untuk hasil ini. */
$ruleRows = [];
try {
    $ruleStmt = $pdo->prepare("
        SELECT DISTINCT r.kode_rule, r.nama_rule, f.kode_fakta, f.nama_fakta
        FROM public.fakta_pemohon fp
        INNER JOIN public.rule r ON r.id_rule = fp.id_rule
        INNER JOIN public.fakta f ON f.id_fakta = fp.id_fakta
        WHERE fp.id_permohonan = ?
          AND fp.sumber = 'inferensi'
          AND LOWER(COALESCE(fp.nilai, '')) = 'true'
        ORDER BY r.kode_rule
    ");
    $ruleStmt->execute([(int)$document['id_permohonan']]);
    $ruleRows = $ruleStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('[SAHABAT BANSOS] Gagal mengambil rule snapshot: ' . $e->getMessage());
}

/* Buat uraian aturan dari fakta hasil inferensi, tanpa mengarang data survei. */
$ruleDescriptions = [
    'R001' => 'Hasil survei menunjukkan kondisi tempat tinggal yang tidak layak huni. Kondisi ini menjadi indikator kerentanan tempat tinggal dan perlu ditinjau lebih lanjut.',
    'R002' => 'Hasil survei menunjukkan keterbatasan pada kebutuhan dasar seperti sumber air minum, bahan bakar memasak, atau akses listrik.',
    'R003' => 'Hasil survei menunjukkan indikator tekanan ekonomi rumah tangga berdasarkan kondisi aset dan pekerjaan.',
    'R004' => 'Hasil survei menunjukkan indikator kerentanan sosial rumah tangga berdasarkan jumlah anggota keluarga dan/atau pendidikan keluarga.',
    'R005' => 'Hasil survei mencatat kebutuhan kesehatan dalam keluarga yang perlu ditinjau lebih lanjut.',
    'R006' => 'Hasil survei mencatat adanya disabilitas atau kebutuhan terkait disabilitas. Temuan ini merupakan indikasi untuk meninjau dukungan yang sesuai.'
];

$ruleGroups = [];
foreach ($ruleRows as $row) {
    $code = (string)$row['kode_rule'];
    if (!isset($ruleGroups[$code])) {
        $ruleGroups[$code] = [
            'name' => (string)$row['nama_rule'],
            'facts' => []
        ];
    }
    $ruleGroups[$code]['facts'][] = (string)$row['nama_fakta'];
}

/* Escape semua data dinamis sebelum dimasukkan ke HTML. */
$ruleHtml = '';
if ($ruleGroups) {
    foreach ($ruleGroups as $code => $group) {
        $facts = array_values(array_unique($group['facts']));
        $factText = $facts ? '<div class="factline"><b>Fakta hasil:</b> ' . pdf_h(implode(', ', $facts)) . '</div>' : '';
        $desc = $ruleDescriptions[$code] ?? 'Aturan ini terpenuhi berdasarkan fakta hasil survei dan proses inferensi sistem.';
        $ruleHtml .= '<div class="rule-card"><div class="rule-head"><b>' . pdf_h($code) . '</b><strong>' . pdf_h($group['name']) . '</strong></div><p>' . pdf_h($desc) . '</p>' . $factText . '</div>';
    }
} else {
    $ruleHtml = '<p class="muted">Tidak ada fakta inferensi yang tercatat pada dokumen ini.</p>';
}

$answerRows = '';
foreach ($answers as $answer) {
    $answerRows .= '<tr><td>' . pdf_h($answer['kode_parameter'] ?? '') . '</td><td>' .
        pdf_h($answer['nama_parameter'] ?? '') . '</td><td>' .
        pdf_h($answer['nilai_jawaban'] ?? '—') . '</td><td>' .
        pdf_h($answer['catatan'] ?? '—') . '</td></tr>';
}
if ($answerRows === '') {
    $answerRows = '<tr><td colspan="4">Data survei tidak tersedia.</td></tr>';
}

$recommendationHtml = '';
foreach ($recommendations as $rec) {
    $reason = trim((string)($rec['alasan'] ?? ''));
    $recommendationHtml .= '<div class="recommendation"><div class="rec-title"><span>' .
        pdf_h($rec['kode_rekomendasi'] ?? '') . '</span><b>' .
        pdf_h($rec['nama_rekomendasi'] ?? '') . '</b></div><p>' .
        pdf_h($rec['deskripsi'] ?? '') . '</p><div class="rec-reason"><b>Alasan dan fakta pemicu</b><br>' .
        nl2br(pdf_h($reason !== '' ? $reason : 'Belum ada alasan yang tersimpan pada hasil analisis.')) .
        '</div></div>';
}
if ($recommendationHtml === '') {
    $recommendationHtml = '<p class="muted">Belum terdapat rekomendasi yang tersimpan untuk hasil analisis ini.</p>';
}

$html = '<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
@page { margin: 25mm 20mm 22mm; }
body { font-family: DejaVu Sans, sans-serif; color:#24332c; font-size:9.5pt; line-height:1.45; }
.header { text-align:center; border-bottom:2px solid #145b45; padding-bottom:10px; margin-bottom:15px; }
.gov { font-size:10pt; font-weight:bold; color:#145b45; }
.govsmall { font-size:8pt; color:#65766d; }
.title { text-align:center; font-size:14pt; font-weight:bold; color:#145b45; margin:12px 0 2px; }
.subtitle { text-align:center; font-size:10pt; font-weight:bold; margin:0 0 12px; }
.meta { margin:12px 0; }
.section { color:#145b45; font-size:11pt; font-weight:bold; margin:16px 0 7px; border-bottom:1px solid #d5e3da; padding-bottom:4px; }
table { width:100%; border-collapse:collapse; margin:6px 0 12px; }
th { background:#eaf4ef; color:#145b45; text-align:left; font-weight:bold; }
th,td { border:0.6px solid #d5e3da; padding:6px 7px; vertical-align:top; }
.label { width:31%; }
.rule-card,.recommendation { border:0.7px solid #d5e3da; border-radius:5px; padding:9px 11px; margin:7px 0; page-break-inside:avoid; }
.rule-head { color:#145b45; margin-bottom:4px; }
.rule-head b { display:inline-block; background:#eaf4ef; padding:3px 6px; margin-right:7px; }
.rule-card p,.recommendation p { margin:4px 0; }
.factline,.rec-reason { font-size:8.5pt; color:#53675d; margin-top:5px; }
.muted { color:#697a71; }
.note { background:#f3f8f5; border-left:3px solid #145b45; padding:8px 10px; margin-top:10px; }
.rec-title { color:#145b45; margin-bottom:4px; }
.rec-title span { background:#eaf4ef; padding:3px 6px; margin-right:7px; font-size:8pt; }
.signature-wrap { width:100%; margin-top:22px; }
.signature-left { width:42%; text-align:center; vertical-align:top; }
.signature-right { width:58%; text-align:center; vertical-align:top; }
.qr { width:105px; height:105px; }
.sign-space { height:75px; }
.signature-line { border-top:1px solid #24332c; width:190px; margin:0 auto 4px; }
.small { font-size:7.5pt; color:#65766d; }
.page-break { page-break-before:always; }
</style></head><body>';

$html .= '<div class="header"><div class="gov">PEMERINTAH KOTA SEMARANG</div><div class="gov">KECAMATAN ' .
    pdf_h(strtoupper($app['kecamatan'] ?? 'NGALIYAN')) . ' | PEMERINTAH DESA ' .
    pdf_h(strtoupper($app['desa'] ?? '')) . '</div><div class="govsmall">Alamat: [Alamat Kantor Desa] &nbsp; | &nbsp; Email: [Email Desa] &nbsp; | &nbsp; Telepon: [Nomor Telepon]</div></div>';
$html .= '<div class="title">SURAT PEMBERITAHUAN HASIL VERIFIKASI</div><div class="subtitle">PERMOHONAN BANTUAN SOSIAL</div>';
$html .= '<div class="meta"><b>Nomor:</b> ' . pdf_h($number) . '<br><b>Lampiran:</b> -<br><b>Perihal:</b> Pemberitahuan Hasil Verifikasi Permohonan Bantuan Sosial</div>';
$html .= '<p>Kepada Yth.<br><b>' . pdf_h($recipient) . '</b><br>di Tempat</p>';
$html .= '<p>Dengan hormat,<br>Berdasarkan permohonan bantuan sosial melalui sistem Sahabat Bansos serta hasil pemeriksaan administrasi, survei lapangan, dan analisis kondisi rumah tangga, berikut kami sampaikan hasil verifikasi.</p>';

$html .= '<div class="section">A. IDENTITAS PEMOHON</div><table><tr><th class="label">Keterangan</th><th>Data</th></tr>';
$identity = [
    'Nama lengkap' => $recipient,
    'NIK' => $app['nik_pemohon'] ?? '—',
    'Alamat' => $address,
    'Nomor permohonan' => $applicationCode,
    'Tanggal pengajuan' => pdf_date($app['tanggal_pengajuan'] ?? null)
];
foreach ($identity as $label => $value) {
    $html .= '<tr><td>' . pdf_h($label) . '</td><td>' . pdf_h($value) . '</td></tr>';
}
$html .= '</table>';

$html .= '<div class="section">B. HASIL VERIFIKASI DAN ANALISIS</div><table><tr><th class="label">Keterangan</th><th>Hasil</th></tr>';
$summary = [
    'Status verifikasi' => 'Disetujui / Terverifikasi',
    'Kategori prioritas' => $priorityCode . ' — ' . $priorityName,
    'Skor kerentanan' => $score !== null ? number_format((float)$score, 2, ',', '.') . ' / 100' : '—',
    'Tanggal verifikasi' => pdf_date($issueDate),
    'Petugas survei' => $officerName,
    'Admin/Pakar pemeriksa' => $issuerName
];
foreach ($summary as $label => $value) {
    $html .= '<tr><td>' . pdf_h($label) . '</td><td>' . pdf_h($value) . '</td></tr>';
}
$html .= '</table><div class="note">Kategori prioritas merupakan hasil estimasi sistem berdasarkan data permohonan dan survei. Hasil ini menjadi bahan pertimbangan, bukan keputusan otomatis sebagai penerima bantuan sosial.</div>';

$html .= '<div class="section">C. KETERANGAN HASIL VERIFIKASI</div><p>Aturan indikator berikut terpenuhi berdasarkan jawaban survei dan fakta yang tersimpan pada hasil analisis:</p>' . $ruleHtml;
$html .= '<div class="note"><b>Kesimpulan prioritas.</b> Skor kerentanan ' .
    pdf_h($score !== null ? number_format((float)$score, 2, ',', '.') . ' dari 100' : 'belum tersedia') .
    ' menghasilkan kategori ' . pdf_h($priorityCode) .
    '. Kategori ini menunjukkan tingkat prioritas dalam klasifikasi prototipe sistem dan tetap memerlukan verifikasi serta keputusan pejabat berwenang.</div>';

$html .= '<div class="section">D. REKOMENDASI BANTUAN</div><p>Berdasarkan fakta survei dan hasil inferensi, pemohon dapat dipertimbangkan untuk peninjauan pada jenis dukungan berikut:</p>' . $recommendationHtml;

$html .= '<div class="section">E. RINGKASAN JAWABAN SURVEI</div><table><tr><th>Kode</th><th>Parameter</th><th>Jawaban survei</th><th>Catatan petugas</th></tr>' . $answerRows . '</table>';

$html .= '<div class="section">F. PENUTUP DAN PENGESAHAN</div><p>Demikian surat pemberitahuan hasil verifikasi ini disampaikan. Hasil analisis merupakan bahan pertimbangan berdasarkan data permohonan dan survei. Penetapan bantuan tetap mengikuti proses verifikasi dan kewenangan instansi terkait. Apabila terdapat data yang belum sesuai, pemohon dapat menghubungi petugas atau pihak desa.</p>';
$html .= '<table class="signature-wrap"><tr><td class="signature-left"><b>Kode QR identitas dokumen</b><br>';
if ($qrDataUri !== '') {
    $html .= '<img class="qr" src="' . $qrDataUri . '"><br>';
} else {
    $html .= '<div class="small">QR tidak dapat dibuat</div>';
}
$html .= '<span class="small">' . pdf_h($number) . '</span></td><td class="signature-right">';
$html .= pdf_h($app['kecamatan'] ?? 'Ngaliyan') . ', ' . pdf_date($issueDate) . '<br><b>ADMIN/PAKAR SAHABAT BANSOS</b><div class="sign-space"></div><div class="signature-line"></div><b>' . pdf_h($issuerName) . '</b><br><span class="small">Nama dan tanda tangan pejabat berwenang</span></td></tr></table>';
$html .= '<p class="small">QR mengarah ke halaman pemeriksaan identitas dokumen. Keabsahan surat tetap mengikuti ketentuan pengesahan dan kewenangan instansi penerbit.</p>';
$html .= '</body></html>';

$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'Surat_Hasil_Verifikasi_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $number) . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
exit;
