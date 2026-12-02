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
        <div class="field-wide"><p id="wilayah-status" class="tiny muted-text" role="status" aria-live="polite">Menghubungkan ke layanan data wilayah Indonesia...</p><button id="wilayah-retry" class="btn secondary tiny" type="button" hidden>Coba Lagi</button></div>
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

  const apiHosts = [
    { base: 'https://wilayah.id/api', format: 'wilayah-id' },
    { base: 'https://wilayah.web.id/api', format: 'wilayah-web' }
  ];
  const province = document.getElementById('wilayah-provinsi');
  const regency = document.getElementById('wilayah-kabupaten');
  const district = document.getElementById('wilayah-kecamatan');
  const village = document.getElementById('wilayah-desa');
  const status = document.getElementById('wilayah-status');
  const retry = document.getElementById('wilayah-retry');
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

  async function fetchJson(url) {
    const controller = new AbortController();
    const timeout = window.setTimeout(function () { controller.abort(); }, 12000);
    try {
      const response = await fetch(url, {
        method: 'GET',
        mode: 'cors',
        cache: 'no-store',
        headers: { Accept: 'application/json' },
        signal: controller.signal
      });
      if (!response.ok) throw new Error('HTTP ' + response.status);
      return await response.json();
    } finally {
      window.clearTimeout(timeout);
    }
  }

  async function loadFromHost(host, level, code) {
    const paths = {
      provinces: host.format === 'wilayah-id' ? '/provinces.json' : '/provinces?limit=100&page=1',
      regencies: host.format === 'wilayah-id'
        ? '/regencies/' + encodeURIComponent(code) + '.json'
        : '/regencies/' + encodeURIComponent(code) + '?limit=100&page=1',
      districts: host.format === 'wilayah-id'
        ? '/districts/' + encodeURIComponent(code) + '.json'
        : '/districts/' + encodeURIComponent(code) + '?limit=100&page=1',
      villages: host.format === 'wilayah-id'
        ? '/villages/' + encodeURIComponent(code) + '.json'
        : '/villages/' + encodeURIComponent(code) + '?limit=100&page=1'
    };

    const first = await fetchJson(host.base + paths[level]);
    if (!first || !Array.isArray(first.data)) {
      throw new Error('Format respons API ' + host.format + ' tidak valid.');
    }

    let rows = first.data;
    if (host.format === 'wilayah-web' && Number(first.meta?.totalPages || 1) > 1) {
      const totalPages = Number(first.meta.totalPages);
      for (let page = 2; page <= totalPages; page++) {
        const separator = paths[level].includes('?') ? '&' : '?';
        const next = await fetchJson(host.base + paths[level].replace(/([?&])page=1/, '$1page=' + page));
        if (Array.isArray(next.data)) rows = rows.concat(next.data);
      }
    }
    return rows.map(function (item) {
      return { code: String(item.code), name: String(item.name) };
    });
  }

  async function loadRegions(level, code) {
    let lastError;
    for (const host of apiHosts) {
      try {
        const rows = await loadFromHost(host, level, code);
        if (rows.length) return rows;
        throw new Error('Daftar wilayah kosong.');
      } catch (error) {
        lastError = error;
        console.warn('Gagal memuat wilayah dari ' + host.base, error);
      }
    }
    throw lastError || new Error('Semua layanan wilayah tidak dapat dihubungi.');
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

  function showError(message) {
    status.textContent = message;
    retry.hidden = false;
  }

  async function loadProvinces() {
    retry.hidden = true;
    province.disabled = true;
    status.textContent = 'Memuat daftar provinsi...';
    try {
      const rows = await loadRegions('provinces');
      setOptions(province, rows, 'Pilih provinsi');
      resetBelow(0);
      status.textContent = rows.length + ' provinsi tersedia. Pilih provinsi untuk melanjutkan.';
    } catch (error) {
      console.error(error);
      province.disabled = false;
      setOptions(province, [], 'Daftar provinsi belum berhasil dimuat');
      showError('Data wilayah belum dapat dihubungi. Dropdown tetap tersedia; tekan Coba Lagi atau periksa koneksi internet.');
    }
  }

  province.addEventListener('change', async function () {
    resetBelow(0);
    const code = province.selectedOptions[0]?.dataset.code;
    if (!code) return;
    status.textContent = 'Memuat kabupaten/kota...';
    retry.hidden = true;
    try {
      const rows = await loadRegions('regencies', code);
      setOptions(regency, rows, 'Pilih kabupaten/kota');
      status.textContent = rows.length + ' kabupaten/kota tersedia.';
    } catch (error) {
      console.error(error);
      showError('Kabupaten/kota gagal dimuat. Periksa koneksi internet lalu coba pilih provinsi kembali.');
    }
  });

  regency.addEventListener('change', async function () {
    resetBelow(1);
    const code = regency.selectedOptions[0]?.dataset.code;
    if (!code) return;
    status.textContent = 'Memuat kecamatan...';
    retry.hidden = true;
    try {
      const rows = await loadRegions('districts', code);
      setOptions(district, rows, 'Pilih kecamatan');
      status.textContent = rows.length + ' kecamatan tersedia.';
    } catch (error) {
      console.error(error);
      showError('Kecamatan gagal dimuat. Periksa koneksi internet lalu coba pilih kabupaten/kota kembali.');
    }
  });

  district.addEventListener('change', async function () {
    resetBelow(2);
    const code = district.selectedOptions[0]?.dataset.code;
    if (!code) return;
    status.textContent = 'Memuat desa/kelurahan...';
    retry.hidden = true;
    try {
      const rows = await loadRegions('villages', code);
      setOptions(village, rows, 'Pilih desa/kelurahan');
      status.textContent = rows.length + ' desa/kelurahan tersedia.';
    } catch (error) {
      console.error(error);
      showError('Desa/kelurahan gagal dimuat. Periksa koneksi internet lalu coba pilih kecamatan kembali.');
    }
  });

  retry.addEventListener('click', loadProvinces);
  loadProvinces();
})();
</script>
<?php endif; ?>