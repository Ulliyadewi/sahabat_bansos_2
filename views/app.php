<?php if (isset($databaseError)): ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Koneksi Database</title>
  <link rel="stylesheet" href="assets/css/error.css">
</head>
<body class="database-error">
  <h1>Database belum terhubung</h1>
  <p>Pastikan Apache dan MySQL sudah menyala di XAMPP, lalu import file <b>database/db_sahabat_bansos.sql</b> melalui phpMyAdmin.</p>
  <p>Jika database atau password MySQL berbeda, sesuaikan <code>config.php</code>.</p>
  <p class="database-error-detail">Detail: <?= htmlspecialchars($databaseError->getMessage(), ENT_QUOTES, 'UTF-8') ?></p>
</body>
</html>
<?php else: ?>
<?php
/** layout/head.php — <head> dan pemuatan CSS. Urutan CSS penting (responsive harus terakhir). */
$cssFiles = ['base', 'buttons', 'forms', 'login', 'landing', 'layout', 'dashboard', 'tables', 'components', 'survey', 'review', 'rules', 'theme', 'responsive'];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sahabat Bansos</title>
<link rel="stylesheet" href="assets/style.css">
<?php foreach ($cssFiles as $css): ?>
<link rel="stylesheet" href="assets/css/<?= h($css) ?>.css">
<?php endforeach; ?>
<link rel="stylesheet" href="assets/updates.css">
</head>
<body>
<?php if (!$user): ?>
<?php if ($page === 'welcome'): ?>
<?php /** welcome.php — landing page publik dan pencarian status permohonan. */ ?>
<main class="landing-page">
  <nav class="landing-nav">
    <a class="brand" href="index.php"><img class="brand-logo" src="assets/img/logo-sahabat-bansos.svg" alt=""><span>Sahabat Bansos</span></a>
    <div class="landing-nav-links">
      <a href="#tentang">Tentang</a>
      <a href="#layanan">Layanan</a>
      <a href="#panduan">Panduan</a>
      <a href="#alur">Alur</a>
      <a href="#kategori">Kategori</a>
      <a href="#faq">FAQ</a>
      <a class="btn secondary tiny" href="index.php?page=login">Masuk</a>
      <a class="btn primary tiny" href="index.php?page=register">Daftar Sekarang</a>
    </div>
  </nav>

  <section class="landing-hero">
    <div class="landing-hero-copy">
      <p class="eyebrow">SISTEM INFORMASI BANTUAN SOSIAL</p>
      <h1>Sahabat Bansos<br><em>Pendataan Lebih Terarah, Pelayanan Sosial Lebih Transparan.</em></h1>
      <p class="intro-copy">Sahabat Bansos membantu proses pengajuan, pendataan kondisi rumah tangga, survei lapangan, dan analisis tingkat kerentanan masyarakat secara terintegrasi.</p>
      <div class="landing-actions">
        <a class="btn primary" href="index.php?page=register">Ajukan Permohonan <span>→</span></a>
        <a class="btn secondary" href="#tentang">Pelajari Selengkapnya</a>
      </div>
    </div>
    <div class="hero-illustration" aria-hidden="true">
      <img class="hero-photo" src="assets/img/banner-bantuan.jpg" alt="Ilustrasi penyaluran bantuan sosial">
      <div class="hero-note note-one">✓ Data aman dan tercatat</div>
      <div class="hero-note note-two">Pantau proses kapan saja</div>
    </div>
  </section>



  <section class="landing-section status-section" id="status">
    <div class="section-heading landing-heading">
      <div>
        <p class="eyebrow">LACAK PERMOHONAN</p>
        <h2>Cek status pengajuan</h2>
      </div>
      <p class="muted-text">Masukkan kode pengajuan yang kamu terima setelah mengirim permohonan.</p>
    </div>
    <form class="status-search" method="get" action="index.php#status">
      <input type="hidden" name="page" value="welcome">
      <label for="kode_pengajuan">Kode pengajuan</label>
      <div class="status-input-row">
        <input id="kode_pengajuan" name="kode_pengajuan" type="search" value="<?= h($statusCode) ?>" placeholder="Contoh: SB-20261104-000001" maxlength="30" autocomplete="off" spellcheck="false" required>
        <button class="btn primary" type="submit">Cari status</button>
      </div>
    </form>
    <?php if ($statusCode !== '' && $statusResult): ?>
      <div class="status-result">
        <div><small>KODE PENGAJUAN</small><strong><?= h($statusResult['kode_pengajuan'] ?: application_code((int)$statusResult['id_permohonan'], $statusResult['tanggal_pengajuan'])) ?></strong></div>
        <div><small>PEMOHON</small><strong><?= h($statusResult['nama_pemohon'] ?: $statusResult['nama_akun_pemohon']) ?></strong></div>
        <div><small>STATUS TERKINI</small><span class="status-badge <?= h(status_class($statusResult['status'])) ?>"><?= h(status_label($statusResult['status'])) ?></span></div>
        <?php if ($statusResult['status'] === 'ditolak' && !empty($statusResult['alasan_penolakan'])): ?>
          <p class="status-reason"><strong>Catatan:</strong> <?= nl2br(h($statusResult['alasan_penolakan'])) ?></p>
        <?php endif; ?>
      </div>
    <?php elseif ($statusNotFound): ?>
      <div class="alert warning">Kode pengajuan tidak ditemukan. Periksa kembali format kode, misalnya <strong>SB-20261104-000001</strong>.</div>
    <?php endif; ?>
  </section>



  <section class="landing-section" id="tentang">
    <div class="landing-heading"><p class="eyebrow">TENTANG KAMI</p><h2>Mengenal Lebih Dekat Sahabat Bansos</h2><p>Teknologi Informasi untuk Mendukung Pengelolaan Bantuan Sosial.</p></div>
    <p>Sahabat Bansos merupakan platform digital untuk mengelola permohonan bantuan sosial melalui pendataan dan analisis kondisi sosial ekonomi masyarakat. Dengan metode Forward Chaining, data hasil survei diolah menjadi fakta dan kesimpulan berdasarkan aturan yang telah ditentukan sebagai bahan pertimbangan Admin/Pakar.</p>
    <div class="landing-cards"><article class="landing-card"><h3>Visi</h3><p>Mendukung pengelolaan bantuan sosial yang lebih terstruktur, transparan, dan berbasis data.</p></article><article class="landing-card"><h3>Misi</h3><p>Mempermudah pengajuan, mendukung survei sistematis, dan meningkatkan keterlacakan hasil pemeriksaan.</p></article></div>
  </section>



  <section class="landing-section" id="layanan">
    <div class="landing-heading centered">
      <p class="eyebrow">LAYANAN KAMI</p>
      <h2>Semua informasi dalam satu portal</h2>
    </div>
    <div class="landing-cards">
      <article class="landing-card"><span class="feature-icon">01</span><h3>Pengajuan bantuan</h3><p>Isi data pemohon dan alamat secara lengkap untuk mengirim permohonan bantuan sosial.</p></article>
      <article class="landing-card"><span class="feature-icon">02</span><h3>Verifikasi bertahap</h3><p>Permohonan diperiksa dan disurvei oleh petugas sesuai alur layanan yang tersedia.</p></article>
      <article class="landing-card"><span class="feature-icon">03</span><h3>Pantau status</h3><p>Gunakan kode pengajuan untuk mengetahui perkembangan permohonan tanpa harus datang langsung.</p></article>
    </div>
  </section>

  <section class="landing-section guide-section" id="panduan">
    <div class="landing-heading">
      <p class="eyebrow">PANDUAN PENGGUNAAN</p>
      <h2>Empat langkah sederhana</h2>
    </div>
    <ol class="guide-list">
      <li><strong>Buat akun masyarakat</strong><span>Daftar menggunakan identitas akun yang valid.</span></li>
      <li><strong>Lengkapi permohonan</strong><span>Masukkan nama pemohon dan alamat secara lengkap.</span></li>
      <li><strong>Simpan kode pengajuan</strong><span>Gunakan kode ini untuk melacak status permohonan.</span></li>
      <li><strong>Tunggu proses verifikasi</strong><span>Ikuti informasi terbaru sampai hasil tersedia.</span></li>
    </ol>
  </section>

  <section class="landing-section" id="alur">
    <div class="landing-heading"><p class="eyebrow">ALUR PENGAJUAN</p><h2>Bagaimana Proses Pengajuan Bantuan Sosial?</h2></div>
    <ol class="guide-list"><li><strong>Registrasi dan Pengajuan</strong><span>Lengkapi identitas dan informasi kondisi rumah tangga.</span></li><li><strong>Pemeriksaan Administrasi</strong><span>Admin memeriksa kelengkapan dan kesesuaian permohonan.</span></li><li><strong>Survei Lapangan</strong><span>Petugas memeriksa kondisi rumah tangga secara langsung.</span></li><li><strong>Analisis dan Verifikasi</strong><span>Forward Chaining menghasilkan kesimpulan dan estimasi prioritas.</span></li></ol>
  </section>

  <section class="landing-section" id="kategori">
    <div class="landing-heading centered"><p class="eyebrow">KATEGORI PENILAIAN</p><h2>10 Aspek Penilaian Kondisi Rumah Tangga</h2></div>
    <div class="landing-cards"><?php foreach (['K01 Kondisi tempat tinggal','K02 Sumber air minum','K03 Energi memasak','K04 Kepemilikan aset','K05 Daya listrik','K06 Komposisi keluarga','K07 Pendidikan keluarga','K08 Pekerjaan dan pendapatan','K09 Kondisi kesehatan','K10 Kondisi disabilitas'] as $category): ?><article class="landing-card"><h3><?= h($category) ?></h3><p>Menjadi dasar pendataan dan analisis kondisi rumah tangga melalui survei lapangan.</p></article><?php endforeach; ?></div>
  </section>

  <section class="landing-section faq-section" id="faq">
    <div class="landing-heading centered">
      <p class="eyebrow">BANTUAN</p>
      <h2>Pertanyaan yang sering ditanyakan</h2>
    </div>
    <div class="faq-list">
      <details><summary>Bagaimana cara mengajukan bantuan?</summary><p>Daftar atau masuk ke akun masyarakat, lalu pilih menu pengajuan dan lengkapi formulir yang tersedia.</p></details>
      <details><summary>Di mana saya mendapatkan kode pengajuan?</summary><p>Kode pengajuan ditampilkan setelah permohonan berhasil dikirim. Simpan kode tersebut untuk pengecekan status.</p></details>
      <details><summary>Berapa lama proses verifikasi?</summary><p>Waktu proses dapat berbeda sesuai kelengkapan data dan antrean survei. Pantau status secara berkala melalui portal.</p></details>
    </div>
  </section>

  <footer class="landing-footer">
    <div><strong>Sahabat Bansos</strong><p>Layanan informasi dan pengajuan bantuan sosial.</p></div>
    <div><strong>Informasi kontak</strong><p>Email: layanan@sahabatbansos.local<br>Telepon: (024) 123-4567<br>Senin–Jumat, 08.00–16.00 WIB</p></div>
  </footer>

<script>
(function () {
  const nav = document.querySelector('.landing-nav');
  if (!nav) return;
  const links = Array.from(nav.querySelectorAll('.landing-nav-links a[href^="#"]'));
  const sections = links.map(link => document.querySelector(link.getAttribute('href'))).filter(Boolean);
  if (!('IntersectionObserver' in window)) return;
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      links.forEach(link => {
        const active = link.getAttribute('href') === '#' + entry.target.id;
        link.classList.toggle('active', active);
        if (active) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
      });
    });
  }, { rootMargin: '-24% 0px -62% 0px', threshold: 0 });
  sections.forEach(section => observer.observe(section));
})();
</script>
</main>

<?php elseif ($page === 'login' || $page === 'register'): ?>
<?php /** login.php — halaman login. */ ?>
<div class="login-shell">
  <header class="auth-brand" aria-label="Sahabat Bansos">
    <a class="auth-brand-link" href="index.php">
      <img src="assets/img/logo-sahabat-bansos.svg" alt="Logo Sahabat Bansos">
      <span>Sahabat Bansos</span>
    </a>
    <p>Portal layanan pengajuan dan pemantauan bantuan sosial.</p>
  </header>
  <section class="auth-panel" aria-labelledby="auth-title">
    <header class="auth-heading">
      <p class="eyebrow"><?= $page === 'register' ? 'PENDAFTARAN AKUN' : 'SELAMAT DATANG' ?></p>
      <h2 id="auth-title"><?= $page === 'register' ? 'Buat akun Sahabat Bansos' : 'Masuk ke akun Sahabat Bansos' ?></h2>
      <p class="muted-text"><?= $page === 'register' ? 'Lengkapi data berikut untuk membuat akun.' : 'Masuk untuk mengajukan dan memantau permohonan bantuan.' ?></p>
    </header>
    <div class="login-card">
    <nav class="auth-switch" aria-label="Pilihan autentikasi">
      <a href="index.php?page=login" class="<?= $page === 'login' ? 'active' : '' ?>" <?= $page === 'login' ? 'aria-current="page"' : '' ?>>Masuk</a>
      <a href="index.php?page=register" class="<?= $page === 'register' ? 'active' : '' ?>" <?= $page === 'register' ? 'aria-current="page"' : '' ?>>Daftar</a>
      <span class="auth-switch-indicator <?= $page === 'register' ? 'to-register' : '' ?>" aria-hidden="true"></span>
    </nav>
    <?php if ($flash): ?><div class="alert <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
    <?php if ($loginError): ?><div class="alert danger"><?= h($loginError) ?></div><?php endif; ?>

    <?php if ($page === 'register'): ?>
      <form method="post" enctype="multipart/form-data" action="index.php?page=register" class="stack register-form">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="register">
        <label>Nama lengkap pemilik akun<input name="nama_akun" maxlength="100" autocomplete="name" required placeholder="Nama lengkap"></label>
        <label>NIK (16 angka)<input name="nik" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" autocomplete="off" required placeholder="Masukkan 16 digit NIK"></label>
        <label>Jenis akun
          <select name="jenis_akun" id="jenis-akun" required>
            <option value="warga">Masyarakat (pengajuan mandiri)</option>
            <option value="kepala_desa">Kepala desa (pengajuan melalui desa)</option>
          </select>
        </label>
        <div id="data-desa" hidden>
          <p class="tiny muted-text">Pilih wilayah secara berurutan. Data berikut akan diperiksa Admin sebelum akun Kepala Desa dapat digunakan.</p>
          <label>Provinsi
            <select id="reg-provinsi" name="provinsi_desa"><option value="">Memuat daftar provinsi...</option></select>
          </label>
          <label>Kabupaten / kota
            <select id="reg-kabupaten" name="kabupaten_desa" disabled><option value="">Pilih provinsi terlebih dahulu</option></select>
          </label>
          <label>Kecamatan
            <select id="reg-kecamatan" name="kecamatan_desa" disabled><option value="">Pilih kabupaten/kota terlebih dahulu</option></select>
          </label>
          <label>Nama desa / kelurahan
            <select id="reg-desa" name="nama_desa" disabled><option value="">Pilih kecamatan terlebih dahulu</option></select>
          </label>
          <p id="reg-wilayah-status" class="tiny muted-text" role="status" aria-live="polite">Data wilayah akan dimuat saat memilih akun Kepala Desa.</p>
          <label class="field-wide">Nomor identitas / SK kepala desa<input name="nomor_identitas_desa" maxlength="100" placeholder="Nomor SK atau identitas jabatan"></label>
          <label>Dokumen identitas / SK Kepala Desa (PDF/JPG/PNG, maksimal 5 file, 5 MB per file)<input type="file" name="dokumen_kepala_desa[]" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple></label>
        </div>
        <label>Username<input name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.-]+" autocomplete="username" required placeholder="Buat username"></label>
        <label>Password
          <div class="password-field">
            <input
              id="register-password"
              name="password"
              type="password"
              minlength="8"
              autocomplete="new-password"
              required
              placeholder="Minimal 8 karakter"
            >
            <button
              class="password-toggle"
              type="button"
              data-password-target="register-password"
              aria-label="Tampilkan password"
              aria-pressed="false"
            >
              <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
              <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true">
                <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/>
              </svg>
            </button>
          </div>
        </label>

        <label>Ulangi password
          <div class="password-field">
            <input
              id="register-password-confirm"
              name="password_confirm"
              type="password"
              minlength="8"
              autocomplete="new-password"
              required
              placeholder="Ulangi password"
            >
            <button
              class="password-toggle"
              type="button"
              data-password-target="register-password-confirm"
              aria-label="Tampilkan password"
              aria-pressed="false"
            >
              <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
              <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true">
                <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/>
              </svg>
            </button>
          </div>
        </label>
        <button class="btn primary full" type="submit">Buat akun <span>→</span></button>
      </form>
      <script>
        (function(){
          const select=document.getElementById('jenis-akun');
          const box=document.getElementById('data-desa');
          const fields=box.querySelectorAll('input,select');
          const province=document.getElementById('reg-provinsi');
          const regency=document.getElementById('reg-kabupaten');
          const district=document.getElementById('reg-kecamatan');
          const village=document.getElementById('reg-desa');
          const status=document.getElementById('reg-wilayah-status');
          const selects=[province,regency,district,village];
          let loaded=false;
          function sync(){
            const head=select.value==='kepala_desa';
            box.hidden=!head;
            fields.forEach(el=>el.required=head && el.name!=='nomor_identitas_desa');
            if(head&&!loaded)loadProvinces();
          }
          function fill(el,rows,label){
            el.replaceChildren(new Option(label,''));
            rows.forEach(row=>{const opt=new Option(row.name,row.name);opt.dataset.code=row.code;el.add(opt);});
            el.disabled=rows.length===0;
          }
          async function load(level,code){
            const params=new URLSearchParams({level});
            if(code)params.set('code',code);
            const response=await fetch('api/wilayah.php?'+params.toString(),{headers:{Accept:'application/json'},cache:'no-store'});
            const payload=await response.json();
            if(!response.ok||!Array.isArray(payload.data))throw new Error(payload.error||('HTTP '+response.status));
            return payload.data.map(row=>({code:String(row.code),name:String(row.name)}));
          }
          function reset(from){
            const labels=['Pilih provinsi terlebih dahulu','Pilih kabupaten/kota terlebih dahulu','Pilih kecamatan terlebih dahulu'];
            for(let i=from+1;i<selects.length;i++)fill(selects[i],[],labels[i-1]);
          }
          async function loadProvinces(){
            loaded=true;province.disabled=true;status.textContent='Memuat daftar provinsi...';
            try{const rows=await load('provinces');fill(province,rows,'Pilih provinsi');reset(0);status.textContent=rows.length+' provinsi tersedia.';}
            catch(error){console.error('Wilayah API:',error);province.disabled=false;fill(province,[],'Gagal memuat provinsi');status.textContent='Data wilayah gagal dimuat: '+error.message;loaded=false;}
          }
          province.addEventListener('change',async()=>{reset(0);const code=province.selectedOptions[0]?.dataset.code;if(!code)return;status.textContent='Memuat kabupaten/kota...';try{const rows=await load('regencies',code);fill(regency,rows,'Pilih kabupaten/kota');status.textContent=rows.length+' kabupaten/kota tersedia.';}catch(error){status.textContent='Kabupaten/kota gagal dimuat: '+error.message;}});
          regency.addEventListener('change',async()=>{reset(1);const code=regency.selectedOptions[0]?.dataset.code;if(!code)return;status.textContent='Memuat kecamatan...';try{const rows=await load('districts',code);fill(district,rows,'Pilih kecamatan');status.textContent=rows.length+' kecamatan tersedia.';}catch(error){status.textContent='Kecamatan gagal dimuat: '+error.message;}});
          district.addEventListener('change',async()=>{reset(2);const code=district.selectedOptions[0]?.dataset.code;if(!code)return;status.textContent='Memuat desa/kelurahan...';try{const rows=await load('villages',code);fill(village,rows,'Pilih desa/kelurahan');status.textContent=rows.length+' desa/kelurahan tersedia.';}catch(error){status.textContent='Desa/kelurahan gagal dimuat: '+error.message;}});
          select.addEventListener('change',sync);sync();
        })();
      </script>
      <script>
        document.querySelectorAll('.password-toggle').forEach(function(button){
          button.addEventListener('click',function(){
            const input=document.getElementById(button.dataset.passwordTarget);
            if(!input)return;
            const visible=input.type==='password';
            input.type=visible?'text':'password';
            button.classList.toggle('is-visible',visible);
            button.setAttribute('aria-label',visible?'Sembunyikan password':'Tampilkan password');
            button.setAttribute('aria-pressed',visible?'true':'false');
          });
        });
      </script>
      <p class="tiny muted-text"><a href="index.php?page=login">Sudah punya akun? Masuk</a></p>

    <?php else: ?>
      <form method="post" action="index.php?page=login" class="stack">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="login">
        <label>Username<input name="username" autocomplete="username" required placeholder="Masukkan username"></label>
        <label>Password
          <div class="password-field login-password-field">
            <input
              id="login-password"
              name="password"
              type="password"
              autocomplete="current-password"
              required
              placeholder="Masukkan password"
            >
            <button
              class="password-toggle login-password-toggle"
              type="button"
              data-password-target="login-password"
              aria-label="Tampilkan password"
              aria-pressed="false"
            >
              <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
              <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true">
                <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/>
              </svg>
            </button>
          </div>
        </label>
        <button class="btn primary full" type="submit">Masuk <span>→</span></button>
      </form>

      <script>
        (function () {
          const button = document.querySelector('.login-password-toggle');
          if (!button) return;

          button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.passwordTarget);
            if (!input) return;

            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.classList.toggle('is-visible', visible);
            button.setAttribute(
              'aria-label',
              visible ? 'Sembunyikan password' : 'Tampilkan password'
            );
            button.setAttribute('aria-pressed', visible ? 'true' : 'false');
          });
        })();
      </script>
      <p class="tiny muted-text"><a href="index.php?page=register">Belum punya akun? Daftar di sini</a></p>
    <?php endif; ?>
    </div>
  </section>
</div>

<?php endif; ?>
<?php else: ?>
<?php
/** layout/app_start.php — kerangka setelah login: sidebar, topbar, dan pesan flash/error. */
?>
<div class="app-shell">
  <aside class="sidebar">
    <a class="brand" href="index.php"><img class="brand-logo" src="assets/img/logo-sahabat-bansos.svg" alt=""><span>Sahabat Bansos</span></a>
    <div class="side-caption">MENU UTAMA</div>
    <nav>
      <a class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard"><span>▦</span> Dashboard</a>
      <a class="nav-link <?= $page === 'history' ? 'active' : '' ?>" href="index.php?page=history"><span>◷</span> Riwayat Pengajuan</a>
      <?php if ($user['role'] === 'petugas'): ?>
        <a class="nav-link <?= $page === 'survey' ? 'active' : '' ?>" href="index.php?page=dashboard#survei"><span>⌕</span> Tugas Survei</a>
      <?php endif; ?>
      <?php if ($user['role'] === 'admin_pakar'): ?>
        <a class="nav-link <?= $page === 'officers' ? 'active' : '' ?>" href="index.php?page=officers"><span>♙</span> Manajemen Petugas</a>
        <a class="nav-link <?= $page === 'village_history' ? 'active' : '' ?>" href="index.php?page=village_history"><span>▤</span> Riwayat Akun Kepala Desa</a>
        <a class="nav-link <?= $page === 'rules' ? 'active' : '' ?>" href="index.php?page=rules"><span>⌘</span> Basis Aturan Pakar</a>
      <?php endif; ?>
    </nav>
    <div class="sidebar-bottom">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="logout">
        <button class="nav-link logout" type="submit"><span>↪</span> Keluar</button>
      </form>
    </div>
  </aside>

  <main class="main-area">
    <?php
    $displayRoleName = ($user['role'] === 'masyarakat' && ($user['jenis_akun'] ?? 'warga') === 'kepala_desa')
        ? 'Kepala Desa'
        : $roleNames[$user['role']];

    // Wilayah kerja petugas berasal dari data wilayah yang tersimpan pada akun.
    // Ditampilkan pada header di seluruh halaman setelah login.
    $headerOfficerRegion = [];
    if (($user['role'] ?? '') === 'petugas') {
        $headerOfficerRegion = array_values(array_filter([
            $user['nama_desa'] ?? '',
            $user['kecamatan_desa'] ?? '',
            $user['kabupaten_desa'] ?? '',
            $user['provinsi_desa'] ?? ''
        ], static fn($value) => trim((string) $value) !== ''));
    }
    $headerOfficerRegionText = implode(', ', $headerOfficerRegion);
    ?>
    <header class="topbar">
      <button class="mobile-menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false">☰</button>
      <div>
        <div class="breadcrumb">Sahabat Bansos <span>/</span> <?= h($displayRoleName) ?></div>
        <h1><?= h(page_title($page)) ?></h1>
      </div>
      <div class="user-pill">
        <div class="avatar"><?= h(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></div>
        <div class="user-pill-info">
          <strong><?= h($user['nama']) ?></strong>
          <small><?= h($displayRoleName) ?></small>
          <?php if (($user['role'] ?? '') === 'petugas'): ?>
            <small class="header-officer-region" title="Wilayah kerja">
              <span aria-hidden="true">⌖</span>
              <?= $headerOfficerRegionText !== ''
                  ? h($headerOfficerRegionText)
                  : 'Wilayah kerja belum diatur'
              ?>
            </small>
          <?php endif; ?>
        </div>
      </div>
    </header>

<style>
  .user-pill-info { min-width: 0; display: flex; flex-direction: column; gap: 2px; }
  .header-officer-region { display: block; max-width: min(34vw, 360px); overflow-wrap: anywhere; line-height: 1.35; }
  .header-officer-region span { margin-right: 3px; }
  @media (max-width: 640px) {
    .header-officer-region { max-width: 42vw; font-size: 10px; }
  }
</style>
    <?php if ($flash): ?><div class="alert toast-source <?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div><?php endif; ?>
    <?php if ($loginError): ?><div class="alert toast-source danger" role="alert"><?= h($loginError) ?></div><?php endif; ?>

<?php if ($page === 'dashboard'): ?>
<?php
/** dashboard.php — dashboard untuk ketiga peran. */

$rows = fetch_dashboard_rows($pdo, $user);

$pending = count(array_filter(
    $rows,
    fn($r) => in_array(
        $r['status'],
        [
            'menunggu_persetujuan',
            'menunggu_petugas',
            'sedang_disurvei',
            'menunggu_analisis',
            'perlu_perbaikan'
        ],
        true
    )
));

$approved = count(array_filter(
    $rows,
    fn($r) => $r['status'] === 'hasil_tersedia'
));

$isVillageHead = (
    $user['role'] === 'masyarakat' &&
    ($user['jenis_akun'] ?? 'warga') === 'kepala_desa'
);

$displayRole = $isVillageHead
    ? 'Kepala Desa'
    : $roleNames[$user['role']];

$bannerText = [
    'masyarakat' => $isVillageHead
        ? 'Ajukan bantuan atas nama warga di wilayah desa yang telah diverifikasi.'
        : 'Ajukan permohonan secara mandiri dan pantau perkembangannya di sini.',

    'petugas' => 'Kelola tugas lapangan, lengkapi data, lalu kirim hasil survei untuk ditinjau.',

    'admin_pakar' => 'Tinjau hasil survei dan ambil keputusan berdasarkan aturan sistem pakar.'
];

/*
 * Wilayah pada banner:
 * - Kepala Desa: berasal dari wilayah akun yang sudah diverifikasi.
 * - Petugas: berasal dari wilayah kerja akun petugas.
 * - Masyarakat mandiri: berasal dari pengajuan mandiri terakhir.
 *   Wilayah tidak ditebak dari lokasi perangkat.
 */
$villageRegion = [];

if ($isVillageHead) {
    $villageRegion = [
        $user['nama_desa'] ?? '',
        $user['kecamatan_desa'] ?? '',
        $user['kabupaten_desa'] ?? '',
        $user['provinsi_desa'] ?? ''
    ];
} elseif ($user['role'] === 'petugas') {
    $villageRegion = [
        $user['nama_desa'] ?? '',
        $user['kecamatan_desa'] ?? '',
        $user['kabupaten_desa'] ?? '',
        $user['provinsi_desa'] ?? ''
    ];
} elseif ($user['role'] === 'masyarakat') {
    $regionStmt = $pdo->prepare("
        SELECT desa, kecamatan, kabupaten_kota, provinsi
        FROM public.permohonan
        WHERE (id_user = :id_user OR id_user_pemohon = :id_pemohon)
          AND COALESCE(metode_pengajuan, 'mandiri') = 'mandiri'
        ORDER BY tanggal_pengajuan DESC, id_permohonan DESC
        LIMIT 1
    ");
    $regionStmt->execute([
        'id_user' => (int) $user['id_user'],
        'id_pemohon' => (int) $user['id_user']
    ]);
    $latestRegion = $regionStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $villageRegion = [
        $latestRegion['desa'] ?? '',
        $latestRegion['kecamatan'] ?? '',
        $latestRegion['kabupaten_kota'] ?? '',
        $latestRegion['provinsi'] ?? ''
    ];
}

$villageRegion = array_values(array_filter(
    $villageRegion,
    static fn($value) => trim((string) $value) !== ''
));
$regionText = implode(', ', $villageRegion);
$showDashboardRegion = in_array($user['role'], ['masyarakat', 'petugas'], true);
$regionEmptyText = $user['role'] === 'petugas'
    ? 'Wilayah kerja belum diatur pada akun petugas.'
    : 'Wilayah akan tampil setelah pengajuan mandiri pertama.';
?>

<section class="welcome-banner">
    <div class="welcome-banner-content">

        <p class="eyebrow">
            PANEL <?= h(mb_strtoupper($displayRole)) ?>
        </p>

        <h2>
            Halo, <?= h(explode(' ', $user['nama'])[0]) ?>
        </h2>

        <p class="welcome-description">
            <?= h($bannerText[$user['role']]) ?>
        </p>

        <?php if ($showDashboardRegion): ?>
            <div class="welcome-region">
                <span class="welcome-region-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/>
                        <circle cx="12" cy="10" r="2.5"/>
                    </svg>
                </span>

                <div class="welcome-region-info">
                    <span class="welcome-region-label">
                        WILAYAH ADMINISTRASI
                    </span>

                    <strong>
                        <?= $regionText !== ''
                            ? h($regionText)
                            : $regionEmptyText
                        ?>
                    </strong>
                </div>
            </div>
        <?php endif; ?>

    </div>

    <div class="banner-mark" aria-hidden="true">
        <img
            src="assets/img/banner-bantuan.jpg"
            alt=""
        >
    </div>
</section>

<section class="stats-grid">
    <div class="stat-card">
        <span class="stat-icon purple">▦</span>
        <span class="stat-label">Total permohonan</span>
        <strong><?= count($rows) ?></strong>
        <small>Data sesuai panel kamu</small>
    </div>

    <div class="stat-card">
        <span class="stat-icon orange">◷</span>
        <span class="stat-label">
            <?= $user['role'] === 'masyarakat'
                ? 'Dalam proses'
                : ($user['role'] === 'admin_pakar'
                    ? 'Menunggu persetujuan / tinjauan'
                    : 'Perlu ditangani')
            ?>
        </span>
        <strong><?= $pending ?></strong>
        <small>Belum selesai seluruhnya</small>
    </div>

    <div class="stat-card">
        <span class="stat-icon blue">✓</span>
        <span class="stat-label">Hasil disetujui</span>
        <strong><?= $approved ?></strong>
        <small>Sudah ditinjau Admin/Pakar</small>
    </div>
</section>


<?php if ($user['role'] === 'masyarakat'): ?>
  <section class="content-card">
    <div class="section-heading"><div>
      <p class="eyebrow">PENGAJUAN BARU</p><h2>Ajukan permohonan bantuan</h2>
      <p><?= ($user['jenis_akun'] ?? 'warga') === 'kepala_desa' ? 'Isi nama, NIK, dan alamat warga yang diajukan. Warga tidak harus memiliki akun; wilayah harus sesuai dengan data desa akun kamu.' : 'Isi alamat tempat tinggal dengan lengkap. Identitas nama dan NIK diambil dari akun kamu.' ?></p>
    </div></div>
    <a class="btn primary" href="index.php?page=application">Buat pengajuan <span>→</span></a>
    <?php if (false): ?><form method="post" class="application-form">
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="create_application">
      <label>Nama lengkap pemohon / warga penerima bantuan<input name="nama_pemohon" maxlength="100" autocomplete="name" value="<?= h(($user['jenis_akun'] ?? 'warga') === 'warga' ? $user['nama'] : '') ?>" <?= ($user['jenis_akun'] ?? 'warga') === 'warga' ? 'readonly' : '' ?> required></label>
      <label>NIK pemohon (16 angka)<input name="nik_pemohon" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" value="<?= h(($user['jenis_akun'] ?? 'warga') === 'warga' ? ($user['nik'] ?? '') : '') ?>" <?= (($user['jenis_akun'] ?? 'warga') === 'warga' && !empty($user['nik'])) ? 'readonly' : '' ?> required></label>
      <div class="applicant-form-grid">
        <label class="field-wide">Alamat rumah<textarea name="alamat_jalan" rows="2" maxlength="200" placeholder="Nama jalan, nomor rumah, atau patokan" required></textarea></label>
        <label>RT<input name="rt" maxlength="5" required></label>
        <label>RW<input name="rw" maxlength="5" required></label>
        <label>Kelurahan / Desa<input name="desa" maxlength="100" value="<?= h(($user['jenis_akun'] ?? 'warga') === 'kepala_desa' ? ($user['nama_desa'] ?? '') : '') ?>" <?= ($user['jenis_akun'] ?? 'warga') === 'kepala_desa' ? 'readonly' : '' ?> required></label>
        <label>Kecamatan<input name="kecamatan" maxlength="100" value="<?= h(($user['jenis_akun'] ?? 'warga') === 'kepala_desa' ? ($user['kecamatan_desa'] ?? '') : '') ?>" <?= ($user['jenis_akun'] ?? 'warga') === 'kepala_desa' ? 'readonly' : '' ?> required></label>
        <label>Kabupaten / Kota<input name="kabupaten_kota" maxlength="100" value="<?= h(($user['jenis_akun'] ?? 'warga') === 'kepala_desa' ? ($user['kabupaten_desa'] ?? '') : '') ?>" <?= ($user['jenis_akun'] ?? 'warga') === 'kepala_desa' ? 'readonly' : '' ?> required></label>
        <label>Provinsi<input name="provinsi" maxlength="100" value="<?= h(($user['jenis_akun'] ?? 'warga') === 'kepala_desa' ? ($user['provinsi_desa'] ?? '') : '') ?>" <?= ($user['jenis_akun'] ?? 'warga') === 'kepala_desa' ? 'readonly' : '' ?> required></label>
        <label>Kode pos <span class="optional-label">(opsional)</span><input name="kode_pos" maxlength="10" inputmode="numeric"></label>
      </div>
      <button class="btn primary" type="submit">Kirim permohonan <span>→</span></button>
    </form><?php endif; ?>
  </section>

  <section class="content-card">
    <div class="section-heading"><div>
      <p class="eyebrow">RIWAYAT</p><h2>Permohonan saya</h2>
      <p>Pantau status setiap permohonan yang sudah kamu ajukan.</p>
    </div></div>
    <?php
/**
 * partials/application_table.php — tabel permohonan di dashboard.
 * Butuh: $rows, $user, $pdo.
 */
?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Kode pengajuan</th><th>Pemohon</th><th>Pengaju / metode</th><th>Tanggal pengajuan</th><th>Alamat</th><th>Petugas</th><th>Status</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="8" class="empty">Belum ada permohonan pada daftar ini.</td></tr>
    <?php endif; ?>

    <?php foreach ($rows as $r):
        $analysis = latest_analysis($pdo, (int)$r['id_permohonan']);
        $citizenRecommendations = ($user['role'] === 'masyarakat' && $analysis) ? fetch_analysis_recommendations($pdo,(int)$analysis['id_hasil']) : [];
        $citizenHistory = $user['role'] === 'masyarakat' ? fetch_application_history($pdo,(int)$r['id_permohonan']) : [];
        $surveyAnswers = $user['role'] === 'masyarakat' ? fetch_review_answers($pdo, (int)$r['id_permohonan']) : [];
        $answeredParameters = array_values(array_filter($surveyAnswers, static fn($answer) => $answer['nilai_jawaban'] !== null));
        $applicantName = trim((string)($r['nama_pemohon'] ?? '')) ?: (string)($r['nama_akun_pemohon'] ?? 'Pemohon');
    ?>
      <tr data-status="<?= h($r['status']) ?>">
        <td><strong><?= h($r['kode_pengajuan'] ?? ('#' . $r['id_permohonan'])) ?></strong></td>
        <td><strong><?= h($applicantName) ?></strong></td>
        <td><?= h($r['nama_pengaju'] ?? $r['nama_akun_pemohon'] ?? '—') ?><small class="cell-sub"><?= ($r['metode_pengajuan'] ?? 'mandiri') === 'melalui_desa' ? 'Melalui desa' : 'Mandiri' ?></small></td>
        <td><?= h(date('d M Y', strtotime($r['tanggal_pengajuan']))) ?></td>
        <td class="address-cell"><?= h($r['alamat']) ?></td>
        <td><?= h($r['nama_petugas'] ?? 'Belum ditugaskan') ?></td>
        <td>
          <span class="status <?= h(status_class($r['status'])) ?>"><?= h(status_label($r['status'])) ?></span>
          <?php if ($user['role'] === 'masyarakat' && $analysis && $r['status'] === 'hasil_tersedia'): ?>
            <small class="cell-sub">Prioritas <?= h($analysis['kode_prioritas'] ?? '—') ?></small>
          <?php endif; ?>
        </td>
        <td class="actions">
          <?php if ($user['role'] === 'masyarakat'): ?>
            <?php if (in_array($r['status'], ['hasil_tersedia', 'ditolak'], true)): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail</a>
            <?php else: ?>
              <span class="muted-text">Belum tersedia</span>
            <?php endif; ?>
            <?php if ($analysis || $answeredParameters || !empty($r['alasan_penolakan'])): ?>
              <?php if (false): ?>
              <details class="application-details">
                <summary class="btn tiny secondary">Ringkasan</summary>
                <?php if (!empty($r['alasan_penolakan'])): ?><div class="result-reason"><strong>Alasan penolakan</strong><p><?= nl2br(h($r['alasan_penolakan'])) ?></p></div><?php endif; ?>
                <?php if ($analysis): ?><div class="result-reason"><strong>Hasil analisis dan verifikasi</strong><p>Prioritas: <?= h($analysis['kode_prioritas'] ?? 'Belum ditentukan') ?></p><p>Status: <?= h($analysis['status_analisis'] ?? '—') ?></p><?php if (($analysis['status_analisis'] ?? '') === 'terverifikasi'): ?><p>Diverifikasi oleh: <?= h($analysis['nama_verifikator'] ?? 'Admin/Pakar') ?> · <?= h($analysis['tanggal_analisis'] ? date('d-m-Y H:i',strtotime($analysis['tanggal_analisis'])) : '—') ?></p><?php endif; ?><p><?= nl2br(h($analysis['alasan_hasil'] ?? 'Belum ada kesimpulan.')) ?></p></div>
                  <?php if ($citizenRecommendations): ?><div class="result-reason"><strong>Rekomendasi dan alasannya</strong><?php foreach ($citizenRecommendations as $rec): ?><p><b><?= h($rec['kode_rekomendasi'].' — '.$rec['nama_rekomendasi']) ?></b><br><?= nl2br(h($rec['alasan'] ?? '')) ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php endif; ?>
                <?php if ($citizenHistory): ?><div class="result-reason"><strong>Riwayat pembaruan</strong><ul><?php foreach ($citizenHistory as $history): ?><li><?= h(date('d-m-Y H:i',strtotime($history['tanggal_perubahan']))) ?> — <?= h($history['keterangan']) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <?php if ($answeredParameters): ?>
                  <div class="table-wrap answer-table"><table><thead><tr><th>Parameter</th><th>Jawaban survei</th><th>Catatan petugas</th></tr></thead><tbody>
                    <?php foreach ($answeredParameters as $answer): ?><tr><td><?= h($answer['nama_parameter']) ?></td><td><?= h($answer['nilai_jawaban']) ?></td><td><?= h($answer['catatan'] ?? '—') ?></td></tr><?php endforeach; ?>
                  </tbody></table></div>
                <?php endif; ?>
              </details>
              <?php endif; ?>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>

          <?php elseif ($user['role'] === 'petugas'): ?>
            <?php if (in_array($r['status'], ['menunggu_petugas', 'perlu_perbaikan'], true) && (int)($r['id_petugas'] ?? 0) === (int)$user['id_user']): ?>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="take_survey">
                <input type="hidden" name="id_permohonan" value="<?= h($r['id_permohonan']) ?>">
                <button class="btn tiny primary" type="submit"><?= $r['status'] === 'perlu_perbaikan' ? 'Perbaiki survei' : 'Mulai survei' ?></button>
              </form>
            <?php elseif ((int)$r['id_petugas'] === (int)$user['id_user'] && $r['status'] === 'sedang_disurvei'): ?>
              <a class="btn tiny primary" href="index.php?page=survey&id=<?= h($r['id_permohonan']) ?>">Isi survei</a>
            <?php elseif ($r['status'] === 'menunggu_analisis'): ?>
              <span class="muted-text">Menunggu Admin</span>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>

          <?php else: /* admin_pakar */ ?>
            <?php if (in_array($r['status'], ['menunggu_petugas','perlu_perbaikan'], true)): ?>
              <?php
                $districtOfficers = array_values(array_filter($officers, static function ($officer) use ($r) {
                    return normalize_region_name($officer['kecamatan_desa']) === normalize_region_name($r['kecamatan'])
                        && normalize_region_name($officer['kabupaten_desa']) === normalize_region_name($r['kabupaten_kota'])
                        && normalize_region_name($officer['provinsi_desa']) === normalize_region_name($r['provinsi']);
                }));
              ?>
              <?php if ($districtOfficers): ?>
                <form method="post" class="admin-assign-form">
                  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                  <input type="hidden" name="action" value="assign_officer">
                  <input type="hidden" name="id_permohonan" value="<?= h($r['id_permohonan']) ?>">
                  <select name="id_petugas_tujuan" required aria-label="Pilih petugas satu kecamatan"><option value="">Pilih petugas kecamatan ini</option>
                    <?php foreach ($districtOfficers as $officer): ?><option value="<?= h($officer['id_user']) ?>" <?= (int)($r['id_petugas'] ?? 0)===(int)$officer['id_user']?'selected':'' ?>><?= h($officer['nama']) ?> · <?= h($officer['nama_desa'] ?? 'Wilayah') ?></option><?php endforeach; ?>
                  </select>
                  <button class="btn tiny primary" type="submit">Lempar tugas</button>
                </form>
              <?php else: ?><small class="cell-sub">Belum ada petugas di kecamatan ini.</small><?php endif; ?>
            <?php elseif ($r['status'] === 'menunggu_persetujuan'): ?>
              <a class="btn tiny primary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail pengajuan</a>
            <?php elseif ($r['status'] === 'menunggu_analisis'): ?>
              <a class="btn tiny primary" href="index.php?page=review&id=<?= h($r['id_permohonan']) ?>">Tinjau hasil <span>→</span></a>
            <?php elseif ($r['status'] === 'hasil_tersedia'): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail</a>
            <?php elseif ($r['status'] === 'sedang_disurvei'): ?>
              <span class="muted-text">Menunggu survei</span>
            <?php elseif ($r['status'] === 'ditolak'): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Lihat alasan</a>
            <?php else: ?>
              <span class="muted-text">Belum masuk tinjauan</span>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

  </section>

<?php elseif ($user['role'] === 'petugas'): ?>
  <section class="content-card" id="survei">
    <div class="section-heading"><div>
      <p class="eyebrow">ANTREAN TUGAS SURVEI</p><h2>Permohonan untuk wilayah tugas</h2>
      <p>Wilayah kerja: <strong><?= h($user['kecamatan_desa'] ?? 'Kecamatan belum diatur') ?></strong>, <?= h($user['kabupaten_desa'] ?? '') ?>, <?= h($user['provinsi_desa'] ?? '') ?>. Daftar ini hanya menampilkan tugas yang sudah ditetapkan Admin untuk akunmu.</p>
    </div></div>
    <div class="filter-bar">
      <label>Filter tugas
        <select id="survey-status-filter">
          <option value="">Semua tugas aktif</option>
          <option value="menunggu_petugas">Menunggu dimulai</option>
          <option value="sedang_disurvei">Sedang disurvei</option>
          <option value="menunggu_analisis">Menunggu Admin</option>
          <option value="perlu_perbaikan">Perlu perbaikan</option>
        </select>
      </label>
    </div>
    <?php
/**
 * partials/application_table.php — tabel permohonan di dashboard.
 * Butuh: $rows, $user, $pdo.
 */
?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Kode pengajuan</th><th>Pemohon</th><th>Pengaju / metode</th><th>Tanggal pengajuan</th><th>Alamat</th><th>Petugas</th><th>Status</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="8" class="empty">Belum ada tugas dari Admin untuk wilayah kecamatan akun ini. Hubungi Admin jika seharusnya ada penugasan.</td></tr>
    <?php endif; ?>

    <?php foreach ($rows as $r):
        $analysis = latest_analysis($pdo, (int)$r['id_permohonan']);
        $citizenRecommendations = ($user['role'] === 'masyarakat' && $analysis) ? fetch_analysis_recommendations($pdo,(int)$analysis['id_hasil']) : [];
        $citizenHistory = $user['role'] === 'masyarakat' ? fetch_application_history($pdo,(int)$r['id_permohonan']) : [];
        $surveyAnswers = $user['role'] === 'masyarakat' ? fetch_review_answers($pdo, (int)$r['id_permohonan']) : [];
        $answeredParameters = array_values(array_filter($surveyAnswers, static fn($answer) => $answer['nilai_jawaban'] !== null));
        $applicantName = trim((string)($r['nama_pemohon'] ?? '')) ?: (string)($r['nama_akun_pemohon'] ?? 'Pemohon');
    ?>
      <tr data-status="<?= h($r['status']) ?>">
        <td><strong><?= h($r['kode_pengajuan'] ?? ('#' . $r['id_permohonan'])) ?></strong></td>
        <td><strong><?= h($applicantName) ?></strong></td>
        <td><?= h($r['nama_pengaju'] ?? $r['nama_akun_pemohon'] ?? '—') ?><small class="cell-sub"><?= ($r['metode_pengajuan'] ?? 'mandiri') === 'melalui_desa' ? 'Melalui desa' : 'Mandiri' ?></small></td>
        <td><?= h(date('d M Y', strtotime($r['tanggal_pengajuan']))) ?></td>
        <td class="address-cell"><?= h($r['alamat']) ?></td>
        <td><?= h($r['nama_petugas'] ?? 'Belum ditugaskan') ?></td>
        <td>
          <span class="status <?= h(status_class($r['status'])) ?>"><?= h(status_label($r['status'])) ?></span>
          <?php if ($user['role'] === 'masyarakat' && $analysis && $r['status'] === 'hasil_tersedia'): ?>
            <small class="cell-sub">Prioritas <?= h($analysis['kode_prioritas'] ?? '—') ?></small>
          <?php endif; ?>
        </td>
        <td class="actions">
          <?php if ($user['role'] === 'masyarakat'): ?>
            <?php if (in_array($r['status'], ['hasil_tersedia', 'ditolak'], true)): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail</a>
            <?php else: ?>
              <span class="muted-text">Belum tersedia</span>
            <?php endif; ?>
            <?php if ($analysis || $answeredParameters || !empty($r['alasan_penolakan'])): ?>
              <?php if (false): ?>
              <details class="application-details">
                <summary class="btn tiny secondary">Ringkasan</summary>
                <?php if (!empty($r['alasan_penolakan'])): ?><div class="result-reason"><strong>Alasan penolakan</strong><p><?= nl2br(h($r['alasan_penolakan'])) ?></p></div><?php endif; ?>
                <?php if ($analysis): ?><div class="result-reason"><strong>Hasil analisis dan verifikasi</strong><p>Prioritas: <?= h($analysis['kode_prioritas'] ?? 'Belum ditentukan') ?></p><p>Status: <?= h($analysis['status_analisis'] ?? '—') ?></p><?php if (($analysis['status_analisis'] ?? '') === 'terverifikasi'): ?><p>Diverifikasi oleh: <?= h($analysis['nama_verifikator'] ?? 'Admin/Pakar') ?> · <?= h($analysis['tanggal_analisis'] ? date('d-m-Y H:i',strtotime($analysis['tanggal_analisis'])) : '—') ?></p><?php endif; ?><p><?= nl2br(h($analysis['alasan_hasil'] ?? 'Belum ada kesimpulan.')) ?></p></div>
                  <?php if ($citizenRecommendations): ?><div class="result-reason"><strong>Rekomendasi dan alasannya</strong><?php foreach ($citizenRecommendations as $rec): ?><p><b><?= h($rec['kode_rekomendasi'].' — '.$rec['nama_rekomendasi']) ?></b><br><?= nl2br(h($rec['alasan'] ?? '')) ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php endif; ?>
                <?php if ($citizenHistory): ?><div class="result-reason"><strong>Riwayat pembaruan</strong><ul><?php foreach ($citizenHistory as $history): ?><li><?= h(date('d-m-Y H:i',strtotime($history['tanggal_perubahan']))) ?> — <?= h($history['keterangan']) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <?php if ($answeredParameters): ?>
                  <div class="table-wrap answer-table"><table><thead><tr><th>Parameter</th><th>Jawaban survei</th><th>Catatan petugas</th></tr></thead><tbody>
                    <?php foreach ($answeredParameters as $answer): ?><tr><td><?= h($answer['nama_parameter']) ?></td><td><?= h($answer['nilai_jawaban']) ?></td><td><?= h($answer['catatan'] ?? '—') ?></td></tr><?php endforeach; ?>
                  </tbody></table></div>
                <?php endif; ?>
              </details>
              <?php endif; ?>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>

          <?php elseif ($user['role'] === 'petugas'): ?>
            <?php if (in_array($r['status'], ['menunggu_petugas', 'perlu_perbaikan'], true) && (int)($r['id_petugas'] ?? 0) === (int)$user['id_user']): ?>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="take_survey">
                <input type="hidden" name="id_permohonan" value="<?= h($r['id_permohonan']) ?>">
                <button class="btn tiny primary" type="submit"><?= $r['status'] === 'perlu_perbaikan' ? 'Perbaiki survei' : 'Mulai survei' ?></button>
              </form>
            <?php elseif ((int)$r['id_petugas'] === (int)$user['id_user'] && $r['status'] === 'sedang_disurvei'): ?>
              <a class="btn tiny primary" href="index.php?page=survey&id=<?= h($r['id_permohonan']) ?>">Isi survei</a>
            <?php elseif ($r['status'] === 'menunggu_analisis'): ?>
              <span class="muted-text">Menunggu Admin</span>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>

          <?php else: /* admin_pakar */ ?>
            <?php if (in_array($r['status'], ['menunggu_petugas','perlu_perbaikan'], true)): ?>
              <?php $districtOfficers = array_values(array_filter($officers, static fn($o) => normalize_region_name($o['kecamatan_desa']) === normalize_region_name($r['kecamatan']) && normalize_region_name($o['kabupaten_desa']) === normalize_region_name($r['kabupaten_kota']) && normalize_region_name($o['provinsi_desa']) === normalize_region_name($r['provinsi']))); ?>
              <?php if ($districtOfficers): ?><form method="post" class="admin-assign-form">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="assign_officer"><input type="hidden" name="id_permohonan" value="<?= h($r['id_permohonan']) ?>">
                <select name="id_petugas_tujuan" required><option value="">Pilih petugas kecamatan ini</option><?php foreach ($districtOfficers as $o): ?><option value="<?= h($o['id_user']) ?>" <?= (int)($r['id_petugas'] ?? 0)===(int)$o['id_user']?'selected':'' ?>><?= h($o['nama']) ?> · <?= h($o['nama_desa']) ?></option><?php endforeach; ?></select>
                <button class="btn tiny primary" type="submit">Lempar tugas</button></form>
              <?php else: ?><small class="cell-sub">Belum ada petugas di kecamatan ini.</small><?php endif; ?>
            <?php elseif ($r['status'] === 'menunggu_persetujuan'): ?>
              <a class="btn tiny primary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail pengajuan</a>
            <?php elseif ($r['status'] === 'menunggu_analisis'): ?>
              <a class="btn tiny primary" href="index.php?page=review&id=<?= h($r['id_permohonan']) ?>">Tinjau hasil <span>→</span></a>
            <?php elseif ($r['status'] === 'hasil_tersedia'): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail</a>
            <?php elseif ($r['status'] === 'sedang_disurvei'): ?>
              <span class="muted-text">Menunggu survei</span>
            <?php elseif ($r['status'] === 'ditolak'): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Lihat alasan</a>
            <?php else: ?>
              <span class="muted-text">Belum masuk tinjauan</span>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

  </section>

<?php else: ?>
  <section class="content-card">
    <div class="section-heading"><div><p class="eyebrow">VERIFIKASI AKUN</p><h2>Pendaftaran kepala desa</h2><p>Periksa identitas wilayah sebelum memberikan akses pengajuan melalui desa.</p></div></div>
    <?php if (!$pendingVillageAccounts): ?>
      <p class="muted-text">Tidak ada pendaftaran akun kepala desa yang menunggu verifikasi.</p>
    <?php else: ?>
      <div class="table-wrap"><table><thead><tr><th>Nama akun</th><th>Username</th><th>Wilayah</th><th>Nomor identitas / SK</th><th>Bukti berkas</th><th>Keputusan</th></tr></thead><tbody>
      <?php foreach ($pendingVillageAccounts as $account): ?>
        <tr><td><strong><?= h($account['nama']) ?></strong></td><td><?= h($account['username']) ?></td><td><?= h($account['nama_desa']) ?>, <?= h($account['kecamatan_desa']) ?>, <?= h($account['kabupaten_desa']) ?>, <?= h($account['provinsi_desa']) ?></td><td><?= h($account['nomor_identitas_desa']) ?></td><td>
          <?php $accountDocuments = array_values(array_filter($villageRegistrationDocuments, static fn($doc) => (int)$doc['id_user'] === (int)$account['id_user'])); ?>
          <?php if (!$accountDocuments): ?><span class="muted-text">Belum ada berkas</span><?php else: ?>
            <div class="admin-evidence-list"><?php foreach ($accountDocuments as $doc): ?>
              <?php if (!empty($doc['signed_url'])): ?><a href="<?= h($doc['signed_url']) ?>" target="_blank" rel="noopener noreferrer">↗ <?= h($doc['nama_asli']) ?></a><?php else: ?><span><?= h($doc['nama_asli']) ?> <small>(URL berkas gagal dibuat)</small></span><?php endif; ?>
            <?php endforeach; ?></div>
          <?php endif; ?>
        </td><td>
          <form method="post" class="stack"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="verify_village_account"><input type="hidden" name="id_user" value="<?= h($account['id_user']) ?>"><label>Catatan (wajib jika ditolak)<textarea name="catatan_verifikasi" rows="2" maxlength="1000"></textarea></label><div class="admin-application-actions"><button class="btn tiny primary" name="keputusan_verifikasi" value="terverifikasi" type="submit">Verifikasi</button><button class="btn tiny danger-outline" name="keputusan_verifikasi" value="ditolak" type="submit">Tolak</button></div></form>
        </td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="content-card">
    <div class="section-heading">
      <div>
        <p class="eyebrow">PUSAT TINJAUAN</p><h2>Permohonan masuk</h2>
        <p>Buka permohonan berstatus menunggu tinjauan untuk menjalankan aturan dan memberikan keputusan.</p>
      </div>
      <a class="btn secondary" href="index.php?page=rules">Lihat basis aturan</a>
    </div>
    <?php
/**
 * partials/application_table.php — tabel permohonan di dashboard.
 * Butuh: $rows, $user, $pdo.
 */
?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Kode pengajuan</th><th>Pemohon</th><th>Pengaju / metode</th><th>Tanggal pengajuan</th><th>Alamat</th><th>Petugas</th><th>Status</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="8" class="empty">Belum ada permohonan pada daftar ini.</td></tr>
    <?php endif; ?>

    <?php foreach ($rows as $r):
        $analysis = latest_analysis($pdo, (int)$r['id_permohonan']);
        $citizenRecommendations = ($user['role'] === 'masyarakat' && $analysis) ? fetch_analysis_recommendations($pdo,(int)$analysis['id_hasil']) : [];
        $citizenHistory = $user['role'] === 'masyarakat' ? fetch_application_history($pdo,(int)$r['id_permohonan']) : [];
        $surveyAnswers = $user['role'] === 'masyarakat' ? fetch_review_answers($pdo, (int)$r['id_permohonan']) : [];
        $answeredParameters = array_values(array_filter($surveyAnswers, static fn($answer) => $answer['nilai_jawaban'] !== null));
        $applicantName = trim((string)($r['nama_pemohon'] ?? '')) ?: (string)($r['nama_akun_pemohon'] ?? 'Pemohon');
    ?>
      <tr data-status="<?= h($r['status']) ?>">
        <td><strong><?= h($r['kode_pengajuan'] ?? ('#' . $r['id_permohonan'])) ?></strong></td>
        <td><strong><?= h($applicantName) ?></strong></td>
        <td><?= h($r['nama_pengaju'] ?? $r['nama_akun_pemohon'] ?? '—') ?><small class="cell-sub"><?= ($r['metode_pengajuan'] ?? 'mandiri') === 'melalui_desa' ? 'Melalui desa' : 'Mandiri' ?></small></td>
        <td><?= h(date('d M Y', strtotime($r['tanggal_pengajuan']))) ?></td>
        <td class="address-cell"><?= h($r['alamat']) ?></td>
        <td><?= h($r['nama_petugas'] ?? 'Belum ditugaskan') ?></td>
        <td>
          <span class="status <?= h(status_class($r['status'])) ?>"><?= h(status_label($r['status'])) ?></span>
          <?php if ($user['role'] === 'masyarakat' && $analysis && $r['status'] === 'hasil_tersedia'): ?>
            <small class="cell-sub">Prioritas <?= h($analysis['kode_prioritas'] ?? '—') ?></small>
          <?php endif; ?>
        </td>
        <td class="actions">
          <?php if ($user['role'] === 'masyarakat'): ?>
            <?php if (in_array($r['status'], ['hasil_tersedia', 'ditolak'], true)): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail</a>
            <?php else: ?>
              <span class="muted-text">Belum tersedia</span>
            <?php endif; ?>
            <?php if ($analysis || $answeredParameters || !empty($r['alasan_penolakan'])): ?>
              <?php if (false): ?>
              <details class="application-details">
                <summary class="btn tiny secondary">Ringkasan</summary>
                <?php if (!empty($r['alasan_penolakan'])): ?><div class="result-reason"><strong>Alasan penolakan</strong><p><?= nl2br(h($r['alasan_penolakan'])) ?></p></div><?php endif; ?>
                <?php if ($analysis): ?><div class="result-reason"><strong>Hasil analisis dan verifikasi</strong><p>Prioritas: <?= h($analysis['kode_prioritas'] ?? 'Belum ditentukan') ?></p><p>Status: <?= h($analysis['status_analisis'] ?? '—') ?></p><?php if (($analysis['status_analisis'] ?? '') === 'terverifikasi'): ?><p>Diverifikasi oleh: <?= h($analysis['nama_verifikator'] ?? 'Admin/Pakar') ?> · <?= h($analysis['tanggal_analisis'] ? date('d-m-Y H:i',strtotime($analysis['tanggal_analisis'])) : '—') ?></p><?php endif; ?><p><?= nl2br(h($analysis['alasan_hasil'] ?? 'Belum ada kesimpulan.')) ?></p></div>
                  <?php if ($citizenRecommendations): ?><div class="result-reason"><strong>Rekomendasi dan alasannya</strong><?php foreach ($citizenRecommendations as $rec): ?><p><b><?= h($rec['kode_rekomendasi'].' — '.$rec['nama_rekomendasi']) ?></b><br><?= nl2br(h($rec['alasan'] ?? '')) ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php endif; ?>
                <?php if ($citizenHistory): ?><div class="result-reason"><strong>Riwayat pembaruan</strong><ul><?php foreach ($citizenHistory as $history): ?><li><?= h(date('d-m-Y H:i',strtotime($history['tanggal_perubahan']))) ?> — <?= h($history['keterangan']) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <?php if ($answeredParameters): ?>
                  <div class="table-wrap answer-table"><table><thead><tr><th>Parameter</th><th>Jawaban survei</th><th>Catatan petugas</th></tr></thead><tbody>
                    <?php foreach ($answeredParameters as $answer): ?><tr><td><?= h($answer['nama_parameter']) ?></td><td><?= h($answer['nilai_jawaban']) ?></td><td><?= h($answer['catatan'] ?? '—') ?></td></tr><?php endforeach; ?>
                  </tbody></table></div>
                <?php endif; ?>
              </details>
              <?php endif; ?>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>

          <?php elseif ($user['role'] === 'petugas'): ?>
            <?php if (in_array($r['status'], ['menunggu_petugas', 'perlu_perbaikan'], true) && (int)($r['id_petugas'] ?? 0) === (int)$user['id_user']): ?>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="take_survey">
                <input type="hidden" name="id_permohonan" value="<?= h($r['id_permohonan']) ?>">
                <button class="btn tiny primary" type="submit"><?= $r['status'] === 'perlu_perbaikan' ? 'Perbaiki survei' : 'Mulai survei' ?></button>
              </form>
            <?php elseif ((int)$r['id_petugas'] === (int)$user['id_user'] && $r['status'] === 'sedang_disurvei'): ?>
              <a class="btn tiny primary" href="index.php?page=survey&id=<?= h($r['id_permohonan']) ?>">Isi survei</a>
            <?php elseif ($r['status'] === 'menunggu_analisis'): ?>
              <span class="muted-text">Menunggu Admin</span>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>

          <?php else: /* admin_pakar */ ?>
            <?php if ($r['status'] === 'menunggu_persetujuan'): ?>
              <a class="btn tiny primary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail pengajuan</a>
            <?php elseif ($r['status'] === 'menunggu_analisis'): ?>
              <a class="btn tiny primary" href="index.php?page=review&id=<?= h($r['id_permohonan']) ?>">Tinjau hasil <span>→</span></a>
            <?php elseif ($r['status'] === 'hasil_tersedia'): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail</a>
            <?php elseif ($r['status'] === 'sedang_disurvei'): ?>
              <span class="muted-text">Menunggu survei</span>
            <?php elseif ($r['status'] === 'ditolak'): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Lihat alasan</a>
            <?php else: ?>
              <span class="muted-text">Belum masuk tinjauan</span>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

  </section>
  <div class="note-strip"><span>ⓘ</span><p><strong>Catatan:</strong> hasil Forward Chaining adalah rekomendasi sistem. Persetujuan tetap dilakukan Admin/Pakar. Rule yang tersedia saat ini hanya RL01–RL03 sesuai database yang kamu kirim.</p></div>
<?php endif; ?>

<?php elseif ($page === 'application'): ?>
<section class="content-card application-content-card">
  <?php require __DIR__ . '/application.php'; ?>
</section>

<?php elseif ($page === 'survey'): ?>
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

<?php elseif ($page === 'review'): ?>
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
$priorityDecision = priority_assistance_status($selectedPriority);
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
    <form method="post" class="action-row review-actions">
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
      <div class="table-wrap review-spaced">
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
    <div class="table-wrap review-spaced">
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
    <div class="content-card review-spaced">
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
      <div class="note-strip review-note">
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

      <label>Kategori kerentanan otomatis</label>
      <div class="result-code"><?= h(preg_replace('/^PRI/', 'P', $selectedPriority) ?: 'Belum tersedia') ?></div>
      <?php if ($totalScore !== null): ?>
        <div class="result-reason">
          <strong><?= h($priorityDecision['label']) ?></strong>
          <p><?= h($priorityDecision['keterangan']) ?></p>
        </div>
        <p><strong>Total skor kerentanan:</strong> <?= h($totalScore) ?>/100</p>
        <p><strong>Penjelasan hasil:</strong> <?= h($priorityReason) ?></p>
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
    <div class="note-strip review-note-inactive">Permohonan ini sudah tidak berada pada tahap tinjauan. Tindakan analisis dan persetujuan dinonaktifkan.</div>
  <?php endif; ?>
</section>

<section class="content-card review-spaced">
  <div class="section-heading"><div><p class="eyebrow">AUDIT TRAIL</p><h2>Riwayat pembaruan data</h2><p>Perubahan jawaban survei dan tindakan Admin/Pakar tercatat berdasarkan waktu dan akun pelaksana.</p></div></div>
  <?php if ($applicationHistory): ?>
    <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Pelaksana</th><th>Aktivitas</th><th>Keterangan</th></tr></thead><tbody>
      <?php foreach ($applicationHistory as $history): ?>
        <tr><td><?= h(date('d-m-Y H:i',strtotime($history['tanggal_perubahan']))) ?></td><td><?= h($history['nama_aktor'] ?? 'Sistem') ?></td><td><?= h(ucwords(str_replace('_',' ',$history['jenis_perubahan']))) ?></td><td><?= h($history['keterangan']) ?><?php if (!empty($history['data_lama']) || !empty($history['data_baru'])): ?><details><summary>Detail perubahan</summary><small>Sebelum: <?= h($history['data_lama'] ?? '—') ?></small><br><small>Sesudah: <?= h($history['data_baru'] ?? '—') ?></small></details><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?><p class="muted-text">Belum ada riwayat pembaruan.</p><?php endif; ?>
</section>


<section class="content-card review-spaced">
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

<?php elseif ($page === 'rules'): ?>
<?php
/** rules.php — basis pengetahuan dan pengelolaan rule oleh Admin/Pakar. */
$rules = fetch_rules($pdo);
$allFacts = $pdo->query('SELECT id_fakta,kode_fakta,nama_fakta FROM fakta ORDER BY kode_fakta')->fetchAll();
$ruleHistory = $pdo->query('SELECT rr.*,u.nama AS nama_aktor,r.kode_rule FROM rule_riwayat rr LEFT JOIN users u ON u.id_user=rr.id_user LEFT JOIN rule r ON r.id_rule=rr.id_rule ORDER BY rr.dibuat_pada DESC,rr.id_riwayat_rule DESC LIMIT 30')->fetchAll();
?>
<section class="content-card">
  <div class="section-heading"><div><p class="eyebrow">KNOWLEDGE BASE</p><h2>Basis aturan</h2><p>Aturan IF–THEN dibaca dari tabel <code>rule</code> dan <code>rule_kondisi</code>. Fakta yang belum diketahui tidak dianggap false.</p></div><span class="pill">Forward Chaining</span></div>
  <div class="rules-list">
  <?php foreach ($rules as $r): $conds = fetch_rule_conditions($pdo, (int)$r['id_rule']); ?>
    <article class="rule-card"><div class="rule-top"><span class="param-code"><?= h($r['kode_rule']) ?></span><span class="status <?= $r['aktif'] ? 'success' : 'muted' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></div>
      <h3><?= h($r['nama_rule']) ?></h3><div class="rule-conditions"><?php foreach ($conds as $i=>$cond): ?><span class="condition-chip"><?= h($cond['nama_fakta']) ?> <em><?= h($cond['operator']==='EQUAL'?'=':$cond['operator']) ?> <?= h($cond['nilai_kondisi']) ?></em></span><?php if ($i<count($conds)-1): ?><b class="logic-word"><?= h($cond['operator_logika'] ?? 'AND') ?></b><?php endif; ?><?php endforeach; ?></div>
      <p class="rule-conclusion">Kesimpulan: <strong><?= h($r['conclusion_code']) ?> — <?= h($r['conclusion_name']) ?></strong> · Jenis: <?= h($r['jenis_rule']) ?></p>
      <details><summary>Ubah aturan</summary><form method="post" class="decision-form"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="save_rule"><input type="hidden" name="id_rule" value="<?= (int)$r['id_rule'] ?>">
        <label>Kode rule<input name="kode_rule" required value="<?= h($r['kode_rule']) ?>"></label><label>Nama rule<input name="nama_rule" required value="<?= h($r['nama_rule']) ?>"></label>
        <label>Jenis rule<select name="jenis_rule"><option value="indikator" <?= $r['jenis_rule']==='indikator'?'selected':'' ?>>Indikator / inferensi</option><option value="prioritas" <?= $r['jenis_rule']==='prioritas'?'selected':'' ?>>Prioritas</option></select></label>
        <label>Kesimpulan THEN<select name="id_fakta_kesimpulan" required><?php foreach($allFacts as $f): ?><option value="<?= (int)$f['id_fakta'] ?>" <?= (int)$r['id_fakta_kesimpulan']===(int)$f['id_fakta']?'selected':'' ?>><?= h($f['kode_fakta'].' — '.$f['nama_fakta']) ?></option><?php endforeach; ?></select></label>
        <?php for ($i=0;$i<5;$i++): $c=$conds[$i]??null; ?><div class="form-grid"><label>Fakta IF<select name="condition_fact[]"><option value="">-- kosong --</option><?php foreach($allFacts as $f): ?><option value="<?= (int)$f['id_fakta'] ?>" <?= $c && (int)$c['id_fakta']===(int)$f['id_fakta']?'selected':'' ?>><?= h($f['kode_fakta'].' — '.$f['nama_fakta']) ?></option><?php endforeach; ?></select></label><label>Operator<select name="condition_operator[]"><option value="EQUAL" <?= $c && $c['operator']==='EQUAL'?'selected':'' ?>>=</option><option value="NOT_EQUAL" <?= $c && $c['operator']==='NOT_EQUAL'?'selected':'' ?>>Tidak sama</option><option value="CONTAINS" <?= $c && $c['operator']==='CONTAINS'?'selected':'' ?>>Mengandung</option></select></label><label>Nilai<input name="condition_value[]" value="<?= h($c['nilai_kondisi']??'') ?>" placeholder="true"></label><label>Penghubung<select name="condition_logic[]"><option value="AND" <?= !$c || ($c['operator_logika']??'AND')==='AND'?'selected':'' ?>>AND</option><option value="OR" <?= $c && ($c['operator_logika']??'AND')==='OR'?'selected':'' ?>>OR</option></select></label></div><?php endfor; ?>
        <button class="btn primary" type="submit">Simpan perubahan rule</button></form></details>
      <form method="post" class="action-row"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="toggle_rule"><input type="hidden" name="id_rule" value="<?= (int)$r['id_rule'] ?>"><button class="btn tiny secondary" type="submit"><?= $r['aktif']?'Nonaktifkan':'Aktifkan' ?></button></form>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<section class="content-card"><div class="section-heading"><div><p class="eyebrow">TAMBAH RULE</p><h2>Aturan baru</h2><p>Maksimal lima kondisi. Kondisi terakhir tidak membutuhkan penghubung AND/OR.</p></div></div>
<form method="post" class="decision-form"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="save_rule">
<label>Kode rule<input name="kode_rule" placeholder="R007" required></label><label>Nama rule<input name="nama_rule" required></label><label>Jenis rule<select name="jenis_rule"><option value="indikator">Indikator / inferensi</option><option value="prioritas">Prioritas</option></select></label>
<label>Kesimpulan THEN<select name="id_fakta_kesimpulan" required><option value="">Pilih fakta kesimpulan</option><?php foreach($allFacts as $f): ?><option value="<?= (int)$f['id_fakta'] ?>"><?= h($f['kode_fakta'].' — '.$f['nama_fakta']) ?></option><?php endforeach; ?></select></label>
<?php for($i=0;$i<3;$i++): ?><div class="form-grid"><label>Fakta IF<select name="condition_fact[]"><option value="">-- tidak digunakan --</option><?php foreach($allFacts as $f): ?><option value="<?= (int)$f['id_fakta'] ?>"><?= h($f['kode_fakta'].' — '.$f['nama_fakta']) ?></option><?php endforeach; ?></select></label><label>Operator<select name="condition_operator[]"><option value="EQUAL">=</option><option value="NOT_EQUAL">Tidak sama</option><option value="CONTAINS">Mengandung</option></select></label><label>Nilai<input name="condition_value[]" placeholder="true"></label><label>Penghubung<select name="condition_logic[]"><option value="AND">AND</option><option value="OR">OR</option></select></label></div><?php endfor; ?>
<button class="btn primary" type="submit">Tambah rule</button></form></section>
<section class="content-card"><div class="section-heading"><div><p class="eyebrow">AUDIT BASIS PENGETAHUAN</p><h2>Riwayat perubahan rule</h2></div></div>
<?php if($ruleHistory): ?><div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Rule</th><th>Pelaksana</th><th>Aksi</th></tr></thead><tbody><?php foreach($ruleHistory as $h): ?><tr><td><?= h(date('d-m-Y H:i',strtotime($h['dibuat_pada']))) ?></td><td><?= h($h['kode_rule']??'Rule dihapus') ?></td><td><?= h($h['nama_aktor']??'—') ?></td><td><?= h($h['aksi']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="muted-text">Belum ada perubahan rule yang tercatat.</p><?php endif; ?>
</section>
<div class="note-strip"><span>ⓘ</span><p>R001–R006 adalah rule indikator awal. Rule tersebut belum menentukan P1–P10. Penetapan kelas prioritas membutuhkan aturan klasifikasi langsung atau bobot dan batas skor yang telah divalidasi pakar. Jangan mengaktifkan rule prioritas baru sebelum kriterianya ditetapkan.</p></div>

<?php elseif ($page === 'documents'): ?>
<?php
/** Daftar dokumen dan riwayat penerbitan untuk satu permohonan. */
?>
<div class="backline"><a href="index.php?page=dashboard">← Kembali ke dashboard</a><span class="status success">Dokumen hasil</span></div>
<section class="content-card">
  <div class="section-heading"><div><p class="eyebrow">ARSIP DOKUMEN</p><h2><?= h($application['nama_pemohon'] ?: 'Pemohon') ?></h2><p>Kode pengajuan: <?= h($application['kode_pengajuan'] ?? ('#'.$application['id_permohonan'])) ?></p></div></div>
  <?php if (!$applicationDocuments): ?><div class="empty-state"><h3>Belum ada surat diterbitkan</h3><p>Surat pemberitahuan akan tersedia setelah Admin/Pakar menerbitkan dokumen hasil verifikasi.</p></div><?php else: ?>
    <?php foreach ($applicationDocuments as $doc): ?>
      <div class="note-strip document-entry">
        <strong><?= h($doc['nomor_surat']) ?></strong>
        <p>Tanggal terbit: <?= h(date('d-m-Y H:i',strtotime($doc['tanggal_terbit']))) ?></p>
        <p>Penerima: <?= h($doc['nama_penerima']) ?> · Hasil: <?= h(($doc['hasil_prioritas'] ?? '—').' — '.($doc['nama_prioritas'] ?? '')) ?></p>
        <a class="btn tiny primary" href="download_document.php?id=<?= h($doc['id_dokumen']) ?>">Unduh PDF</a>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<?php elseif ($page === 'history'): ?>
<?php
$rows = $historyRows;
?>
<section class="content-card">
  <div class="section-heading">
    <div><p class="eyebrow">RIWAYAT</p><h2>Pengajuan yang sudah selesai</h2><p>Daftar pengajuan berstatus hasil tersedia atau ditolak.</p></div>
  </div>
  <?php
/**
 * partials/application_table.php — tabel permohonan di dashboard.
 * Butuh: $rows, $user, $pdo.
 */
?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Kode pengajuan</th><th>Pemohon</th><th>Pengaju / metode</th><th>Tanggal pengajuan</th><th>Alamat</th><th>Petugas</th><th>Status</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="8" class="empty">Belum ada permohonan pada daftar ini.</td></tr>
    <?php endif; ?>

    <?php foreach ($rows as $r):
        $analysis = latest_analysis($pdo, (int)$r['id_permohonan']);
        $citizenRecommendations = ($user['role'] === 'masyarakat' && $analysis) ? fetch_analysis_recommendations($pdo,(int)$analysis['id_hasil']) : [];
        $citizenHistory = $user['role'] === 'masyarakat' ? fetch_application_history($pdo,(int)$r['id_permohonan']) : [];
        $surveyAnswers = $user['role'] === 'masyarakat' ? fetch_review_answers($pdo, (int)$r['id_permohonan']) : [];
        $answeredParameters = array_values(array_filter($surveyAnswers, static fn($answer) => $answer['nilai_jawaban'] !== null));
        $applicantName = trim((string)($r['nama_pemohon'] ?? '')) ?: (string)($r['nama_akun_pemohon'] ?? 'Pemohon');
    ?>
      <tr data-status="<?= h($r['status']) ?>">
        <td><strong><?= h($r['kode_pengajuan'] ?? ('#' . $r['id_permohonan'])) ?></strong></td>
        <td><strong><?= h($applicantName) ?></strong></td>
        <td><?= h($r['nama_pengaju'] ?? $r['nama_akun_pemohon'] ?? '—') ?><small class="cell-sub"><?= ($r['metode_pengajuan'] ?? 'mandiri') === 'melalui_desa' ? 'Melalui desa' : 'Mandiri' ?></small></td>
        <td><?= h(date('d M Y', strtotime($r['tanggal_pengajuan']))) ?></td>
        <td class="address-cell"><?= h($r['alamat']) ?></td>
        <td><?= h($r['nama_petugas'] ?? 'Belum ditugaskan') ?></td>
        <td>
          <span class="status <?= h(status_class($r['status'])) ?>"><?= h(status_label($r['status'])) ?></span>
          <?php if ($user['role'] === 'masyarakat' && $analysis && $r['status'] === 'hasil_tersedia'): ?>
            <small class="cell-sub">Prioritas <?= h($analysis['kode_prioritas'] ?? '—') ?></small>
          <?php endif; ?>
        </td>
        <td class="actions">
          <?php if ($user['role'] === 'masyarakat'): ?>
            <?php if (in_array($r['status'], ['hasil_tersedia', 'ditolak'], true)): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail</a>
            <?php else: ?>
              <span class="muted-text">Belum tersedia</span>
            <?php endif; ?>
            <?php if ($analysis || $answeredParameters || !empty($r['alasan_penolakan'])): ?>
              <?php if (false): ?>
              <details class="application-details">
                <summary class="btn tiny secondary">Ringkasan</summary>
                <?php if (!empty($r['alasan_penolakan'])): ?><div class="result-reason"><strong>Alasan penolakan</strong><p><?= nl2br(h($r['alasan_penolakan'])) ?></p></div><?php endif; ?>
                <?php if ($analysis): ?><div class="result-reason"><strong>Hasil analisis dan verifikasi</strong><p>Prioritas: <?= h($analysis['kode_prioritas'] ?? 'Belum ditentukan') ?></p><p>Status: <?= h($analysis['status_analisis'] ?? '—') ?></p><?php if (($analysis['status_analisis'] ?? '') === 'terverifikasi'): ?><p>Diverifikasi oleh: <?= h($analysis['nama_verifikator'] ?? 'Admin/Pakar') ?> · <?= h($analysis['tanggal_analisis'] ? date('d-m-Y H:i',strtotime($analysis['tanggal_analisis'])) : '—') ?></p><?php endif; ?><p><?= nl2br(h($analysis['alasan_hasil'] ?? 'Belum ada kesimpulan.')) ?></p></div>
                  <?php if ($citizenRecommendations): ?><div class="result-reason"><strong>Rekomendasi dan alasannya</strong><?php foreach ($citizenRecommendations as $rec): ?><p><b><?= h($rec['kode_rekomendasi'].' — '.$rec['nama_rekomendasi']) ?></b><br><?= nl2br(h($rec['alasan'] ?? '')) ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php endif; ?>
                <?php if ($citizenHistory): ?><div class="result-reason"><strong>Riwayat pembaruan</strong><ul><?php foreach ($citizenHistory as $history): ?><li><?= h(date('d-m-Y H:i',strtotime($history['tanggal_perubahan']))) ?> — <?= h($history['keterangan']) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <?php if ($answeredParameters): ?>
                  <div class="table-wrap answer-table"><table><thead><tr><th>Parameter</th><th>Jawaban survei</th><th>Catatan petugas</th></tr></thead><tbody>
                    <?php foreach ($answeredParameters as $answer): ?><tr><td><?= h($answer['nama_parameter']) ?></td><td><?= h($answer['nilai_jawaban']) ?></td><td><?= h($answer['catatan'] ?? '—') ?></td></tr><?php endforeach; ?>
                  </tbody></table></div>
                <?php endif; ?>
              </details>
              <?php endif; ?>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>

          <?php elseif ($user['role'] === 'petugas'): ?>
            <?php if (in_array($r['status'], ['menunggu_petugas', 'perlu_perbaikan'], true) && (int)($r['id_petugas'] ?? 0) === (int)$user['id_user']): ?>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="take_survey">
                <input type="hidden" name="id_permohonan" value="<?= h($r['id_permohonan']) ?>">
                <button class="btn tiny primary" type="submit"><?= $r['status'] === 'perlu_perbaikan' ? 'Perbaiki survei' : 'Mulai survei' ?></button>
              </form>
            <?php elseif ((int)$r['id_petugas'] === (int)$user['id_user'] && $r['status'] === 'sedang_disurvei'): ?>
              <a class="btn tiny primary" href="index.php?page=survey&id=<?= h($r['id_permohonan']) ?>">Isi survei</a>
            <?php elseif ($r['status'] === 'menunggu_analisis'): ?>
              <span class="muted-text">Menunggu Admin</span>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>

          <?php else: /* admin_pakar */ ?>
            <?php if ($r['status'] === 'menunggu_persetujuan'): ?>
              <a class="btn tiny primary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail pengajuan</a>
            <?php elseif ($r['status'] === 'menunggu_analisis'): ?>
              <a class="btn tiny primary" href="index.php?page=review&id=<?= h($r['id_permohonan']) ?>">Tinjau hasil <span>→</span></a>
            <?php elseif ($r['status'] === 'hasil_tersedia'): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail</a>
            <?php elseif ($r['status'] === 'sedang_disurvei'): ?>
              <span class="muted-text">Menunggu survei</span>
            <?php elseif ($r['status'] === 'ditolak'): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Lihat alasan</a>
            <?php else: ?>
              <span class="muted-text">Belum masuk tinjauan</span>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

</section>

<?php elseif ($page === 'officers' && $user['role'] === 'admin_pakar'): ?>
<section class="officer-page">
  <section class="officer-page-intro">
    <div>
      <p class="eyebrow">ADMINISTRASI AKUN</p>
      <h2>Manajemen Petugas</h2>
      <p>Kelola akun petugas lapangan, atur kecamatan tugas, dan perbarui kredensial tanpa memenuhi halaman dashboard.</p>
    </div>
    <div class="officer-page-count"><strong><?= count($officers) ?></strong><span>Petugas terdaftar</span></div>
  </section>
    <section class="content-card officer-management" id="petugas">
    <div class="section-heading"><div><p class="eyebrow">MANAJEMEN PETUGAS</p><h2>Kelola akun petugas</h2><p>Admin dapat menambah, memperbarui, dan menghapus akun petugas. Wilayah tugas mengikuti kecamatan Kepala Desa yang dipilih.</p></div></div>
    <form method="post" class="officer-create-form" id="officer-create-form">
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="create_officer">

      <label>Nama petugas
        <input name="nama_petugas" maxlength="100" required placeholder="Nama lengkap petugas">
      </label>

      <label>Username
        <input name="username_petugas" minlength="3" maxlength="50"
               pattern="[A-Za-z0-9_.-]+" required placeholder="Username login">
      </label>

      <label>Password awal
        <div class="password-field officer-password-field">
          <input id="officer-password" type="password" name="password_petugas"
                 minlength="8" required autocomplete="new-password"
                 placeholder="Minimal 8 karakter">
          <button class="password-toggle officer-password-toggle" type="button"
                  data-password-target="officer-password"
                  aria-label="Tampilkan password" aria-pressed="false">
            <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
            <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true">
              <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
              <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/>
            </svg>
          </button>
        </div>
      </label>

      <label>Konfirmasi password
        <div class="password-field officer-password-field">
          <input id="officer-password-confirm" type="password"
                 name="password_petugas_confirm" minlength="8" required
                 autocomplete="new-password" placeholder="Ulangi password">
          <button class="password-toggle officer-password-toggle" type="button"
                  data-password-target="officer-password-confirm"
                  aria-label="Tampilkan password" aria-pressed="false">
            <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
            <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true">
              <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
              <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/>
            </svg>
          </button>
        </div>
        <small class="officer-password-feedback" id="officer-password-feedback" aria-live="polite"></small>
      </label>

      <label>Kepala Desa / wilayah tugas
        <div class="village-search" data-village-search>
          <input
            type="text"
            class="village-search-input"
            placeholder="Cari nama desa, kecamatan, atau kabupaten..."
            autocomplete="off"
            aria-label="Cari Kepala Desa atau wilayah tugas"
            aria-expanded="false"
            required
          >
          <input type="hidden" name="id_kepala_desa" value="">
          <div class="village-search-results" role="listbox" hidden>
            <?php foreach ($verifiedVillages as $village):
              $villageLabel = trim(
                ($village['nama_desa'] ?? '') . ' · ' .
                ($village['kecamatan_desa'] ?? '') . ', ' .
                ($village['kabupaten_desa'] ?? '')
              );
              $villageSearchText = implode(' ', [
                $village['nama_desa'] ?? '',
                $village['kecamatan_desa'] ?? '',
                $village['kabupaten_desa'] ?? '',
                $village['provinsi_desa'] ?? ''
              ]);
            ?>
              <button
                type="button"
                class="village-search-option"
                role="option"
                data-value="<?= h($village['id_user']) ?>"
                data-label="<?= h($villageLabel) ?>"
                data-search="<?= h($villageSearchText) ?>"
              >
                <strong><?= h($village['nama_desa'] ?? 'Nama desa tidak tersedia') ?></strong>
                <span>
                  <?= h($village['kecamatan_desa'] ?? '—') ?> ·
                  <?= h($village['kabupaten_desa'] ?? '—') ?>
                  <?= !empty($village['provinsi_desa']) ? ' · ' . h($village['provinsi_desa']) : '' ?>
                </span>
              </button>
            <?php endforeach; ?>
            <p class="village-search-empty" hidden>Tidak ada Kepala Desa yang cocok dengan pencarian.</p>
          </div>
          <small class="village-search-hint">Ketik nama desa, kecamatan, kabupaten, atau provinsi untuk mencari.</small>
          <div class="village-selected-info" hidden></div>
        </div>
      </label>

      <button class="btn primary" type="submit">Tambah petugas</button>
    </form>

    <style>


      /* Modal edit petugas: tampil mengambang di atas halaman */
      .officer-edit-modal {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 24px;
      }

      .officer-edit-modal.is-open {
        display: flex;
      }

      .officer-edit-modal-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(15, 35, 26, 0.56);
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
      }

      .officer-edit-dialog {
        position: relative;
        z-index: 1;
        width: min(100%, 680px);
        max-height: min(88vh, 820px);
        overflow-y: auto;
        padding: 26px;
        border: 1px solid #e2eae4;
        border-radius: 20px;
        background: #fff;
        box-shadow: 0 24px 80px rgba(10, 35, 22, 0.25);
        animation: officerModalIn 0.18s ease-out;
      }

      .officer-edit-dialog-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 22px;
      }

      .officer-edit-dialog-header .eyebrow {
        margin: 0 0 8px;
      }

      .officer-edit-dialog-header h2 {
        margin: 0 0 7px;
        color: #123f2e;
        font-size: 22px;
      }

      .officer-edit-dialog-header p:not(.eyebrow) {
        margin: 0;
        color: #849188;
        font-size: 13px;
        line-height: 1.6;
      }

      .officer-edit-close {
        display: grid;
        place-items: center;
        flex: 0 0 36px;
        width: 36px;
        height: 36px;
        border: 1px solid #e3eae5;
        border-radius: 50%;
        background: #f7faf8;
        color: #52645a;
        font-size: 25px;
        line-height: 1;
        cursor: pointer;
      }

      .officer-edit-close:hover {
        background: #edf5ef;
        color: #174d37;
      }

      .officer-edit-form {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
      }

      .officer-edit-form > label {
        min-width: 0;
      }

      .officer-edit-form .village-search,
      .officer-edit-form .officer-edit-dialog-actions {
        grid-column: 1 / -1;
      }

      .officer-edit-dialog-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        padding-top: 8px;
        border-top: 1px solid #edf1ee;
      }

      body.officer-modal-open {
        overflow: hidden;
      }

      @keyframes officerModalIn {
        from { opacity: 0; transform: translateY(10px) scale(0.985); }
        to { opacity: 1; transform: translateY(0) scale(1); }
      }

      @media (max-width: 640px) {
        .officer-edit-modal {
          padding: 12px;
          align-items: flex-end;
        }

        .officer-edit-dialog {
          width: 100%;
          max-height: 92vh;
          padding: 20px 16px;
          border-radius: 18px 18px 12px 12px;
        }

        .officer-edit-form {
          grid-template-columns: minmax(0, 1fr);
        }

        .officer-edit-form .village-search,
        .officer-edit-form .officer-edit-dialog-actions {
          grid-column: auto;
        }

        .officer-edit-dialog-header h2 {
          font-size: 19px;
        }
      }

      @media (prefers-reduced-motion: reduce) {
        .officer-edit-dialog {
          animation: none;
        }
      }


      /* Modal setengah layar dan overlay seluruh viewport termasuk sidebar */
      .officer-edit-modal{position:fixed!important;inset:0!important;z-index:100000!important;width:100vw!important;height:100vh!important;padding:24px!important;display:none;align-items:center!important;justify-content:center!important;box-sizing:border-box}
      .officer-edit-modal.is-open{display:flex!important}
      .officer-edit-modal-backdrop{position:fixed!important;inset:0!important;z-index:0!important;background:rgba(13,31,23,.58)!important;backdrop-filter:blur(4px)}
      .officer-edit-dialog{position:relative!important;z-index:1!important;width:50vw!important;min-width:560px!important;max-width:760px!important;max-height:calc(100vh - 48px)!important;overflow-y:auto!important;margin:0 auto!important;padding:30px!important;border-radius:20px!important;background:#fff!important;box-sizing:border-box!important}
      .officer-edit-form{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:17px 20px!important;width:100%!important}
      .officer-edit-form>label,.officer-edit-form>.officer-current-password{display:block!important;width:100%!important;min-width:0!important;margin:0!important}
      .officer-edit-form input:not([type=hidden]),.officer-edit-form select,.officer-edit-form .password-field,.officer-edit-form .village-search{width:100%!important;min-width:0!important;max-width:none!important}
      .officer-edit-form .village-search,.officer-edit-form .officer-edit-dialog-actions{grid-column:1/-1!important}
      .officer-field-label{display:block;margin-bottom:8px;color:#40554a;font-size:13px;font-weight:700}
      .officer-password-status{display:flex;align-items:center;gap:9px;min-height:46px;padding:10px 12px;border:1px solid #dce9df;border-radius:10px;background:#f5faf6;color:#286342;font-size:13px;font-weight:600}
      .officer-password-status-dot{width:8px;height:8px;flex:0 0 8px;border-radius:50%;background:#3b9a61}
      .officer-current-password small,.officer-edit-password-feedback{display:block;margin-top:6px;color:#87938b;font-size:11px;line-height:1.5}
      .officer-edit-password-feedback.is-error{color:#b42318}.officer-edit-password-feedback.is-success{color:#28734b}
      @media(max-width:900px){.officer-edit-dialog{width:min(680px,calc(100vw - 32px))!important;min-width:0!important}}
      @media(max-width:620px){.officer-edit-modal{padding:12px!important}.officer-edit-dialog{width:calc(100vw - 24px)!important;max-width:none!important;max-height:calc(100vh - 24px)!important;padding:20px 16px!important}.officer-edit-form{grid-template-columns:minmax(0,1fr)!important}.officer-edit-form .village-search,.officer-edit-form .officer-edit-dialog-actions{grid-column:1!important}}

      /* FINAL OVERRIDE: tata letak modal edit agar form memenuhi jendela */
      .officer-edit-modal {
        box-sizing: border-box;
        width: 100%;
        height: 100%;
      }

      .officer-edit-modal *,
      .officer-edit-modal *::before,
      .officer-edit-modal *::after {
        box-sizing: border-box;
      }

      .officer-edit-dialog {
        display: block !important;
        width: min(760px, calc(100vw - 40px)) !important;
        max-width: 760px !important;
        min-width: 0 !important;
        height: auto !important;
        max-height: calc(100vh - 48px) !important;
        margin: auto !important;
        padding: 30px !important;
        overflow-x: hidden !important;
        overflow-y: auto !important;
      }

      .officer-edit-dialog-header {
        width: 100% !important;
        margin: 0 0 24px !important;
      }

      .officer-edit-form {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        align-items: start !important;
        gap: 18px 20px !important;
        width: 100% !important;
        max-width: none !important;
        min-width: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
      }

      .officer-edit-form > label {
        display: block !important;
        width: 100% !important;
        max-width: none !important;
        min-width: 0 !important;
        margin: 0 !important;
      }

      .officer-edit-form > label input:not([type="hidden"]),
      .officer-edit-form > label select,
      .officer-edit-form .village-search,
      .officer-edit-form .village-search-input,
      .officer-edit-form .officer-password-field {
        width: 100% !important;
        max-width: none !important;
        min-width: 0 !important;
      }

      .officer-edit-form .village-search,
      .officer-edit-form .officer-edit-dialog-actions {
        grid-column: 1 / -1 !important;
      }

      .officer-edit-form .village-search-results {
        z-index: 10020 !important;
      }

      .officer-edit-dialog-actions {
        display: flex !important;
        justify-content: flex-end !important;
        gap: 10px !important;
        width: 100% !important;
        margin-top: 4px !important;
        padding-top: 18px !important;
      }

      @media (max-width: 640px) {
        .officer-edit-dialog {
          width: calc(100vw - 24px) !important;
          max-width: none !important;
          max-height: calc(100vh - 24px) !important;
          padding: 22px 18px !important;
        }

        .officer-edit-form {
          grid-template-columns: minmax(0, 1fr) !important;
          gap: 15px !important;
        }

        .officer-edit-form .village-search,
        .officer-edit-form .officer-edit-dialog-actions {
          grid-column: 1 !important;
        }
      }

      /* Searchable dropdown Kepala Desa / wilayah tugas */
      .village-search {
        position: relative;
        width: 100%;
      }

      .village-search-input {
        width: 100%;
        box-sizing: border-box;
        padding-right: 42px;
        background-color: #fff;
        cursor: text;
      }

      .village-search-input:focus {
        outline: none;
        border-color: #6b9b7e;
        box-shadow: 0 0 0 3px rgba(49, 110, 76, 0.12);
      }

      .village-search-results {
        position: absolute;
        z-index: 30;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        max-height: 260px;
        overflow-y: auto;
        padding: 6px;
        border: 1px solid #dce7df;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 12px 30px rgba(20, 55, 38, 0.14);
      }

      .village-search-option {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
        width: 100%;
        padding: 10px 12px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: #263d31;
        text-align: left;
        cursor: pointer;
      }

      .village-search-option:hover,
      .village-search-option:focus-visible {
        outline: none;
        background: #edf5ef;
      }

      .village-search-option strong {
        font-size: 13px;
        font-weight: 700;
      }

      .village-search-option span {
        color: #78877e;
        font-size: 11px;
        line-height: 1.5;
      }

      .village-search-empty {
        margin: 0;
        padding: 14px 12px;
        color: #7b8980;
        font-size: 12px;
        text-align: center;
      }

      .village-search-hint {
        display: block;
        margin-top: 6px;
        color: #87938b;
        font-size: 11px;
      }

      .village-selected-info {
        margin-top: 7px;
        padding: 8px 10px;
        border: 1px solid #d8e9dd;
        border-radius: 8px;
        background: #f2f8f3;
        color: #286342;
        font-size: 11px;
        line-height: 1.5;
      }

      .village-search.has-error .village-search-input {
        border-color: #c84b4b;
      }

      @media (max-width: 640px) {
        .village-search-results {
          max-height: 220px;
        }
      }

      .officer-password-field {
        position: relative;
        display: flex;
        align-items: center;
        width: 100%;
        min-width: 0;
      }

      .officer-password-field input {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        padding-right: 48px;
      }

      .officer-password-toggle {
        position: absolute;
        z-index: 2;
        top: 50%;
        right: 10px;
        transform: translateY(-50%);
        display: grid;
        place-items: center;
        width: 32px;
        height: 32px;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: transparent;
        color: #64746a;
        cursor: pointer;
      }

      .officer-password-toggle:hover {
        background: #edf4ef;
        color: #315d45;
      }

      .officer-password-toggle svg {
        width: 19px;
        height: 19px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
      }

      .officer-password-toggle .icon-eye-off {
        display: none;
      }

      .officer-password-toggle.is-visible .icon-eye {
        display: none;
      }

      .officer-password-toggle.is-visible .icon-eye-off {
        display: block;
      }

      .officer-password-feedback {
        display: block;
        margin-top: 5px;
        font-size: 12px;
      }

      .officer-password-feedback.is-error {
        color: #b42318;
      }

      .officer-password-feedback.is-success {
        color: #28734b;
      }
    
      /* Form edit memenuhi container modal tanpa card bersarang atau jarak dalam */
      .officer-edit-dialog {
        padding: 0 !important;
        overflow-x: hidden !important;
      }

      .officer-edit-dialog-header {
        padding: 30px 30px 0 !important;
        margin: 0 !important;
      }

      .officer-edit-form {
        width: 100% !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 30px !important;
        border: 0 !important;
        border-radius: 0 0 20px 20px !important;
        box-shadow: none !important;
        background: transparent !important;
        box-sizing: border-box !important;
      }

      .officer-edit-form::before,
      .officer-edit-form::after {
        display: none !important;
        content: none !important;
      }

      .officer-edit-form .officer-edit-dialog-actions {
        margin: 4px -30px -30px !important;
        padding: 18px 30px 24px !important;
        width: calc(100% + 60px) !important;
        box-sizing: border-box !important;
        border-top: 1px solid #edf1ee !important;
        background: #fff !important;
      }

      @media (max-width: 620px) {
        .officer-edit-dialog-header {
          padding: 22px 18px 0 !important;
        }

        .officer-edit-form {
          padding: 22px 18px !important;
        }

        .officer-edit-form .officer-edit-dialog-actions {
          margin: 4px -18px -22px !important;
          padding: 16px 18px 20px !important;
          width: calc(100% + 36px) !important;
        }
      }

</style>

    <script>
      (function () {
        let activeOfficerModal = null;
        let lastOfficerEditTrigger = null;

        function closeOfficerModal(modal) {
          if (!modal) return;
          modal.classList.remove('is-open');
          modal.setAttribute('aria-hidden', 'true');
          document.body.classList.remove('officer-modal-open');
          if (lastOfficerEditTrigger) lastOfficerEditTrigger.focus();
          lastOfficerEditTrigger = null;
          activeOfficerModal = null;
        }

        function openOfficerModal(trigger) {
          const modal = document.getElementById(trigger.dataset.modalTarget || '');
          if (!modal) return;

          if (activeOfficerModal) closeOfficerModal(activeOfficerModal);
          // Pindahkan modal ke body agar overlay menutupi sidebar dan tidak terpotong container.
          if (modal.parentElement !== document.body) document.body.appendChild(modal);
          activeOfficerModal = modal;
          lastOfficerEditTrigger = trigger;
          modal.classList.add('is-open');
          modal.setAttribute('aria-hidden', 'false');
          document.body.classList.add('officer-modal-open');

          // Tampilkan kembali label wilayah yang saat ini tersimpan pada akun petugas.
          const wrapper = modal.querySelector('[data-village-search]');
          if (wrapper) {
            const hidden = wrapper.querySelector('input[type="hidden"][name="id_kepala_desa"]');
            const input = wrapper.querySelector('.village-search-input');
            const info = wrapper.querySelector('.village-selected-info');
            const hint = wrapper.querySelector('.village-search-hint');
            if (hidden && input && hidden.value) {
              const option = wrapper.querySelector(
                '.village-search-option[data-value="' + CSS.escape(hidden.value) + '"]'
              );
              if (option) input.value = option.dataset.label || input.value;
              if (info) {
                info.textContent = 'Wilayah saat ini: ' + input.value;
                info.hidden = false;
              }
              if (hint) hint.hidden = true;
            }
          }

          const firstInput = modal.querySelector('input:not([type="hidden"])');
          if (firstInput) window.setTimeout(() => firstInput.focus(), 40);
        }

        function closeSearch(wrapper) {
          const results = wrapper.querySelector('.village-search-results');
          const input = wrapper.querySelector('.village-search-input');
          if (results) results.hidden = true;
          if (input) input.setAttribute('aria-expanded', 'false');
        }

        function filterSearch(wrapper) {
          const input = wrapper.querySelector('.village-search-input');
          const results = wrapper.querySelector('.village-search-results');
          const empty = wrapper.querySelector('.village-search-empty');
          if (!input || !results) return;

          const keyword = input.value.trim().toLocaleLowerCase('id');
          const options = Array.from(wrapper.querySelectorAll('.village-search-option'));
          let count = 0;

          options.forEach(function (option) {
            const haystack = ((option.dataset.search || '') + ' ' +
              (option.dataset.label || '')).toLocaleLowerCase('id');
            const visible = keyword === '' || haystack.includes(keyword);
            option.hidden = !visible;
            if (visible) count++;
          });

          if (empty) empty.hidden = count !== 0;
          results.hidden = false;
          input.setAttribute('aria-expanded', 'true');
        }

        // Delegasi event: elemen modal berada setelah script di dalam tabel,
        // sehingga listener tetap bekerja walaupun markup dibuat setelah script.
        document.addEventListener('click', function (event) {
          const editTrigger = event.target.closest('.officer-edit-open');
          if (editTrigger) {
            event.preventDefault();
            openOfficerModal(editTrigger);
            return;
          }

          const closeControl = event.target.closest('[data-modal-close]');
          if (closeControl) {
            closeOfficerModal(closeControl.closest('.officer-edit-modal'));
            return;
          }

          const passwordToggle = event.target.closest('.officer-password-toggle');
          if (passwordToggle) {
            const input = document.getElementById(passwordToggle.dataset.passwordTarget || '');
            if (!input) return;
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            passwordToggle.classList.toggle('is-visible', visible);
            passwordToggle.setAttribute(
              'aria-label',
              visible ? 'Sembunyikan password' : 'Tampilkan password'
            );
            passwordToggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
            return;
          }

          const option = event.target.closest('.village-search-option');
          if (option) {
            const wrapper = option.closest('[data-village-search]');
            if (!wrapper) return;
            const input = wrapper.querySelector('.village-search-input');
            const hidden = wrapper.querySelector('input[type="hidden"][name="id_kepala_desa"]');
            const info = wrapper.querySelector('.village-selected-info');
            const hint = wrapper.querySelector('.village-search-hint');

            if (hidden) hidden.value = option.dataset.value || '';
            if (input) {
              input.value = option.dataset.label || option.textContent.trim();
              input.setCustomValidity('');
              input.setAttribute('aria-expanded', 'false');
            }
            wrapper.classList.remove('has-error');
            if (info) {
              info.textContent = 'Wilayah terpilih: ' + (input ? input.value : '');
              info.hidden = false;
            }
            if (hint) hint.hidden = true;
            closeSearch(wrapper);
            return;
          }

          // Klik di luar dropdown menutup daftar hasil, tetapi tidak mengubah pilihan.
          if (!event.target.closest('[data-village-search]')) {
            document.querySelectorAll('[data-village-search]').forEach(closeSearch);
          }
        });

        document.addEventListener('focusin', function (event) {
          const input = event.target.closest('.village-search-input');
          if (input) filterSearch(input.closest('[data-village-search]'));
        });

        document.addEventListener('input', function (event) {
          if (event.target.matches('.village-search-input')) {
            const wrapper = event.target.closest('[data-village-search]');
            const hidden = wrapper.querySelector('input[type="hidden"][name="id_kepala_desa"]');
            const info = wrapper.querySelector('.village-selected-info');
            const hint = wrapper.querySelector('.village-search-hint');
            if (hidden) hidden.value = '';
            if (info) info.hidden = true;
            if (hint) hint.hidden = false;
            filterSearch(wrapper);
          }

          if (event.target.id === 'officer-password' ||
              event.target.id === 'officer-password-confirm') {
            const password = document.getElementById('officer-password');
            const confirmation = document.getElementById('officer-password-confirm');
            const feedback = document.getElementById('officer-password-feedback');
            if (!password || !confirmation || !feedback) return;

            const matches = confirmation.value === '' ||
              password.value === confirmation.value;
            confirmation.setCustomValidity(matches ? '' : 'Konfirmasi password tidak sama.');

            if (confirmation.value === '') {
              feedback.textContent = '';
              feedback.className = 'officer-password-feedback';
            } else {
              feedback.textContent = matches
                ? 'Password sudah sesuai.'
                : 'Konfirmasi password belum sama.';
              feedback.className = matches
                ? 'officer-password-feedback is-success'
                : 'officer-password-feedback is-error';
            }
          }
        });

        document.querySelectorAll('.officer-edit-form').forEach(function (form) {
          const newPassword = form.querySelector('input[name="password_petugas"]');
          const confirmPassword = form.querySelector('input[name="password_petugas_confirm"]');
          const feedback = form.querySelector('.officer-edit-password-feedback');
          if (!newPassword || !confirmPassword) return;

          function validateNewPassword() {
            let message = '';
            if (newPassword.value || confirmPassword.value) {
              if (newPassword.value.length < 8) message = 'Password baru minimal 8 karakter.';
              else if (newPassword.value !== confirmPassword.value) message = 'Konfirmasi password baru belum sama.';
            }
            confirmPassword.setCustomValidity(message);
            if (feedback) {
              feedback.textContent = message || (newPassword.value ? 'Konfirmasi password sesuai.' : '');
              feedback.className = 'officer-edit-password-feedback ' + (message ? 'is-error' : (newPassword.value ? 'is-success' : ''));
            }
            return !message;
          }
          newPassword.addEventListener('input', validateNewPassword);
          confirmPassword.addEventListener('input', validateNewPassword);
          form.addEventListener('submit', function (event) {
            if (!validateNewPassword()) {
              event.preventDefault();
              confirmPassword.reportValidity();
              confirmPassword.focus();
            }
          });
        });

        document.addEventListener('keydown', function (event) {
          if (event.target.matches('.village-search-input')) {
            const wrapper = event.target.closest('[data-village-search]');
            const results = wrapper.querySelector('.village-search-results');
            if (event.key === 'Escape') {
              closeSearch(wrapper);
            } else if (event.key === 'Enter' && results && !results.hidden) {
              const first = Array.from(wrapper.querySelectorAll('.village-search-option'))
                .find(option => !option.hidden);
              if (first) {
                event.preventDefault();
                first.click();
              }
            }
          }

          if (!activeOfficerModal) return;
          if (event.key === 'Escape') {
            closeOfficerModal(activeOfficerModal);
            return;
          }

          if (event.key === 'Tab') {
            const focusable = Array.from(activeOfficerModal.querySelectorAll(
              'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href]'
            )).filter(element => element.offsetParent !== null);
            if (!focusable.length) return;

            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
              event.preventDefault();
              last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
              event.preventDefault();
              first.focus();
            }
          }
        });

        document.addEventListener('submit', function (event) {
          const form = event.target;

          // Pastikan pilihan Kepala Desa benar-benar dipilih dari daftar.
          const wrappers = Array.from(form.querySelectorAll('[data-village-search]'));
          for (const wrapper of wrappers) {
            const hidden = wrapper.querySelector('input[type="hidden"][name="id_kepala_desa"]');
            const input = wrapper.querySelector('.village-search-input');
            if (hidden && !hidden.value) {
              event.preventDefault();
              wrapper.classList.add('has-error');
              if (input) {
                input.setCustomValidity('Pilih Kepala Desa dari hasil pencarian.');
                input.reportValidity();
                input.focus();
              }
              return;
            }
            if (input) input.setCustomValidity('');
          }

          if (form.id === 'officer-create-form') {
            const password = document.getElementById('officer-password');
            const confirmation = document.getElementById('officer-password-confirm');
            if (password && confirmation && password.value !== confirmation.value) {
              event.preventDefault();
              confirmation.setCustomValidity('Konfirmasi password tidak sama.');
              confirmation.reportValidity();
              confirmation.focus();
            }
          }
        });

      })();
    </script>
    <div class="table-wrap"><table><thead><tr><th>Petugas</th><th>Username</th><th>Kecamatan</th><th>Kepala Desa</th><th>Perbarui data</th><th>Hapus</th></tr></thead><tbody>
      <?php if (!$officers): ?><tr><td colspan="6" class="empty">Belum ada akun petugas.</td></tr><?php endif; ?>
      <?php foreach ($officers as $officer): ?><tr>
        <td><strong><?= h($officer['nama']) ?></strong><small class="cell-sub"><?= h($officer['nama_desa'] ?? '—') ?></small></td>
        <td><?= h($officer['username']) ?></td>
        <td><?= h($officer['kecamatan_desa'] ?? '—') ?><small class="cell-sub"><?= h($officer['kabupaten_desa'] ?? '') ?></small></td>
        <td><?= h($officer['nama_kepala_desa'] ?? '—') ?></td>
        <td>
          <button
            class="btn tiny secondary officer-edit-open"
            type="button"
            data-modal-target="officer-edit-modal-<?= h($officer['id_user']) ?>"
            aria-haspopup="dialog"
          >Edit</button>

          <div
            class="officer-edit-modal"
            id="officer-edit-modal-<?= h($officer['id_user']) ?>"
            aria-hidden="true"
          >
            <div class="officer-edit-modal-backdrop" data-modal-close></div>
            <section class="officer-edit-dialog" role="dialog" aria-modal="true"
                     aria-labelledby="officer-edit-title-<?= h($officer['id_user']) ?>">
              <header class="officer-edit-dialog-header">
                <div>
                  <p class="eyebrow">MANAJEMEN PETUGAS</p>
                  <h2 id="officer-edit-title-<?= h($officer['id_user']) ?>">Edit akun petugas</h2>
                  <p>Perbarui informasi akun dan wilayah tugas petugas.</p>
                </div>
                <button type="button" class="officer-edit-close" aria-label="Tutup jendela" data-modal-close>&times;</button>
              </header>

            <form method="post" class="officer-edit-form">
              <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="update_officer"><input type="hidden" name="id_petugas" value="<?= h($officer['id_user']) ?>">
              <label>Nama<input name="nama_petugas" value="<?= h($officer['nama']) ?>" maxlength="100" required></label>
              <label>Username<input name="username_petugas" value="<?= h($officer['username']) ?>" maxlength="50" pattern="[A-Za-z0-9_.-]+" required></label>
              <label>Password baru (opsional)
                <div class="password-field officer-password-field">
                  <input id="officer-edit-password-<?= h($officer['id_user']) ?>" type="password" name="password_petugas" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengganti">
                  <button class="password-toggle officer-password-toggle" type="button" data-password-target="officer-edit-password-<?= h($officer['id_user']) ?>" aria-label="Tampilkan password" aria-pressed="false">
                    <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg>
                  </button>
                </div>
              </label>

              <label>Konfirmasi password baru
                <div class="password-field officer-password-field">
                  <input id="officer-edit-password-confirm-<?= h($officer['id_user']) ?>" type="password" name="password_petugas_confirm" minlength="8" autocomplete="new-password" placeholder="Ulangi password baru">
                  <button class="password-toggle officer-password-toggle" type="button" data-password-target="officer-edit-password-confirm-<?= h($officer['id_user']) ?>" aria-label="Tampilkan password" aria-pressed="false">
                    <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg>
                  </button>
                </div>
                <small class="officer-edit-password-feedback" aria-live="polite"></small>
              </label>

              <label>Kepala Desa / wilayah tugas
                <div class="village-search" data-village-search>
                  <input
                    type="text"
                    class="village-search-input"
                    placeholder="Cari nama desa, kecamatan, atau kabupaten..."
                    autocomplete="off"
                    aria-label="Cari Kepala Desa atau wilayah tugas"
                    aria-expanded="false"
                    value="<?php
                      $currentVillage = null;
                      foreach ($verifiedVillages as $candidate) {
                        if ((int)$officer['id_kepala_desa'] === (int)$candidate['id_user']) {
                          $currentVillage = $candidate;
                          break;
                        }
                      }
                      echo $currentVillage
                        ? h(trim(($currentVillage['nama_desa'] ?? '') . ' · ' . ($currentVillage['kecamatan_desa'] ?? '') . ', ' . ($currentVillage['kabupaten_desa'] ?? '')))
                        : '';
                    ?>"
                    required
                  >
                  <input type="hidden" name="id_kepala_desa" value="<?= h($officer['id_kepala_desa']) ?>">
                  <div class="village-search-results" role="listbox" hidden>
                    <?php foreach ($verifiedVillages as $village):
                      $villageLabel = trim(
                        ($village['nama_desa'] ?? '') . ' · ' .
                        ($village['kecamatan_desa'] ?? '') . ', ' .
                        ($village['kabupaten_desa'] ?? '')
                      );
                      $villageSearchText = implode(' ', [
                        $village['nama_desa'] ?? '',
                        $village['kecamatan_desa'] ?? '',
                        $village['kabupaten_desa'] ?? '',
                        $village['provinsi_desa'] ?? ''
                      ]);
                    ?>
                      <button
                        type="button"
                        class="village-search-option"
                        role="option"
                        data-value="<?= h($village['id_user']) ?>"
                        data-label="<?= h($villageLabel) ?>"
                        data-search="<?= h($villageSearchText) ?>"
                      >
                        <strong><?= h($village['nama_desa'] ?? 'Nama desa tidak tersedia') ?></strong>
                        <span>
                          <?= h($village['kecamatan_desa'] ?? '—') ?> ·
                          <?= h($village['kabupaten_desa'] ?? '—') ?>
                          <?= !empty($village['provinsi_desa']) ? ' · ' . h($village['provinsi_desa']) : '' ?>
                        </span>
                      </button>
                    <?php endforeach; ?>
                    <p class="village-search-empty" hidden>Tidak ada Kepala Desa yang cocok dengan pencarian.</p>
                  </div>
                  <small class="village-search-hint">Ketik nama desa, kecamatan, kabupaten, atau provinsi untuk mencari.</small>
                  <div class="village-selected-info" hidden></div>
                </div>
              </label>
              <div class="officer-edit-dialog-actions">
                <button class="btn secondary" type="button" data-modal-close>Batal</button>
                <button class="btn primary" type="submit">Simpan perubahan</button>
              </div>
            </form>
            </section>
          </div>
        </td>
        <td><form method="post" onsubmit="return confirm('Hapus akun petugas ini?')" ><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="delete_officer"><input type="hidden" name="id_petugas" value="<?= h($officer['id_user']) ?>"><button class="btn tiny danger-outline" type="submit">Hapus</button></form></td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
</section>

<?php elseif ($page === 'village_history'): ?>
<section class="content-card">
  <div class="section-heading"><div>
    <p class="eyebrow">RIWAYAT PENDAFTARAN</p>
    <h2>Akun Kepala Desa</h2>
    <p>Seluruh pendaftaran akun Kepala Desa yang diterima, ditolak, atau masih menunggu verifikasi, termasuk dokumen yang diunggah saat registrasi.</p>
  </div></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Nama</th><th>Username</th><th>Wilayah</th><th>Identitas/SK</th><th>Lampiran Dokumen</th><th>Status</th><th>Catatan</th></tr></thead>
    <tbody>
    <?php if (!$villageAccountHistory): ?><tr><td colspan="7" class="empty">Belum ada riwayat pendaftaran akun Kepala Desa.</td></tr><?php endif; ?>
    <?php foreach ($villageAccountHistory as $account): ?>
      <?php $accountRegistrationDocuments = array_values(array_filter($villageRegistrationDocuments, static fn($doc) => (int)($doc['id_user'] ?? 0) === (int)$account['id_user'])); ?>
      <tr>
        <td><strong><?= h($account['nama']) ?></strong></td>
        <td><?= h($account['username']) ?></td>
        <td><?= h(implode(', ', array_filter([$account['nama_desa'], $account['kecamatan_desa'], $account['kabupaten_desa'], $account['provinsi_desa']]))) ?></td>
        <td><?= h($account['nomor_identitas_desa'] ?? '—') ?></td>
        <td>
          <?php if (!$accountRegistrationDocuments): ?>
            <span class="muted-text">Belum ada lampiran</span>
          <?php else: ?>
            <div class="admin-evidence-list">
              <?php foreach ($accountRegistrationDocuments as $doc): ?>
                <?php if (!empty($doc['signed_url'])): ?>
                  <a href="<?= h($doc['signed_url']) ?>" target="_blank" rel="noopener noreferrer">↗ <?= h($doc['nama_asli'] ?? 'Lihat dokumen') ?></a>
                <?php else: ?>
                  <span><?= h($doc['nama_asli'] ?? 'Dokumen') ?> <small>(tautan dokumen tidak tersedia)</small></span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </td>
        <td><span class="status <?= h(($account['status_verifikasi'] ?? '') === 'terverifikasi' ? 'success' : (($account['status_verifikasi'] ?? '') === 'ditolak' ? 'danger' : 'warning')) ?>"><?= h(ucfirst($account['status_verifikasi'] ?? 'menunggu')) ?></span></td>
        <td><?= nl2br(h($account['catatan_verifikasi'] ?? '—')) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<?php elseif ($page === 'detail'): ?>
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
<?php if ($user['role'] === 'admin_pakar'): ?>
  <section class="content-card">
    <div class="section-heading"><div><p class="eyebrow">DOKUMEN PERSYARATAN</p><h2>Bukti berkas pengajuan</h2><p>Dokumen yang diunggah pemohon mandiri atau Kepala Desa saat mengirim permohonan.</p></div></div>
    <?php if (!$uploadedApplicationDocuments): ?>
      <p class="muted-text">Belum ada bukti berkas yang tersimpan untuk permohonan ini.</p>
    <?php else: ?>
      <div class="table-wrap"><table><thead><tr><th>Nama berkas</th><th>Diunggah oleh</th><th>Format</th><th>Ukuran</th><th>Tanggal unggah</th><th>Aksi</th></tr></thead><tbody>
      <?php foreach ($uploadedApplicationDocuments as $uploadedDocument): ?>
        <tr>
          <td><strong><?= h($uploadedDocument['nama_asli']) ?></strong></td>
          <td><?= h($uploadedDocument['nama_pengunggah'] ?? 'Pemohon / Kepala Desa') ?></td>
          <td><?= h(strtoupper(pathinfo((string)$uploadedDocument['nama_asli'], PATHINFO_EXTENSION))) ?></td>
          <td><?= h(number_format(((int)$uploadedDocument['ukuran_bytes']) / 1024, 1, ',', '.')) ?> KB</td>
          <td><?= h(date('d-m-Y H:i', strtotime($uploadedDocument['tanggal_upload']))) ?></td>
          <td><?php if (!empty($uploadedDocument['signed_url'])): ?><a class="btn tiny secondary" href="<?= h($uploadedDocument['signed_url']) ?>" target="_blank" rel="noopener noreferrer">Lihat berkas</a><?php else: ?><span class="muted-text">Berkas tidak dapat dibuka</span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>
<?php endif; ?>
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
    <p><strong>Kategori kerentanan:</strong> <?= h(preg_replace('/^PRI/', 'P', (string)($analysis['kode_prioritas'] ?? '—'))) ?></p>
    <?php $priorityDecision = priority_assistance_status($analysis['kode_prioritas'] ?? null); ?>
    <div class="result-reason">
      <strong><?= h($priorityDecision['label']) ?></strong>
      <p><?= h($priorityDecision['keterangan']) ?></p>
      <p class="muted-text">Kategori kerentanan adalah hasil estimasi sistem, bukan keputusan final penetapan penerima bantuan.</p>
    </div>
    <?php if (($analysis['skor_total'] ?? null) !== null): ?><p><strong>Total skor kerentanan:</strong> <?= h($analysis['skor_total']) ?>/100</p><?php endif; ?>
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

<?php endif; ?>
    <footer class="footer">Sahabat Bansos · Prototipe tugas kuliah · Data demo untuk pengujian lokal</footer>
  </main>
</div>

<?php endif; ?>
<script src="assets/js/app.js"></script>
</body></html>

<?php endif; ?>
