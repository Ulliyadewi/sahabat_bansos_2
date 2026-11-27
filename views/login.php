<?php /** login.php — halaman login. */ ?>
<div class="login-shell">
  <div class="login-intro">
    <div class="brand large"><span class="brand-mark">SB</span><span>Sahabat Bansos</span></div>
    <p class="eyebrow">SISTEM PAKAR BANTUAN SOSIAL</p>
    <h1>Data terverifikasi.<br><em>Keputusan lebih terarah.</em></h1>
    <p class="intro-copy">Portal pengajuan, survei lapangan, dan peninjauan hasil bantuan sosial dalam satu alur.</p>
    <div class="login-steps"><span>01 · Ajukan</span><span>02 · Survei</span><span>03 · Tinjau</span></div>
  </div>

  <div class="login-card">
    <p class="eyebrow"><?= $page === 'register' ? 'PENDAFTARAN AKUN' : 'SELAMAT DATANG' ?></p>
    <h2><?= $page === 'register' ? 'Daftar akun Sahabat Bansos' : 'Masuk ke akun' ?></h2>
    <p class="muted-text"><?= $page === 'register' ? 'Pilih jenis akun sesuai jalur pengajuan yang akan digunakan.' : 'Login untuk mengajukan dan memantau permohonan bantuan.' ?></p>
    <?php if ($flash): ?><div class="alert <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
    <?php if ($loginError): ?><div class="alert danger"><?= h($loginError) ?></div><?php endif; ?>

    <?php if ($page === 'register'): ?>
      <form method="post" action="index.php?page=register" class="stack">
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
          <p class="tiny muted-text">Data berikut akan diperiksa Admin sebelum akun kepala desa dapat digunakan.</p>
          <label>Nama desa / kelurahan<input name="nama_desa" maxlength="100"></label>
          <label>Kecamatan<input name="kecamatan_desa" maxlength="100"></label>
          <label>Kabupaten / kota<input name="kabupaten_desa" maxlength="100"></label>
          <label>Provinsi<input name="provinsi_desa" maxlength="100"></label>
          <label>Nomor identitas / SK kepala desa<input name="nomor_identitas_desa" maxlength="100" placeholder="Nomor SK atau identitas jabatan"></label>
        </div>
        <label>Username<input name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.-]+" autocomplete="username" required placeholder="Buat username"></label>
        <label>Password<input name="password" type="password" minlength="8" autocomplete="new-password" required placeholder="Minimal 8 karakter"></label>
        <label>Ulangi password<input name="password_confirm" type="password" minlength="8" autocomplete="new-password" required placeholder="Ulangi password"></label>
        <button class="btn primary full" type="submit">Buat akun <span>→</span></button>
      </form>
      <script>
        (function(){
          const select=document.getElementById('jenis-akun');
          const box=document.getElementById('data-desa');
          const fields=box.querySelectorAll('input');
          function sync(){const head=select.value==='kepala_desa';box.hidden=!head;fields.forEach(el=>el.required=head);}
          select.addEventListener('change',sync);sync();
        })();
      </script>
      <p class="tiny muted-text"><a href="index.php?page=login">Sudah punya akun? Masuk</a></p>
    <?php else: ?>
      <form method="post" action="index.php?page=login" class="stack">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="login">
        <label>Username<input name="username" autocomplete="username" required placeholder="Masukkan username"></label>
        <label>Password<input name="password" type="password" autocomplete="current-password" required placeholder="Masukkan password"></label>
        <button class="btn primary full" type="submit">Masuk <span>→</span></button>
      </form>
      <p class="tiny muted-text"><a href="index.php?page=register">Belum punya akun? Daftar di sini</a></p>
      
      <p class="tiny muted-text">Untuk demo lokal. Password pada data SQL awal belum di-hash.</p>
    <?php endif; ?>
  </div>
</div>
