<?php
session_start();
require __DIR__ . '/config.php';
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/repository.php';
$user=current_user();
if (!$user) { http_response_code(401); exit('Silakan login terlebih dahulu.'); }
$id=(int)($_GET['id'] ?? 0);
$doc=get_document($pdo,$id);
if (!$doc || $doc['status_dokumen']!=='terbit') { http_response_code(404); exit('Dokumen tidak ditemukan atau tidak aktif.'); }
$isAdmin=$user['role']==='admin_pakar';
$isOwner=$user['role']==='masyarakat' && ((int)$doc['id_pengaju']===(int)$user['id_user'] || (int)($doc['id_user_pemohon'] ?? 0)===(int)$user['id_user']);
if (!$isAdmin && !$isOwner) { http_response_code(403); exit('Kamu tidak memiliki akses ke dokumen ini.'); }
$application=get_application($pdo,(int)$doc['id_permohonan']);
$analysis=latest_analysis($pdo,(int)$doc['id_permohonan']);
$surveyOfficer = $application['nama_petugas'] ?? 'Belum ditentukan';
$adminOfficer = $analysis['nama_verifikator'] ?? ($doc['nama_penerbit'] ?? 'Admin/Pakar');

function pdf_escape_text(string $text): string {
    $text=html_entity_decode(strip_tags($text),ENT_QUOTES,'UTF-8');
    if (function_exists('iconv')) { $converted=@iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$text); if ($converted!==false) $text=$converted; }
    $text=preg_replace('/[^\x20-\x7E\x80-\xFF]/',' ',$text) ?? $text;
    return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$text);
}
function make_simple_pdf(array $lines): string {
    $wrapped=[];
    foreach ($lines as $line) {
        $line=trim((string)$line);
        if ($line==='') { $wrapped[]=''; continue; }
        if (str_contains($line, '|')) {
            $wrapped[] = $line;
        } else {
            foreach (explode("\n",wordwrap($line,82,"\n",true)) as $part) $wrapped[]=$part;
        }
    }
    $pages=array_chunk($wrapped,38);
    if (!$pages) $pages=[[]];
    $objects=[]; $fontId=3+count($pages)*2; $boldFontId=$fontId+1;
    $objects[1]='<< /Type /Catalog /Pages 2 0 R >>';
    $kids=[];
    foreach ($pages as $i=>$pageLines) {
        $pageId=3+$i*2; $contentId=$pageId+1; $kids[]="$pageId 0 R";
        $stream='';
        $y=790;
        if ($i > 0) {
            $stream.="BT /F2 10 Tf 85 805 Td (SAHABAT BANSOS - SURAT PEMBERITAHUAN HASIL VERIFIKASI) Tj ET\n";
            $stream.="0.4 w\n85 798 m\n538 798 l\nS\n";
            $y=780;
        }
        foreach ($pageLines as $line) {
            $line=trim((string)$line);
            if ($line==='') { $y-=10; continue; }
            if (str_starts_with($line,'====')) {
                $stream.="0.5 w\n85 {$y} m\n538 {$y} l\nS\n"; $y-=12; continue;
            }
            $isTable=str_contains($line,'|');
            $isHeading=(bool)preg_match('/^(PEMERINTAH|SURAT |PERMOHONAN |[A-C]\\. |ADMIN\\/PAKAR)/', $line);
            $font=$isHeading ? 'F2' : 'F1';
            $size=$isHeading ? 12 : 12;
            $x=85;
            if ($isHeading && (str_starts_with($line,'SURAT ') || str_starts_with($line,'PERMOHONAN '))) {
                $x=max(85,297 - (strlen($line)*3.2));
            }
            if ($isTable) {
                $parts=explode('|',$line,2);
                $valueLines=explode("\n",wordwrap(trim($parts[1]),45,"\n",true));
                $rowHeight=16*count($valueLines);
                $stream.="0.4 w\n85 ".($y+4)." m\n538 ".($y+4)." l\nS\n";
                $stream.="85 ".($y-$rowHeight+4)." m\n538 ".($y-$rowHeight+4)." l\nS\n";
                $stream.="85 ".($y+4)." m\n85 ".($y-$rowHeight+4)." l\nS\n";
                $stream.="230 ".($y+4)." m\n230 ".($y-$rowHeight+4)." l\nS\n";
                $stream.="538 ".($y+4)." m\n538 ".($y-$rowHeight+4)." l\nS\n";
                $stream.="BT /{$font} {$size} Tf 90 ".($y-7)." Td (".pdf_escape_text(trim($parts[0]))." ) Tj ET\n";
                foreach ($valueLines as $valueLine) {
                    $stream.="BT /{$font} {$size} Tf 235 ".($y-7)." Td (".pdf_escape_text($valueLine)." ) Tj ET\n";
                    $y-=16;
                }
                continue;
            }
            $stream.="BT /{$font} {$size} Tf {$x} {$y} Td (".pdf_escape_text($line).") Tj ET\n";
            $y-=16;
        }
        $stream.="0.4 w\n85 42 m\n538 42 l\nS\nBT /F1 8 Tf 85 28 Td (Dokumen diterbitkan melalui Sistem Informasi Sahabat Bansos.) Tj ET\nBT /F1 8 Tf 85 17 Td (Keabsahan dokumen mengikuti ketentuan pengesahan dan kewenangan instansi penerbit.) Tj ET\nBT /F1 8 Tf 500 28 Td (Halaman ".($i+1)."/".count($pages).") Tj ET\n";
        $objects[$pageId]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 '.$fontId.' 0 R /F2 '.$boldFontId.' 0 R >> >> /Contents '.$contentId.' 0 R >>';
        $objects[$contentId]='<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
    }
    $objects[2]='<< /Type /Pages /Kids ['.implode(' ',$kids).'] /Count '.count($pages).' >>';
    $objects[$fontId]='<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>';
    $objects[$boldFontId]='<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>';
    ksort($objects); $pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $offsets=[0];
    foreach ($objects as $num=>$obj) { $offsets[$num]=strlen($pdf); $pdf.="$num 0 obj\n$obj\nendobj\n"; }
    $xref=strlen($pdf); $max=max(array_keys($objects)); $pdf.="xref\n0 ".($max+1)."\n0000000000 65535 f \n";
    for ($i=1;$i<=$max;$i++) $pdf.=sprintf('%010d 00000 n ',$offsets[$i] ?? 0)."\n";
    $pdf.="trailer\n<< /Size ".($max+1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    return $pdf;
}

$recommendations=json_decode((string)$doc['rekomendasi_snapshot'],true);
$lines=[
    'PEMERINTAH KABUPATEN/KOTA '.($application['kabupaten_kota'] ?? 'NAMA KABUPATEN/KOTA'),
    'KECAMATAN '.($application['kecamatan'] ?? 'NAMA KECAMATAN'),
    'PEMERINTAH DESA '.($application['desa'] ?? 'NAMA DESA'),
    'Alamat: '.($doc['alamat_kantor_desa'] ?? 'Alamat Kantor Desa'),
    'Kode Pos: [Kode Pos] | Email: [Email Desa] | Telepon: [Nomor Telepon]',
    '',
    'SURAT PEMBERITAHUAN HASIL VERIFIKASI',
    'PERMOHONAN BANTUAN SOSIAL',
    '================================================================',
    'Nomor: '.$doc['nomor_surat'],
    'Lampiran: -',
    'Perihal: Pemberitahuan Hasil Verifikasi Permohonan Bantuan Sosial',
    '',
    'Kepada Yth.',
    'Bapak/Ibu '.$doc['nama_penerima'],
    'di Tempat',
    '',
    'Dengan hormat,',
    '',
    'Berdasarkan permohonan bantuan sosial yang telah diajukan melalui sistem Sahabat Bansos,',
    'serta hasil pemeriksaan administrasi, survei lapangan, dan analisis kondisi rumah tangga,',
    'bersama ini kami menyampaikan hasil verifikasi permohonan sebagai berikut:',
    '',
    'A. IDENTITAS PEMOHON',
    'Keterangan | Data',
    'Nama Lengkap | '.$doc['nama_penerima'],
    'NIK | '.($application['nik_pemohon'] ?? '-'),
    'Tempat, Tanggal Lahir | [Tempat, Tanggal Lahir]',
    'Alamat | '.($doc['alamat_penerima'] ?? '-'),
    'Nomor Permohonan | '.$doc['kode_pengajuan'],
    'Tanggal Pengajuan | '.(!empty($application['tanggal_pengajuan']) ? date('d-m-Y',strtotime($application['tanggal_pengajuan'])) : '-'),
    '',
    'B. HASIL VERIFIKASI DAN ANALISIS',
    'Keterangan | Hasil',
    'Status Verifikasi | '.(($application['status'] ?? '') === 'ditolak' ? 'Ditolak' : 'Disetujui'),
    'Kategori Prioritas | '.($doc['hasil_prioritas'] ?? '-'),
    'Skor Kerentanan | '.($analysis['skor_total'] ?? '-').' / 100',
    'Tanggal Verifikasi | '.date('d-m-Y',strtotime($doc['tanggal_terbit'])),
    'Petugas Survei | '.$surveyOfficer,
    'Admin/Pakar Pemeriksa | '.$adminOfficer,
    'C. KETERANGAN HASIL VERIFIKASI',
    (string)$doc['ringkasan_hasil'],
    '',
    'Hasil verifikasi dan kategori prioritas tersebut merupakan estimasi berdasarkan data permohonan,',
    'hasil survei lapangan, serta proses analisis pada sistem Sahabat Bansos.',
    'Hasil verifikasi ini merupakan informasi mengenai kondisi dan tingkat prioritas rumah tangga',
    'berdasarkan data permohonan, survei lapangan, serta analisis pada sistem Sahabat Bansos.',
    'Penetapan kategori prioritas merupakan hasil estimasi sistem dan menjadi bahan pertimbangan',
    'dalam proses penanganan bantuan sosial, bukan keputusan final penerimaan bantuan.',
    '',
];
if (is_array($recommendations) && $recommendations) {
    foreach ($recommendations as $rec) { $lines[]='- '.($rec['kode'] ?? '').' '.$rec['nama']; if (!empty($rec['alasan'])) $lines[]='  Alasan: '.$rec['alasan']; }
}
$lines=array_merge($lines,['','Apabila terdapat data yang belum sesuai, pemohon dapat menghubungi petugas atau pihak desa.', '', 'Demikian surat pemberitahuan ini disampaikan. Atas perhatian dan kerja sama Bapak/Ibu,', 'kami mengucapkan terima kasih.','', ($application['desa'] ?? 'Tempat').', '.date('d-m-Y',strtotime($doc['tanggal_terbit'])), '', 'ADMIN/PAKAR SAHABAT BANSOS','', '[Tanda Tangan]','', $doc['nama_penerbit'] ?? 'Admin/Pakar']);
$pdo->prepare("INSERT INTO riwayat_dokumen (id_dokumen,id_user,aktivitas,keterangan,tanggal_aktivitas) VALUES (?,?,'diunduh',?,NOW())")
    ->execute([$id,(int)$user['id_user'],'Dokumen PDF diunduh oleh '.$user['nama'].'.']);
$pdf=make_simple_pdf($lines);
$filename='Surat_Pemberitahuan_'.preg_replace('/[^A-Za-z0-9_-]/','_',str_replace('/','_',$doc['nomor_surat'])).'.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Content-Length: '.strlen($pdf));
echo $pdf;
