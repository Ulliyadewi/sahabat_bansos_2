<?php
/** dashboard.php — dashboard untuk ketiga peran (masyarakat, petugas, admin_pakar). */
$rows     = fetch_dashboard_rows($pdo, $user);
$pending  = count(array_filter($rows, fn($r) => in_array($r['status'], ['menunggu_persetujuan', 'menunggu_petugas', 'sedang_disurvei', 'menunggu_analisis', 'perlu_perbaikan'], true)));
$approved = count(array_filter($rows, fn($r) => $r['status'] === 'hasil_tersedia'));

$displayRole = ($user['role'] === 'masyarakat' && ($user['jenis_akun'] ?? 'warga') === 'kepala_desa') ? 'Kepala Desa' : $roleNames[$user['role']];
$bannerText = [
    'masyarakat'  => ($user['jenis_akun'] ?? 'warga') === 'kepala_desa' ? 'Ajukan bantuan atas nama warga di wilayah desa yang telah diverifikasi.' : 'Ajukan permohonan secara mandiri dan pantau perkembangannya di sini.',
    'petugas'     => 'Kelola tugas lapangan, lengkapi data, lalu kirim hasil survei untuk ditinjau.',
    'admin_pakar' => 'Tinjau hasil survei dan ambil keputusan berdasarkan aturan sistem pakar.',
];
?>
<section class="welcome-banner">
  <div>
    <p class="eyebrow">PANEL <?= h(mb_strtoupper($displayRole)) ?></p>
    <h2>Halo, <?= h(explode(' ', $user['nama'])[0]) ?></h2>
    <p><?= h($bannerText[$user['role']]) ?></p>
  </div>
  <div class="banner-mark">SB</div>
</section>

<section class="stats-grid">
  <div class="stat-card"><span class="stat-icon purple">▦</span><span class="stat-label">Total permohonan</span><strong><?= count($rows) ?></strong><small>Data sesuai panel kamu</small></div>
  <div class="stat-card"><span class="stat-icon orange">◷</span><span class="stat-label"><?= $user['role'] === 'masyarakat' ? 'Dalam proses' : ($user['role'] === 'admin_pakar' ? 'Menunggu persetujuan / tinjauan' : 'Perlu ditangani') ?></span><strong><?= $pending ?></strong><small>Belum selesai seluruhnya</small></div>
  <div class="stat-card"><span class="stat-icon blue">✓</span><span class="stat-label">Hasil disetujui</span><strong><?= $approved ?></strong><small>Sudah ditinjau Admin/Pakar</small></div>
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
    <?php require __DIR__ . '/partials/application_table.php'; ?>
  </section>

<?php elseif ($user['role'] === 'petugas'): ?>
  <section class="content-card" id="survei">
    <div class="section-heading"><div>
      <p class="eyebrow">DAFTAR KERJA</p><h2>Permohonan dan tugas survei</h2>
      <p>Ambil permohonan yang belum memiliki petugas, atau lanjutkan survei yang sudah menjadi tugasmu.</p>
    </div></div>
    <div class="filter-bar">
      <label>Filter tugas
        <select id="survey-status-filter">
          <option value="">Semua tugas aktif</option>
          <option value="menunggu_petugas">Belum diambil</option>
          <option value="sedang_disurvei">Sedang disurvei</option>
          <option value="menunggu_analisis">Menunggu Admin</option>
          <option value="perlu_perbaikan">Perlu perbaikan</option>
        </select>
      </label>
    </div>
    <?php require __DIR__ . '/partials/application_table.php'; ?>
  </section>

<?php else: ?>
  <section class="content-card" id="petugas">
    <div class="section-heading"><div><p class="eyebrow">MANAJEMEN PETUGAS</p><h2>Buat akun petugas desa</h2><p>Setiap petugas memiliki akun sendiri dan terhubung ke satu akun Kepala Desa terverifikasi.</p></div></div>
    <form method="post" class="application-form">
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="create_officer">
      <label>Nama petugas<input name="nama_petugas" maxlength="100" required></label>
      <label>Username<input name="username_petugas" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.-]{3,50}" required></label>
      <label>Password awal<input type="password" name="password_petugas" minlength="8" required></label>
      <label>Akun Kepala Desa
        <select name="id_kepala_desa" required><option value="">Pilih desa</option>
          <?php foreach ($verifiedVillages as $village): ?>
            <option value="<?= h($village['id_user']) ?>"><?= h($village['nama_desa'].' — '.$village['nama'].' ('.$village['kecamatan_desa'].', '.$village['kabupaten_desa'].')') ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn primary" type="submit">Buat akun petugas</button>
    </form>
    <h3>Daftar petugas</h3>
    <div class="table-wrap"><table><thead><tr><th>Nama</th><th>Username</th><th>Desa</th><th>Kepala Desa</th></tr></thead><tbody>
    <?php foreach ($officers as $officer): ?><tr><td><?= h($officer['nama']) ?></td><td><?= h($officer['username']) ?></td><td><?= h($officer['nama_desa'] ?? 'Belum dipetakan') ?></td><td><?= h($officer['nama_kepala_desa'] ?? '—') ?></td></tr><?php endforeach; ?>
    <?php if (!$officers): ?><tr><td colspan="4">Belum ada akun petugas.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
  <section class="content-card">
    <div class="section-heading"><div><p class="eyebrow">VERIFIKASI AKUN</p><h2>Pendaftaran kepala desa</h2><p>Periksa identitas wilayah sebelum memberikan akses pengajuan melalui desa.</p></div></div>
    <?php if (!$pendingVillageAccounts): ?>
      <p class="muted-text">Tidak ada pendaftaran akun kepala desa yang menunggu verifikasi.</p>
    <?php else: ?>
      <div class="table-wrap"><table><thead><tr><th>Nama akun</th><th>Username</th><th>Wilayah</th><th>Nomor identitas / SK</th><th>Keputusan</th></tr></thead><tbody>
      <?php foreach ($pendingVillageAccounts as $account): ?>
        <tr><td><strong><?= h($account['nama']) ?></strong></td><td><?= h($account['username']) ?></td><td><?= h($account['nama_desa']) ?>, <?= h($account['kecamatan_desa']) ?>, <?= h($account['kabupaten_desa']) ?>, <?= h($account['provinsi_desa']) ?></td><td><?= h($account['nomor_identitas_desa']) ?></td><td>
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
    <?php require __DIR__ . '/partials/application_table.php'; ?>
  </section>
  <div class="note-strip"><span>ⓘ</span><p><strong>Catatan:</strong> hasil Forward Chaining adalah rekomendasi sistem. Persetujuan tetap dilakukan Admin/Pakar. Rule yang tersedia saat ini hanya RL01–RL03 sesuai database yang kamu kirim.</p></div>
<?php endif; ?>
