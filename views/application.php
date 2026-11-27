<?php
$isVillage = ($user['jenis_akun'] ?? 'warga') === 'kepala_desa';
?>
<div class="backline"><a href="index.php?page=dashboard">← Kembali ke dashboard</a></div>
<section class="content-card">
  <div class="section-heading"><div>
    <p class="eyebrow">FORMULIR PENGAJUAN</p>
    <h2>Ajukan permohonan bantuan sosial</h2>
    <p><?= $isVillage ? 'Isi data warga yang diajukan. Wilayah harus sesuai dengan wilayah akun Kepala Desa.' : 'Identitas pemohon diambil dari akun kamu.' ?></p>
  </div></div>
  <form method="post" class="application-form">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="create_application">
    <label>Nama lengkap pemohon / warga penerima bantuan
      <input name="nama_pemohon" maxlength="100" value="<?= h($isVillage ? '' : $user['nama']) ?>" <?= $isVillage ? '' : 'readonly' ?> required>
    </label>
    <label>NIK pemohon (16 angka)
      <input name="nik_pemohon" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" value="<?= h($isVillage ? '' : ($user['nik'] ?? '')) ?>" <?= (!$isVillage && !empty($user['nik'])) ? 'readonly' : '' ?> required>
    </label>
    <div class="applicant-form-grid">
      <label class="field-wide">Alamat rumah<textarea name="alamat_jalan" rows="2" maxlength="200" required></textarea></label>
      <label>RT<input name="rt" maxlength="5" required></label>
      <label>RW<input name="rw" maxlength="5" required></label>
      <label>Kelurahan / Desa<input name="desa" maxlength="100" value="<?= h($isVillage ? ($user['nama_desa'] ?? '') : '') ?>" <?= $isVillage ? 'readonly' : '' ?> required></label>
      <label>Kecamatan<input name="kecamatan" maxlength="100" value="<?= h($isVillage ? ($user['kecamatan_desa'] ?? '') : '') ?>" <?= $isVillage ? 'readonly' : '' ?> required></label>
      <label>Kabupaten / Kota<input name="kabupaten_kota" maxlength="100" value="<?= h($isVillage ? ($user['kabupaten_desa'] ?? '') : '') ?>" <?= $isVillage ? 'readonly' : '' ?> required></label>
      <label>Provinsi<input name="provinsi" maxlength="100" value="<?= h($isVillage ? ($user['provinsi_desa'] ?? '') : '') ?>" <?= $isVillage ? 'readonly' : '' ?> required></label>
      <label>Kode pos (wajib)<input name="kode_pos" maxlength="5" pattern="[0-9]{5}" inputmode="numeric" required></label>
      <label class="field-wide">Alasan pengajuan<textarea name="alasan_pengajuan" rows="4" maxlength="1000" placeholder="Jelaskan kondisi atau kebutuhan yang menjadi alasan pengajuan bantuan." required></textarea></label>
    </div>
    <button class="btn primary" type="submit">Kirim permohonan <span>→</span></button>
  </form>
</section>
