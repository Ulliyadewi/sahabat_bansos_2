<?php
/** views/review.php — Tinjauan hasil survei dan Forward Chaining oleh Admin/Pakar. */
$analysis = latest_analysis($pdo, (int)$application['id_permohonan']);
$reviewAnswers = fetch_review_answers($pdo, (int)$application['id_permohonan']);
$isPending = $application['status'] === 'menunggu_analisis';
$inference = run_inference($pdo, (int)$application['id_permohonan']);
$selectedPriority = (string)($analysis['kode_prioritas'] ?? '');
$scoreDetails = $analysis && !empty($analysis['skor_detail'] ?? null)
  ? json_decode((string)$analysis['skor_detail'], true)
  : [];
$totalScore = $analysis['skor_total'] ?? null;
$priorityReason = 'Belum ada alasan prioritas.';
if ($totalScore !== null && $selectedPriority !== '') {
  $priorityReason = priority_explanation($analysis, $reviewAnswers);
}
$recommendations = $analysis ? fetch_analysis_recommendations($pdo,(int)$analysis['id_hasil']) : [];
$applicationHistory = fetch_application_history($pdo,(int)$application['id_permohonan']);
?>
<div class="backline">
  <a href="index.php?page=dashboard">← Kembali ke dashboard</a>
  <span class="status <?= h(status_class($application['status'])) ?>"><?= h(status_label($application['status'])) ?></span>
</div>

<section class="content-card">
  <div class="section-heading"><div>
    <p class="eyebrow">DATA PEMOHON</p>
    <h2><?= h($application['nama_pemohon']) ?></h2>
    <p>Periksa identitas, alamat, dan data yang sudah dimasukkan petugas sebelum mengambil keputusan.</p>
  </div></div>
  <div class="applicant-summary">
    <div><small>Nama pemohon</small><strong><?= h($application['nama_pemohon']) ?></strong></div>
    <div><small>Alamat</small><strong><?= h($application['alamat']) ?></strong></div>
    <div><small>Petugas</small><strong><?= h($application['nama_petugas'] ?? 'Belum ditugaskan') ?></strong></div>
  </div>
  <div class="table-wrap answer-table">
    <table>
      <thead><tr><th>Kode</th><th>Parameter</th><th>Jawaban survei</th><th>Catatan</th></tr></thead>
      <tbody>
      <?php foreach ($reviewAnswers as $ans): ?>
        <tr>
          <td><span class="param-code"><?= h($ans['kode_parameter']) ?></span></td>
          <td><?= h($ans['nama_parameter']) ?></td>
          <td><?= h($ans['nilai_jawaban'] ?? 'Belum diisi') ?></td>
          <td><?= h($ans['catatan'] ?? '—') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="content-card">
  <div class="section-heading"><div>
    <p class="eyebrow">INFERENSI FORWARD CHAINING</p>
    <h2>Hasil analisis sistem pakar</h2>
    <p>Semua rule aktif, baik jenis prioritas maupun indikator, dievaluasi. Kesimpulan rule dapat menjadi fakta untuk memicu rule berikutnya.</p>
  </div></div>

  <?php if ($isPending): ?>
    <form method="post" class="action-row" style="margin-bottom:20px;">
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="classify">
      <input type="hidden" name="id_permohonan" value="<?= h($application['id_permohonan']) ?>">
      <button class="btn primary" type="submit">⚡ Jalankan / Ulangi Forward Chaining</button>
    </form>
  <?php endif; ?>

  <?php if ($analysis): ?>
    <div class="result-panel">
      <div>
        <small>Status hasil analisis</small>
        <strong><?= h(ucwords(str_replace('_', ' ', $analysis['status_analisis']))) ?></strong>
        <?php if (($analysis['status_analisis'] ?? '') === 'terverifikasi'): ?><small>Admin/Pakar: <?= h($analysis['nama_verifikator'] ?? '—') ?> · <?= h($analysis['tanggal_analisis'] ? date('d-m-Y H:i',strtotime($analysis['tanggal_analisis'])) : '—') ?></small><?php endif; ?>
      </div>
      <div class="result-reason">
        <small>Ringkasan hasil dan aturan pendukung</small>
        <p><?= nl2br(h($analysis['alasan_hasil'] ?? 'Belum ada catatan.')) ?></p>
      </div>
    </div>
    <?php if ($scoreDetails): ?>
      <div class="table-wrap" style="margin-top:18px;">
        <table>
          <thead><tr><th>Kategori</th><th>Skor</th><th>Dasar</th></tr></thead>
          <tbody>
          <?php foreach ($scoreDetails as $category => $score): ?>
            <tr><td><?= h($category) ?></td><td><?= h($score) ?>/10</td><td>Skala prototipe 0/5/10 dari jawaban survei</td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php else: ?>
    <div class="empty-state">
      <div class="empty-icon">⌘</div>
      <h3>Belum Dianalisis</h3>
      <p>Jalankan Forward Chaining untuk mengevaluasi fakta survei dengan seluruh aturan aktif.</p>
    </div>
  <?php endif; ?>

  <?php if ($analysis): ?>
    <div class="table-wrap" style="margin-top:18px;">
      <table>
        <thead><tr><th>Kode Rule</th><th>Nama Aturan</th><th>Jenis</th><th>Kesimpulan</th></tr></thead>
        <tbody>
        <?php if ($inference['matched']): ?>
          <?php foreach ($inference['matched'] as $rule): ?>
            <tr>
              <td><span class="param-code"><?= h($rule['kode_rule']) ?></span></td>
              <td><?= h($rule['nama_rule']) ?></td>
              <td><?= h(ucfirst($rule['jenis_rule'])) ?></td>
              <td><?= h($rule['kode_kesimpulan'] . ' - ' . $rule['nama_kesimpulan']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="4">Tidak ada rule aktif yang terpenuhi oleh fakta survei.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($analysis): ?>
    <div class="content-card" style="margin-top:18px;">
      <div class="section-heading"><div><p class="eyebrow">REKOMENDASI SISTEM</p><h3>Rekomendasi berdasarkan fakta dan aturan</h3><p>Setiap rekomendasi dilengkapi alasan pemicu dari fakta survei atau kesimpulan aturan.</p></div></div>
      <?php if ($recommendations): ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Kode rekomendasi</th>
                <th>Nama rekomendasi</th>
                <th>Deskripsi</th>
                <th>Alasan/fakta pemicu</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($recommendations as $rec): ?>
              <tr>
                <td><span class="param-code"><?= h($rec['kode_rekomendasi']) ?></span></td>
                <td><?= h($rec['nama_rekomendasi']) ?></td>
                <td><?= h($rec['deskripsi'] ?? '—') ?></td>
                <td><?= nl2br(h($rec['alasan'] ?? '—')) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?><p class="muted-text">Belum ada rekomendasi yang terhubung dengan fakta yang terpenuhi. Periksa konfigurasi pemetaan rekomendasi.</p><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($inference['derived_facts']): ?>
      <div class="note-strip" style="margin-top:14px;">
        <strong>Fakta turunan yang dihasilkan:</strong>
        <ul>
          <?php foreach ($inference['derived_facts'] as $fact): ?>
            <li><?= h($fact['kode_fakta']) ?> — <?= h($fact['nama_fakta']) ?> (dari <?= h('rule ID ' . $fact['id_rule']) ?>)</li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($isPending && $analysis): ?>
    <form method="post" class="decision-form">
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <input type="hidden" name="id_permohonan" value="<?= h($application['id_permohonan']) ?>">

      <label>Kode prioritas otomatis</label>
      <div class="result-code"><?= h($selectedPriority ?: 'Belum tersedia') ?></div>
      <?php if ($totalScore !== null): ?>
        <p><strong>Total skor kerentanan:</strong> <?= h($totalScore) ?>/100</p>
        <p><strong>Alasan prioritas:</strong> <?= h($priorityReason) ?></p>
      <?php else: ?>
        <p class="muted-text">Kesimpulan skor belum tersedia. Jalankan ulang Forward Chaining setelah migration database diterapkan.</p>
      <?php endif; ?>
      <small class="muted-text">Kode ditentukan otomatis saat Forward Chaining berdasarkan skor K01-K10.</small>

      <label for="catatan_admin">Catatan verifikasi Admin/Pakar <span class="optional-label">(opsional)</span>
        <textarea id="catatan_admin" name="catatan_admin" rows="4" placeholder="Tambahkan catatan bila diperlukan. Jika kosong, sistem memakai kesimpulan otomatis."></textarea>
      </label>

      <div class="decision-buttons">
        <button class="btn primary" name="action" value="approve_analysis" type="submit">Setujui Hasil</button>
        <button class="btn danger-outline" name="action" value="return_survey" type="submit" onclick="return confirm('Kembalikan survei kepada petugas untuk diperbaiki?')">Kembalikan ke Petugas</button>
      </div>
    </form>
  <?php elseif (!$isPending && $analysis): ?>
    <div class="note-strip" style="margin-top:16px;">Permohonan ini sudah tidak berada pada tahap tinjauan. Tindakan analisis dan persetujuan dinonaktifkan.</div>
  <?php endif; ?>
</section>

<section class="content-card" style="margin-top:18px;">
  <div class="section-heading"><div><p class="eyebrow">AUDIT TRAIL</p><h2>Riwayat pembaruan data</h2><p>Perubahan jawaban survei dan tindakan Admin/Pakar tercatat berdasarkan waktu dan akun pelaksana.</p></div></div>
  <?php if ($applicationHistory): ?>
    <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Pelaksana</th><th>Aktivitas</th><th>Keterangan</th></tr></thead><tbody>
      <?php foreach ($applicationHistory as $history): ?>
        <tr><td><?= h(date('d-m-Y H:i',strtotime($history['tanggal_perubahan']))) ?></td><td><?= h($history['nama_aktor'] ?? 'Sistem') ?></td><td><?= h(ucwords(str_replace('_',' ',$history['jenis_perubahan']))) ?></td><td><?= h($history['keterangan']) ?><?php if (!empty($history['data_lama']) || !empty($history['data_baru'])): ?><details><summary>Detail perubahan</summary><small>Sebelum: <?= h($history['data_lama'] ?? '—') ?></small><br><small>Sesudah: <?= h($history['data_baru'] ?? '—') ?></small></details><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?><p class="muted-text">Belum ada riwayat pembaruan.</p><?php endif; ?>
</section>


<section class="content-card" style="margin-top:18px;">
  <div class="section-heading"><div><p class="eyebrow">DOKUMEN HASIL</p><h2>Surat pemberitahuan</h2><p>Surat dibuat dari hasil analisis yang sudah diverifikasi. Isi surat merupakan snapshot sehingga tidak berubah ketika data permohonan diperbarui kemudian.</p></div></div>
  <?php $issuedDocuments = fetch_application_documents($pdo,(int)$application['id_permohonan']); ?>
  <?php if ($issuedDocuments): ?>
    <div class="table-wrap"><table><thead><tr><th>Nomor surat</th><th>Tanggal terbit</th><th>Penerbit</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
      <?php foreach ($issuedDocuments as $doc): ?>
        <tr><td><strong><?= h($doc['nomor_surat']) ?></strong></td><td><?= h(date('d-m-Y H:i',strtotime($doc['tanggal_terbit']))) ?></td><td><?= h($doc['nama_penerbit'] ?? 'Admin/Pakar') ?></td><td><?= h(ucfirst($doc['status_dokumen'])) ?></td><td><a class="btn tiny secondary" href="download_document.php?id=<?= h($doc['id_dokumen']) ?>">Unduh PDF</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?php elseif (($analysis['status_analisis'] ?? '') === 'terverifikasi' && $application['status'] === 'hasil_tersedia'): ?>
    <p class="muted-text">Belum ada surat yang diterbitkan untuk hasil ini.</p>
    <form method="post" onsubmit="return confirm('Terbitkan surat pemberitahuan berdasarkan hasil verifikasi ini?');">
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="issue_document">
      <input type="hidden" name="id_permohonan" value="<?= h($application['id_permohonan']) ?>">
      <button class="btn primary" type="submit">Terbitkan Surat Pemberitahuan</button>
    </form>
  <?php else: ?><p class="muted-text">Surat dapat diterbitkan setelah hasil analisis diverifikasi Admin/Pakar.</p><?php endif; ?>
</section>
