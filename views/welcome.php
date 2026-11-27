<?php /** welcome.php — landing page publik dan pencarian status permohonan. */ ?>
<main class="landing-page">
  <nav class="landing-nav">
    <a class="brand" href="index.php"><span class="brand-mark">SB</span><span>Sahabat Bansos</span></a>
    <div class="landing-nav-links">
      <a href="#tentang">Tentang Kami</a>
      <a href="#layanan">Layanan</a>
      <a href="#alur">Alur Pengajuan</a>
      <a href="#kategori">Kategori Penilaian</a>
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
      <div class="hero-orb">SB</div>
      <div class="hero-note note-one">✓ Data aman dan tercatat</div>
      <div class="hero-note note-two">Pantau proses kapan saja</div>
    </div>
  </section>

  <section class="landing-section" id="tentang">
    <div class="landing-heading"><p class="eyebrow">TENTANG KAMI</p><h2>Mengenal Lebih Dekat Sahabat Bansos</h2><p>Teknologi Informasi untuk Mendukung Pengelolaan Bantuan Sosial.</p></div>
    <p>Sahabat Bansos merupakan platform digital untuk mengelola permohonan bantuan sosial melalui pendataan dan analisis kondisi sosial ekonomi masyarakat. Dengan metode Forward Chaining, data hasil survei diolah menjadi fakta dan kesimpulan berdasarkan aturan yang telah ditentukan sebagai bahan pertimbangan Admin/Pakar.</p>
    <div class="landing-cards"><article class="landing-card"><h3>Visi</h3><p>Mendukung pengelolaan bantuan sosial yang lebih terstruktur, transparan, dan berbasis data.</p></article><article class="landing-card"><h3>Misi</h3><p>Mempermudah pengajuan, mendukung survei sistematis, dan meningkatkan keterlacakan hasil pemeriksaan.</p></article></div>
  </section>

  <section class="landing-section status-section" id="status">
    <div class="section-heading landing-heading">
      <div>
        <p class="eyebrow">LACAK PERMOHONAN</p>
        <h2>Cek status pengajuan</h2>
      </div>
      <p class="muted-text">Masukkan kode pengajuan yang kamu terima setelah mengirim permohonan.</p>
    </div>
    <form class="status-search" method="get" action="index.php">
      <input type="hidden" name="page" value="welcome">
      <label for="kode_pengajuan">Kode pengajuan</label>
      <div class="status-input-row">
        <input id="kode_pengajuan" name="kode_pengajuan" type="text" value="<?= h($statusCode) ?>" placeholder="Contoh: SB-20261104-000001" maxlength="30" required>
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
</main>
