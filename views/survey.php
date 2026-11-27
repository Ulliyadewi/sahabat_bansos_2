<?php /** survey.php — form survei lapangan (petugas). Butuh: $application, $parameters, $answersByParameter, $demoOptions. */ ?>
<div class="backline"><a href="index.php?page=dashboard">← Kembali ke dashboard</a><span class="status warning">Survei lapangan</span></div>

<section class="content-card">
  <div class="section-heading"><div>
    <p class="eyebrow">DATA PEMOHON</p><h2><?= h($application['nama_pemohon']) ?></h2>
    <p>Isi berdasarkan hasil kunjungan lapangan. Jawaban disimpan sebagai data survei permohonan.</p>
  </div></div>
  <div class="applicant-summary">
    <div><small>Nama pemohon</small><strong><?= h($application['nama_pemohon']) ?></strong></div>
    <div><small>Alamat survei</small><strong><?= h($application['alamat']) ?></strong></div>
    <div><small>Status</small><strong><?= h(status_label($application['status'])) ?></strong></div>
  </div>
</section>

<form method="post" class="content-card survey-form">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="action" value="save_survey">
  <input type="hidden" name="id_permohonan" value="<?= h($application['id_permohonan']) ?>">
  <div class="section-heading">
    <div>
      <p class="eyebrow">FORMULIR PETUGAS</p><h2>10 parameter survei</h2>
      <p>Pilih nilai yang sesuai dengan temuan lapangan. Catatan per parameter bersifat opsional.</p>
    </div>
    <span class="pill">10 parameter</span>
  </div>

  <div class="survey-grid">
  <?php foreach ($parameters as $p):
      $pid      = (int)$p['id_parameter'];
      $existing = $answersByParameter[$pid]['nilai_jawaban'] ?? '';
      $options  = $demoOptions[$p['kode_parameter']] ?? [];
  ?>
    <div class="survey-field">
      <label for="par_<?= h($pid) ?>"><span class="param-code"><?= h($p['kode_parameter']) ?></span><?= h($p['nama_parameter']) ?> <b>*</b></label>
      <select id="par_<?= h($pid) ?>" name="par_<?= h($pid) ?>" required>
        <option value="">Pilih jawaban...</option>
        <?php foreach ($options as $opt): ?>
          <option value="<?= h($opt) ?>" <?= $existing === $opt ? 'selected' : '' ?>><?= h($opt) ?></option>
        <?php endforeach; ?>
      </select>
      <input class="note-input" name="catatan_<?= h($pid) ?>" placeholder="Catatan petugas (opsional)" value="<?= h($answersByParameter[$pid]['catatan'] ?? '') ?>">
    </div>
  <?php endforeach; ?>
  </div>

  <div class="form-footer">
    <p class="muted-text">Setelah dikirim, data masuk ke antrean Admin/Pakar untuk dianalisis dan ditinjau.</p>
    <button class="btn primary" type="submit">Simpan &amp; kirim ke Admin <span>→</span></button>
  </div>
</form>
