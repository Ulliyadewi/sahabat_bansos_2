<?php
/** Daftar dokumen dan riwayat penerbitan untuk satu permohonan. */
?>
<div class="backline"><a href="index.php?page=dashboard">← Kembali ke dashboard</a><span class="status success">Dokumen hasil</span></div>
<section class="content-card">
  <div class="section-heading"><div><p class="eyebrow">ARSIP DOKUMEN</p><h2><?= h($application['nama_pemohon'] ?: 'Pemohon') ?></h2><p>Kode pengajuan: <?= h($application['kode_pengajuan'] ?? ('#'.$application['id_permohonan'])) ?></p></div></div>
  <?php if (!$applicationDocuments): ?><div class="empty-state"><h3>Belum ada surat diterbitkan</h3><p>Surat pemberitahuan akan tersedia setelah Admin/Pakar menerbitkan dokumen hasil verifikasi.</p></div><?php else: ?>
    <?php foreach ($applicationDocuments as $doc): ?>
      <div class="note-strip" style="margin:12px 0;">
        <strong><?= h($doc['nomor_surat']) ?></strong>
        <p>Tanggal terbit: <?= h(date('d-m-Y H:i',strtotime($doc['tanggal_terbit']))) ?></p>
        <p>Penerima: <?= h($doc['nama_penerima']) ?> · Hasil: <?= h(($doc['hasil_prioritas'] ?? '—').' — '.($doc['nama_prioritas'] ?? '')) ?></p>
        <a class="btn tiny primary" href="download_document.php?id=<?= h($doc['id_dokumen']) ?>">Unduh PDF</a>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
