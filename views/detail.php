<?php
$analysis = latest_analysis($pdo, (int)$application['id_permohonan']);
$answers = fetch_review_answers($pdo, (int)$application['id_permohonan']);
$recommendations = $analysis ? fetch_analysis_recommendations($pdo, (int)$analysis['id_hasil']) : [];
$inference = $analysis ? run_inference($pdo, (int)$application['id_permohonan']) : null;
$documents = fetch_application_documents($pdo, (int)$application['id_permohonan']);
?>
<div class="backline"><a href="index.php?page=dashboard">← Kembali</a><span class="status <?= h(status_class($application['status'])) ?>"><?= h(status_label($application['status'])) ?></span></div>
<section class="content-card">
  <p class="eyebrow">DETAIL PENGAJUAN</p><h2><?= h($application['nama_pemohon']) ?></h2>
  <p>Kode: <strong><?= h($application['kode_pengajuan'] ?? ('#'.$application['id_permohonan'])) ?></strong></p>
  <?php if ($user['role'] === 'admin_pakar' && $application['status'] === 'menunggu_persetujuan'): ?>
    <div class="table-wrap">
      <table>
        <tbody>
          <tr><th>Nama pemohon</th><td><?= h($application['nama_pemohon']) ?></td></tr>
          <tr><th>NIK pemohon</th><td><?= h($application['nik_pemohon'] ?? '—') ?></td></tr>
          <tr><th>Alamat jalan</th><td><?= h($application['alamat_jalan'] ?? '—') ?></td></tr>
          <tr><th>RT / RW</th><td><?= h(($application['rt'] ?? '—') . ' / ' . ($application['rw'] ?? '—')) ?></td></tr>
          <tr><th>Desa / Kelurahan</th><td><?= h($application['desa'] ?? '—') ?></td></tr>
          <tr><th>Kecamatan</th><td><?= h($application['kecamatan'] ?? '—') ?></td></tr>
          <tr><th>Kabupaten / Kota</th><td><?= h($application['kabupaten_kota'] ?? '—') ?></td></tr>
          <tr><th>Provinsi</th><td><?= h($application['provinsi'] ?? '—') ?></td></tr>
          <tr><th>Kode pos</th><td><?= h($application['kode_pos'] ?? '—') ?></td></tr>
          <tr><th>Alamat lengkap</th><td><?= h($application['alamat'] ?? '—') ?></td></tr>
          <tr><th>Alasan pengajuan</th><td><?= nl2br(h($application['alasan_pengajuan'] ?? '—')) ?></td></tr>
          <tr><th>Pengaju</th><td><?= h($application['nama_pengaju'] ?? $application['nama_akun_pemohon'] ?? '—') ?></td></tr>
          <tr><th>Metode pengajuan</th><td><?= h(($application['metode_pengajuan'] ?? 'mandiri') === 'melalui_desa' ? 'Melalui Kepala Desa' : 'Mandiri') ?></td></tr>
          <tr><th>Tanggal pengajuan</th><td><?= h(!empty($application['tanggal_pengajuan']) ? date('d-m-Y H:i', strtotime($application['tanggal_pengajuan'])) : '—') ?></td></tr>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p>Alamat: <?= h($application['alamat']) ?></p>
    <p><strong>Alasan pengajuan:</strong> <?= nl2br(h($application['alasan_pengajuan'] ?? '—')) ?></p>
  <?php endif; ?>
  <?php if (!empty($application['alasan_penolakan'])): ?>
    <div class="result-reason"><strong>Alasan penolakan</strong><p><?= nl2br(h($application['alasan_penolakan'])) ?></p></div>
  <?php endif; ?>
</section>
<?php if ($user['role'] === 'admin_pakar' && $application['status'] === 'menunggu_persetujuan'): ?>
  <section class="content-card">
    <div class="section-heading"><div><p class="eyebrow">KEPUTUSAN ADMIN/PAKAR</p><h3>Tentukan keputusan permohonan</h3><p>Periksa seluruh identitas, alamat, dan alasan pengajuan sebelum meneruskan permohonan ke survei.</p></div></div>
    <div class="admin-application-actions">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="approve_application">
        <input type="hidden" name="id_permohonan" value="<?= h($application['id_permohonan']) ?>">
        <button class="btn primary" type="submit">Setujui dan teruskan ke survei</button>
      </form>
      <details>
        <summary class="btn danger-outline">Tolak permohonan</summary>
        <form method="post" class="reject-reason-form">
          <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
          <input type="hidden" name="action" value="reject_application">
          <input type="hidden" name="id_permohonan" value="<?= h($application['id_permohonan']) ?>">
          <strong>Pilih alasan penolakan</strong>
          <div class="reason-options">
            <?php foreach (['Data alamat belum lengkap', 'Data pemohon tidak sesuai', 'Data permohonan ganda', 'Tidak memenuhi persyaratan administrasi', 'Lainnya'] as $reason): ?>
              <label><input type="checkbox" name="alasan_penolakan[]" value="<?= h($reason) ?>"> <?= h($reason) ?></label>
            <?php endforeach; ?>
          </div>
          <label>Keterangan lainnya<textarea name="alasan_lainnya" rows="3" maxlength="1000" placeholder="Wajib diisi jika memilih Lainnya"></textarea></label>
          <button class="btn danger-outline" type="submit">Kirim penolakan</button>
        </form>
      </details>
    </div>
  </section>
<?php endif; ?>
<?php if (!($user['role'] === 'admin_pakar' && $application['status'] === 'menunggu_persetujuan')): ?>
<section class="content-card">
  <div class="section-heading"><div><p class="eyebrow">HASIL SURVEI PETUGAS</p><h2>Jawaban K01-K10</h2></div></div>
  <div class="table-wrap"><table><thead><tr><th>Kode</th><th>Parameter</th><th>Jawaban</th><th>Catatan petugas</th></tr></thead><tbody>
  <?php foreach ($answers as $answer): ?><tr><td><?= h($answer['kode_parameter']) ?></td><td><?= h($answer['nama_parameter']) ?></td><td><?= h($answer['nilai_jawaban'] ?? 'Belum diisi') ?></td><td><?= h($answer['catatan'] ?? '—') ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="content-card">
  <div class="section-heading"><div><p class="eyebrow">HASIL FORWARD CHAINING ADMIN</p><h2>Kesimpulan analisis</h2></div></div>
  <?php if ($analysis): ?>
    <p><strong>Prioritas:</strong> <?= h($analysis['kode_prioritas'] ?? '—') ?></p>
    <?php if (($analysis['skor_total'] ?? null) !== null): ?><p><strong>Total skor:</strong> <?= h($analysis['skor_total']) ?>/100</p><?php endif; ?>
    <div class="result-reason"><strong>Alasan dan kesimpulan</strong><p><?= nl2br(h($analysis['alasan_hasil'] ?? '—')) ?></p></div>
    <div class="result-reason"><strong>Kesimpulan prioritas otomatis</strong><p><?= nl2br(h(priority_explanation($analysis, $answers))) ?></p></div>
    <?php if ($recommendations): ?><h3>Rekomendasi</h3><div class="table-wrap"><table><thead><tr><th>Kode</th><th>Nama</th><th>Deskripsi</th><th>Alasan</th></tr></thead><tbody><?php foreach ($recommendations as $rec): ?><tr><td><?= h($rec['kode_rekomendasi']) ?></td><td><?= h($rec['nama_rekomendasi']) ?></td><td><?= h($rec['deskripsi'] ?? '—') ?></td><td><?= nl2br(h($rec['alasan'] ?? '—')) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    <?php if ($user['role'] === 'admin_pakar' && $inference): ?>
      <h3>Rule yang terpenuhi</h3>
      <div class="table-wrap"><table><thead><tr><th>Kode rule</th><th>Nama rule</th><th>Kesimpulan</th></tr></thead><tbody>
      <?php foreach ($inference['matched'] as $rule): ?><tr><td><?= h($rule['kode_rule']) ?></td><td><?= h($rule['nama_rule']) ?></td><td><?= h($rule['kode_kesimpulan'] . ' - ' . $rule['nama_kesimpulan']) ?></td></tr><?php endforeach; ?>
      <?php if (!$inference['matched']): ?><tr><td colspan="3">Tidak ada rule aktif yang terpenuhi.</td></tr><?php endif; ?>
      </tbody></table></div>
      <?php if ($inference['derived_facts']): ?><div class="note-strip"><strong>Fakta hasil Forward Chaining</strong><ul><?php foreach ($inference['derived_facts'] as $fact): ?><li><?= h($fact['kode_fakta'].' — '.$fact['nama_fakta']) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php endif; ?>
  <?php else: ?><p class="muted-text">Hasil analisis belum tersedia.</p><?php endif; ?>
</section>
<?php if ($documents && ($user['role'] === 'admin_pakar' || $user['role'] === 'masyarakat')): ?>
  <section class="content-card"><h3>Dokumen hasil verifikasi</h3><p><?= h($documents[0]['nomor_surat']) ?></p><a class="btn primary" href="download_document.php?id=<?= h($documents[0]['id_dokumen']) ?>">Unduh surat PDF</a></section>
<?php elseif ($user['role'] === 'admin_pakar' && $analysis && ($analysis['status_analisis'] ?? '') === 'terverifikasi'): ?>
  <section class="content-card"><h3>Dokumen hasil verifikasi</h3><p class="muted-text">Surat belum diterbitkan.</p><a class="btn secondary" href="index.php?page=review&id=<?= h($application['id_permohonan']) ?>">Buka tinjauan untuk menerbitkan surat</a></section>
<?php endif; ?>
<?php endif; ?>
