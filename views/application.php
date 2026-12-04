<?php
$isVillage = ($user['jenis_akun'] ?? 'warga') === 'kepala_desa';
?>
<div class="application-page">
  <div class="application-topline">
    <a class="application-back" href="index.php?page=dashboard"><span aria-hidden="true">←</span> Kembali ke dashboard</a>
    <span class="application-step">FORMULIR PENGAJUAN</span>
  </div>

  <section class="application-intro">
    <div class="application-intro-copy">
      <span class="application-kicker"><?= $isVillage ? 'PENGAJUAN MELALUI DESA' : 'PENGAJUAN MANDIRI' ?></span>
      <h1>Ajukan bantuan sosial dengan mudah.</h1>
      <p><?= $isVillage ? 'Lengkapi identitas warga yang diajukan. Wilayah pengajuan mengikuti wilayah akun Kepala Desa.' : 'Isi informasi diri, alamat, dan alasan pengajuan dengan benar agar proses verifikasi berjalan lancar.' ?></p>
    </div>
    <div class="application-intro-mark" aria-hidden="true">
      <span class="application-mark-icon">＋</span>
      <span>Pengajuan<br><strong>Bantuan Sosial</strong></span>
    </div>
  </section>

  <form method="post" enctype="multipart/form-data" class="application-form application-form-modern">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="create_application">

    <section class="application-form-section">
      <div class="application-section-heading">
        <span class="application-section-number">01</span>
        <div><h2>Identitas pemohon</h2><p>Masukkan data orang yang mengajukan atau menerima bantuan.</p></div>
      </div>
      <div class="application-fields">
        <label>Nama lengkap pemohon / warga penerima bantuan
          <input name="nama_pemohon" maxlength="100" value="<?= h($isVillage ? '' : $user['nama']) ?>" <?= $isVillage ? '' : 'readonly' ?> required placeholder="Masukkan nama lengkap">
        </label>
        <label>NIK pemohon <span class="application-hint-inline">16 angka</span>
          <input name="nik_pemohon" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" value="<?= h($isVillage ? '' : ($user['nik'] ?? '')) ?>" <?= (!$isVillage && !empty($user['nik'])) ? 'readonly' : '' ?> required placeholder="Masukkan 16 digit NIK">
        </label>
      </div>
    </section>

    <section class="application-form-section">
      <div class="application-section-heading">
        <span class="application-section-number">02</span>
        <div><h2>Alamat tempat tinggal</h2><p>Isi alamat sesuai domisili pemohon saat ini.</p></div>
      </div>
      <div class="application-fields">
        <label class="application-field-wide">Alamat rumah
          <textarea name="alamat_jalan" rows="2" maxlength="200" required placeholder="Nama jalan, nomor rumah, dusun, atau patokan alamat"></textarea>
        </label>
        <label>RT<input name="rt" maxlength="5" required placeholder="Contoh: 001"></label>
        <label>RW<input name="rw" maxlength="5" required placeholder="Contoh: 002"></label>
        <div class="application-region-panel application-field-wide">
          <div class="application-region-panel-head">
            <div><strong>Wilayah administrasi</strong><small><?= $isVillage ? 'Wilayah mengikuti data akun Kepala Desa yang terdaftar.' : 'Pilih wilayah secara berurutan dari provinsi hingga desa/kelurahan.' ?></small></div>
            <span class="application-region-tag"><?= $isVillage ? 'Otomatis' : '4 tingkat wilayah' ?></span>
          </div>
          <?php if ($isVillage): ?>
            <div class="application-region-grid">
              <label>Provinsi<input name="provinsi" maxlength="100" value="<?= h($user['provinsi_desa'] ?? '') ?>" readonly required></label>
              <label>Kabupaten / Kota<input name="kabupaten_kota" maxlength="100" value="<?= h($user['kabupaten_desa'] ?? '') ?>" readonly required></label>
              <label>Kecamatan<input name="kecamatan" maxlength="100" value="<?= h($user['kecamatan_desa'] ?? '') ?>" readonly required></label>
              <label>Kelurahan / Desa<input name="desa" maxlength="100" value="<?= h($user['nama_desa'] ?? '') ?>" readonly required></label>
            </div>
          <?php else: ?>
            <div class="application-region-grid">
              <label><span>01 · Provinsi</span><select id="wilayah-provinsi" name="provinsi" required><option value="">Memuat daftar provinsi...</option></select></label>
              <label><span>02 · Kabupaten / Kota</span><select id="wilayah-kabupaten" name="kabupaten_kota" required disabled><option value="">Pilih provinsi terlebih dahulu</option></select></label>
              <label><span>03 · Kecamatan</span><select id="wilayah-kecamatan" name="kecamatan" required disabled><option value="">Pilih kabupaten/kota terlebih dahulu</option></select></label>
              <label><span>04 · Kelurahan / Desa</span><select id="wilayah-desa" name="desa" required disabled><option value="">Pilih kecamatan terlebih dahulu</option></select></label>
            </div>
            <div class="application-region-status"><span class="application-region-status-dot"></span><p id="wilayah-status" role="status" aria-live="polite">Menghubungkan ke layanan data wilayah Indonesia...</p><button id="wilayah-retry" class="btn secondary tiny" type="button" hidden>Coba Lagi</button></div>
          <?php endif; ?>


        </div>
        <label>Kode pos <span class="application-hint-inline">otomatis dari desa/kelurahan</span><input id="application-postal-code" name="kode_pos" maxlength="5" pattern="[0-9]{5}" inputmode="numeric" readonly required placeholder="Pilih desa/kelurahan terlebih dahulu"><small id="postal-code-status" class="application-postal-status" role="status" aria-live="polite">Kode pos akan terisi setelah desa/kelurahan dipilih.</small></label>
      </div>
    </section>

    <section class="application-form-section">
      <div class="application-section-heading">
        <span class="application-section-number">03</span>
        <div><h2>Alasan pengajuan</h2><p>Ceritakan kondisi atau kebutuhan yang menjadi dasar pengajuan bantuan.</p></div>
      </div>
      <label class="application-field-block">Alasan pengajuan
        <textarea name="alasan_pengajuan" rows="4" maxlength="1000" placeholder="Jelaskan kondisi ekonomi, kebutuhan, atau situasi yang relevan..." required></textarea>
      </label>
    </section>

    <section class="application-form-section">
      <div class="application-section-heading">
        <span class="application-section-number">04</span>
        <div><h2>Dokumen pendukung</h2><p>Unggah dokumen untuk membantu proses pemeriksaan permohonan.</p></div>
      </div>
      <label class="application-upload" for="application-documents">
        <span class="application-upload-icon" aria-hidden="true">↑</span>
        <span class="application-upload-copy"><strong>Pilih dokumen persyaratan</strong><small><?= $isVillage ? 'Unggah berkas milik warga yang diajukan melalui akun Kepala Desa.' : 'Unggah berkas persyaratan untuk pengajuan mandiri.' ?></small><span class="application-upload-action">Klik untuk memilih berkas</span></span>
        <input id="application-documents" type="file" name="dokumen_pendukung[]" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple required>
      </label>
      <div id="application-file-list" class="application-file-list" aria-live="polite"><span>Belum ada dokumen yang dipilih.</span></div>
      <p class="application-upload-note">Format PDF, JPG, atau PNG · Minimal 1 dan maksimal 5 file · Maksimal 5 MB untuk setiap file.</p>
      <p id="application-file-error" class="application-file-error" role="alert" hidden></p>
    </section>

    <div class="application-submit-row">
      <p>Pastikan seluruh data sudah benar sebelum mengirim permohonan.</p>
      <button class="btn primary application-submit" type="submit">Kirim permohonan <span aria-hidden="true">→</span></button>
    </div>
  </form>
</div>

<script>
(function () {
  'use strict';
  const input = document.getElementById('application-documents');
  const list = document.getElementById('application-file-list');
  const error = document.getElementById('application-file-error');
  if (!input || !list || !error) return;

  input.addEventListener('change', function () {
    const files = Array.from(input.files || []);
    const invalidSize = files.some(file => file.size > 5 * 1024 * 1024);
    if (files.length > 5 || invalidSize) {
      error.hidden = false;
      error.textContent = files.length > 5
        ? 'Maksimal 5 dokumen yang dapat dipilih.'
        : 'Ada berkas yang ukurannya melebihi 5 MB.';
      input.value = '';
      list.textContent = 'Belum ada dokumen yang dipilih.';
      return;
    }

    error.hidden = true;
    error.textContent = '';
    list.replaceChildren();
    if (!files.length) {
      list.textContent = 'Belum ada dokumen yang dipilih.';
      return;
    }
    files.forEach(function (file) {
      const item = document.createElement('div');
      item.className = 'application-file-item';
      const name = document.createElement('strong');
      name.textContent = file.name;
      const size = document.createElement('small');
      size.textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
      item.append(name, size);
      list.appendChild(item);
    });
  });
})();
</script>

<?php if (!$isVillage): ?>
<script>
(function () {
  'use strict';

  const proxyUrl = 'api/wilayah.php';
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

  async function loadRegions(level, code) {
    const params = new URLSearchParams({ level: level });
    if (code) params.set('code', code);
    const controller = new AbortController();
    const timeout = window.setTimeout(function () { controller.abort(); }, 25000);
    try {
      const response = await fetch(proxyUrl + '?' + params.toString(), {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' },
        signal: controller.signal
      });
      const payload = await response.json();
      if (!response.ok || !payload || !Array.isArray(payload.data)) {
        throw new Error(payload?.error || ('HTTP ' + response.status));
      }
      return payload.data.map(function (item) {
        return { code: String(item.code), name: String(item.name) };
      });
    } finally {
      window.clearTimeout(timeout);
    }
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
      setOptions(province, [], 'Data provinsi gagal dimuat — tekan Coba Lagi');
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

  const postalInput = document.getElementById('application-postal-code');
  const postalStatus = document.getElementById('postal-code-status');
  let postalRequestId = 0;

  async function loadPostalCode(villageCode) {
    const requestId = ++postalRequestId;
    postalInput.value = '';
    postalInput.readOnly = true;
    postalInput.placeholder = 'Memuat kode pos...';
    postalStatus.textContent = 'Mencari kode pos berdasarkan desa/kelurahan...';
    try {
      const params = new URLSearchParams({ level: 'postal_code', code: villageCode });
      const response = await fetch(proxyUrl + '?' + params.toString(), {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' }
      });
      const payload = await response.json();
      const value = String(payload?.data?.kode_pos || '');
      if (requestId !== postalRequestId) return;
      if (!response.ok || !/^[0-9]{5}$/.test(value)) {
        throw new Error(payload?.error || 'Kode pos belum tersedia untuk wilayah ini.');
      }
      postalInput.value = value;
      postalInput.placeholder = 'Kode pos terisi otomatis';
      postalStatus.textContent = 'Kode pos berhasil ditemukan dari data desa/kelurahan.';
    } catch (error) {
      if (requestId !== postalRequestId) return;
      console.error(error);
      postalInput.value = '';
      postalInput.readOnly = false;
      postalInput.placeholder = 'Isi manual 5 angka';
      postalStatus.textContent = 'Kode pos otomatis belum tersedia. Kamu dapat mengisi kode pos secara manual.';
    }
  }

  village.addEventListener('change', function () {
    const selectedCode = village.selectedOptions[0]?.dataset.code;
    if (selectedCode) loadPostalCode(selectedCode);
    else {
      postalRequestId++;
      postalInput.value = '';
      postalInput.readOnly = true;
      postalInput.placeholder = 'Pilih desa/kelurahan terlebih dahulu';
      postalStatus.textContent = 'Kode pos akan terisi setelah desa/kelurahan dipilih.';
    }
  });

  district.addEventListener('change', async function () {
    resetBelow(2);
    postalRequestId++;
    postalInput.value = '';
    postalInput.readOnly = true;
    postalInput.placeholder = 'Pilih desa/kelurahan terlebih dahulu';
    postalStatus.textContent = 'Kode pos akan terisi setelah desa/kelurahan dipilih.';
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
<?php else: ?>
<script>
(function () {
  const postalInput = document.getElementById('application-postal-code');
  const postalStatus = document.getElementById('postal-code-status');
  const params = new URLSearchParams({
    level: 'postal_code_by_name',
    province: <?= json_encode((string)($user['provinsi_desa'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
    regency: <?= json_encode((string)($user['kabupaten_desa'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
    district: <?= json_encode((string)($user['kecamatan_desa'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
    village: <?= json_encode((string)($user['nama_desa'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
  });
  fetch('api/wilayah.php?' + params.toString(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
    .then(function (response) { return response.json().then(function (payload) { if (!response.ok) throw new Error(payload.error || 'Kode pos tidak ditemukan.'); return payload; }); })
    .then(function (payload) {
      const value = String(payload?.data?.kode_pos || '');
      if (!/^[0-9]{5}$/.test(value)) throw new Error('Kode pos tidak tersedia.');
      postalInput.value = value;
      postalStatus.textContent = 'Kode pos otomatis sesuai alamat desa pada akun Kepala Desa.';
    })
    .catch(function (error) {
      console.error(error);
      postalInput.value = '';
      postalInput.readOnly = false;
      postalInput.placeholder = 'Isi manual 5 angka';
      postalStatus.textContent = 'Kode pos otomatis belum tersedia. Kamu dapat mengisi kode pos secara manual.';
    });
})();
</script>
<?php endif; ?>