<?php
$isVillage = ($user['jenis_akun'] ?? 'warga') === 'kepala_desa';
?>
<div class="backline"><a href="index.php?page=dashboard">← Kembali ke dashboard</a></div>
<section class="content-card">
  <div class="section-heading"><div>
    <p class="eyebrow">FORMULIR PENGAJUAN</p>
    <h2>Ajukan permohonan bantuan sosial</h2>
    <p><?= $isVillage ? 'Isi data warga yang diajukan. Wilayah harus sesuai dengan wilayah akun Kepala Desa.' : 'Identitas pemohon diambil dari akun kamu. Pilih alamat secara berurutan agar data wilayah terisi otomatis.' ?></p>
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
      <?php if ($isVillage): ?>
        <label>Kelurahan / Desa<input name="desa" maxlength="100" value="<?= h($user['nama_desa'] ?? '') ?>" readonly required></label>
        <label>Kecamatan<input name="kecamatan" maxlength="100" value="<?= h($user['kecamatan_desa'] ?? '') ?>" readonly required></label>
        <label>Kabupaten / Kota<input name="kabupaten_kota" maxlength="100" value="<?= h($user['kabupaten_desa'] ?? '') ?>" readonly required></label>
        <label>Provinsi<input name="provinsi" maxlength="100" value="<?= h($user['provinsi_desa'] ?? '') ?>" readonly required></label>
      <?php else: ?>
        <label>Provinsi
          <select id="wilayah-provinsi" name="provinsi" required>
            <option value="">Memuat daftar provinsi...</option>
          </select>
        </label>
        <label>Kabupaten / Kota
          <select id="wilayah-kabupaten" name="kabupaten_kota" required disabled>
            <option value="">Pilih provinsi terlebih dahulu</option>
          </select>
        </label>
        <label>Kecamatan
          <select id="wilayah-kecamatan" name="kecamatan" required disabled>
            <option value="">Pilih kabupaten/kota terlebih dahulu</option>
          </select>
        </label>
        <label>Kelurahan / Desa
          <select id="wilayah-desa" name="desa" required disabled>
            <option value="">Pilih kecamatan terlebih dahulu</option>
          </select>
        </label>
        <p id="wilayah-status" class="field-wide tiny muted-text" role="status" aria-live="polite">Menghubungkan ke layanan data wilayah Indonesia...</p>
      <?php endif; ?>
      <label>Kode pos (wajib)<input name="kode_pos" maxlength="5" pattern="[0-9]{5}" inputmode="numeric" required></label>
      <label class="field-wide">Alasan pengajuan<textarea name="alasan_pengajuan" rows="4" maxlength="1000" placeholder="Jelaskan kondisi atau kebutuhan yang menjadi alasan pengajuan bantuan." required></textarea></label>
    </div>
    <button class="btn primary" type="submit">Kirim permohonan <span>→</span></button>
  </form>
</section>

<?php if (!$isVillage): ?>
<script>
(function () {
  'use strict';

  const apiBase = 'https://wilayah.id/api';
  const province = document.getElementById('wilayah-provinsi');
  const regency = document.getElementById('wilayah-kabupaten');
  const district = document.getElementById('wilayah-kecamatan');
  const village = document.getElementById('wilayah-desa');
  const status = document.getElementById('wilayah-status');
  const selects = [province, regency, district, village];

  function setOptions(select, items, placeholder) {
    select.replaceChildren();
    const first = document.createElement('option');
    first.value = '';
    first.textContent = placeholder;
    select.appendChild(first);

    items.forEach(function (item) {
      const option = document.createElement('option');
      option.value = item.name;
      option.textContent = item.name;
      option.dataset.code = item.code;
      select.appendChild(option);
    });
    select.disabled = items.length === 0;
  }

  async function loadRegions(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error('Layanan wilayah mengembalikan HTTP ' + response.status);
    const payload = await response.json();
    if (!payload || !Array.isArray(payload.data)) {
      throw new Error('Format data wilayah tidak sesuai.');
    }
    return payload.data;
  }

  function resetBelow(level) {
    const placeholders = [
      'Pilih provinsi terlebih dahulu',
      'Pilih kabupaten/kota terlebih dahulu',
      'Pilih kecamatan terlebih dahulu'
    ];
    for (let i = level + 1; i < selects.length; i++) {
      setOptions(selects[i], [], placeholders[i - 1]);
    }
  }

  function manualFallback() {
    selects.forEach(function (select) {
      const input = document.createElement('input');
      input.type = 'text';
      input.name = select.name;
      input.id = select.id;
      input.maxLength = 100;
      input.required = true;
      input.placeholder = 'Masukkan ' + select.closest('label').childNodes[0].textContent.trim();
      select.replaceWith(input);
    });
    status.textContent = 'Layanan data wilayah sedang tidak tersedia. Silakan isi alamat secara manual.';
  }

  province.addEventListener('change', async function () {
    resetBelow(0);
    const code = province.selectedOptions[0]?.dataset.code;
    if (!code) return;
    status.textContent = 'Memuat kabupaten/kota...';
    try {
      const rows = await loadRegions(apiBase + '/regencies/' + encodeURIComponent(code) + '.json');
      setOptions(regency, rows, 'Pilih kabupaten/kota');
      status.textContent = rows.length + ' kabupaten/kota tersedia.';
    } catch (error) {
      status.textContent = 'Gagal memuat kabupaten/kota. Silakan pilih provinsi kembali atau muat ulang halaman.';
      console.error(error);
    }
  });

  regency.addEventListener('change', async function () {
    resetBelow(1);
    const code = regency.selectedOptions[0]?.dataset.code;
    if (!code) return;
    status.textContent = 'Memuat kecamatan...';
    try {
      const rows = await loadRegions(apiBase + '/districts/' + encodeURIComponent(code) + '.json');
      setOptions(district, rows, 'Pilih kecamatan');
      status.textContent = rows.length + ' kecamatan tersedia.';
    } catch (error) {
      status.textContent = 'Gagal memuat kecamatan. Periksa koneksi internet lalu coba lagi.';
      console.error(error);
    }
  });

  district.addEventListener('change', async function () {
    resetBelow(2);
    const code = district.selectedOptions[0]?.dataset.code;
    if (!code) return;
    status.textContent = 'Memuat desa/kelurahan...';
    try {
      const rows = await loadRegions(apiBase + '/villages/' + encodeURIComponent(code) + '.json');
      setOptions(village, rows, 'Pilih desa/kelurahan');
      status.textContent = rows.length + ' desa/kelurahan tersedia.';
    } catch (error) {
      status.textContent = 'Gagal memuat desa/kelurahan. Periksa koneksi internet lalu coba lagi.';
      console.error(error);
    }
  });

  loadRegions(apiBase + '/provinces.json')
    .then(function (rows) {
      setOptions(province, rows, 'Pilih provinsi');
      status.textContent = 'Pilih provinsi, kabupaten/kota, kecamatan, lalu desa/kelurahan.';
    })
    .catch(function (error) {
      console.error(error);
      manualFallback();
    });
})();
</script>
<?php endif; ?>
