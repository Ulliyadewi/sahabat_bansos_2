<?php
/** layout/app_start.php — kerangka setelah login: sidebar, topbar, dan pesan flash/error. */
?>
<div class="app-shell">
  <aside class="sidebar">
    <a class="brand" href="index.php"><span class="brand-mark">SB</span><span>Sahabat Bansos</span></a>
    <div class="side-caption">MENU UTAMA</div>
    <nav>
      <a class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard"><span>▦</span> Dashboard</a>
      <a class="nav-link <?= $page === 'history' ? 'active' : '' ?>" href="index.php?page=history"><span>◷</span> Riwayat Pengajuan</a>
      <?php if ($user['role'] === 'petugas'): ?>
        <a class="nav-link <?= $page === 'survey' ? 'active' : '' ?>" href="index.php?page=dashboard#survei"><span>⌕</span> Tugas Survei</a>
      <?php endif; ?>
      <?php if ($user['role'] === 'admin_pakar'): ?>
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
    <header class="topbar">
      <div>
        <?php $displayRoleName = ($user['role'] === 'masyarakat' && ($user['jenis_akun'] ?? 'warga') === 'kepala_desa') ? 'Kepala Desa' : $roleNames[$user['role']]; ?>
        <div class="breadcrumb">Sahabat Bansos <span>/</span> <?= h($displayRoleName) ?></div>
        <h1><?= h(page_title($page)) ?></h1>
      </div>
      <div class="user-pill">
        <div class="avatar"><?= h(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></div>
        <div><strong><?= h($user['nama']) ?></strong><small><?= h($displayRoleName) ?></small></div>
      </div>
    </header>
    <?php if ($flash): ?><div class="alert toast-source <?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div><?php endif; ?>
    <?php if ($loginError): ?><div class="alert toast-source danger" role="alert"><?= h($loginError) ?></div><?php endif; ?>
