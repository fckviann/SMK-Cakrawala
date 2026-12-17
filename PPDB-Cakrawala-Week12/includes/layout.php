<?php
declare(strict_types=1);

function nav_active(array $files): string
{
    $current = basename((string)($_SERVER['PHP_SELF'] ?? ''));
    return in_array($current, $files, true) ? ' active' : '';
}

function brand_mark_svg(): string
{
    return '<svg class="brand-icon" viewBox="0 0 28 28" width="28" height="28" fill="none" aria-hidden="true">'
        . '<rect width="28" height="28" rx="6" fill="currentColor" opacity="0.14"/>'
        . '<path d="M5 12L14 7L23 12L14 17L5 12Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>'
        . '<path d="M8.5 14.5V19C8.5 20.4 11 21.5 14 21.5C17 21.5 19.5 20.4 19.5 19V14.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>'
        . '</svg>';
}

function page_header(string $title, bool $admin = false): void
{
    global $config;
    $u = auth_user();
    $f = flash();
    $GLOBALS['_ppdb_layout_mode'] = ($admin && $u) ? 'admin' : ($admin ? 'admin_auth' : 'public');
    $tahun = setting('tahun_ajaran', '2027/2028');
    $appName = (string)($config['app_name'] ?? 'PPDB Cakrawala');
    $sekolah = (string)($config['sekolah'] ?? 'SMK Cakrawala');
    ?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> — <?= e($appName) ?> | <?= e($sekolah) ?></title>
  <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body class="layout-<?= e($GLOBALS['_ppdb_layout_mode']) ?>">
<?php if ($admin && $u): $r = $u['role']; ?>
<div class="admin-shell" id="admin-shell">
  <aside class="sidebar" id="admin-sidebar" aria-label="Navigasi Administrasi">
    <div class="sidebar-brand">
      <a href="<?= e(url('admin/')) ?>" class="brand-link">
        <?= brand_mark_svg() ?>
        <span class="brand-text">
          <strong><?= e($appName) ?></strong>
          <small><?= e($sekolah) ?> · Admin</small>
        </span>
      </a>
      <button type="button" class="sidebar-close" data-sidebar-close aria-label="Tutup menu">&times;</button>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-group">
        <span class="nav-label">Utama</span>
        <a class="nav-item<?= nav_active(['index.php']) ?>" href="<?= e(url('admin/')) ?>">Dashboard</a>
      </div>

      <?php if (in_array($r, ['superadmin', 'panitia'], true)): ?>
      <div class="nav-group">
        <span class="nav-label">Penerimaan</span>
        <a class="nav-item<?= nav_active(['pendaftar.php', 'detail.php']) ?>" href="<?= e(url('admin/pendaftar.php')) ?>">Data Pendaftar</a>
        <a class="nav-item<?= nav_active(['seleksi.php']) ?>" href="<?= e(url('admin/seleksi.php')) ?>">Seleksi &amp; Pengumuman</a>
        <a class="nav-item<?= nav_active(['export.php']) ?>" href="<?= e(url('admin/export.php')) ?>">Ekspor CSV</a>
      </div>
      <?php endif; ?>

      <?php if (in_array($r, ['superadmin', 'keuangan'], true)): ?>
      <div class="nav-group">
        <span class="nav-label">Keuangan</span>
        <a class="nav-item<?= nav_active(['pembayaran.php']) ?>" href="<?= e(url('admin/pembayaran.php')) ?>">Rekap Pembayaran</a>
      </div>
      <?php endif; ?>

      <?php if ($r === 'superadmin'): ?>
      <div class="nav-group">
        <span class="nav-label">Pengaturan</span>
        <a class="nav-item<?= nav_active(['jurusan.php']) ?>" href="<?= e(url('admin/jurusan.php')) ?>">Jurusan &amp; Kuota</a>
        <a class="nav-item<?= nav_active(['gelombang.php']) ?>" href="<?= e(url('admin/gelombang.php')) ?>">Gelombang</a>
        <a class="nav-item<?= nav_active(['pengguna.php']) ?>" href="<?= e(url('admin/pengguna.php')) ?>">Pengguna &amp; Peran</a>
        <a class="nav-item<?= nav_active(['log.php']) ?>" href="<?= e(url('admin/log.php')) ?>">Audit Log</a>
      </div>
      <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
      <div class="user-chip">
        <span class="user-avatar"><?= e(strtoupper(mb_substr($u['nama'], 0, 1))) ?></span>
        <div class="user-meta">
          <strong><?= e($u['nama']) ?></strong>
          <small><?= e($u['role']) ?> · <?= e($u['username']) ?></small>
        </div>
      </div>
      <div class="sidebar-actions">
        <a class="sidebar-link" href="<?= e(url('')) ?>">Portal Publik</a>
        <a class="sidebar-link sidebar-link-logout" href="<?= e(url('admin/logout.php')) ?>">Keluar</a>
      </div>
    </div>
  </aside>

  <div class="sidebar-backdrop" data-sidebar-close></div>

  <div class="admin-main">
    <header class="admin-topbar">
      <div class="topbar-left">
        <button type="button" class="menu-toggle" data-sidebar-toggle aria-label="Buka menu navigasi">
          <span></span><span></span><span></span>
        </button>
        <h1 class="topbar-title"><?= e($title) ?></h1>
      </div>
      <div class="topbar-right">
        <span class="meta-pill">TA <?= e($tahun) ?></span>
        <span class="role-pill"><?= e(ucfirst($u['role'])) ?></span>
      </div>
    </header>
    <main class="admin-content">
      <?php if ($f): ?>
        <div class="alert alert-<?= e($f[0]) ?>" role="alert"><?= e($f[1]) ?></div>
      <?php endif; ?>
<?php elseif ($admin): ?>
  <header class="site-header no-print">
    <div class="container header-inner">
      <a class="site-brand" href="<?= e(url('')) ?>">
        <?= brand_mark_svg() ?>
        <span class="brand-text">
          <strong><?= e($appName) ?></strong>
          <small><?= e($sekolah) ?></small>
        </span>
      </a>
      <nav class="site-nav">
        <a class="site-nav-link" href="<?= e(url('')) ?>">Kembali ke Beranda</a>
      </nav>
    </div>
  </header>
  <main class="auth-shell">
    <?php if ($f): ?>
      <div class="alert alert-<?= e($f[0]) ?>" role="alert"><?= e($f[1]) ?></div>
    <?php endif; ?>
<?php else: ?>
  <header class="site-header no-print">
    <div class="container header-inner">
      <a class="site-brand" href="<?= e(url('')) ?>">
        <?= brand_mark_svg() ?>
        <span class="brand-text">
          <strong><?= e($appName) ?></strong>
          <small><?= e($sekolah) ?></small>
        </span>
      </a>
      <nav class="site-nav" aria-label="Navigasi Utama">
        <a class="site-nav-link<?= nav_active(['index.php']) ?>" href="<?= e(url('')) ?>">Beranda</a>
        <a class="site-nav-link<?= nav_active(['daftar.php']) ?>" href="<?= e(url('daftar.php')) ?>">Pendaftaran</a>
        <a class="site-nav-link<?= nav_active(['cek-status.php']) ?>" href="<?= e(url('cek-status.php')) ?>">Cek Status</a>
        <a class="site-nav-link site-nav-admin" href="<?= e(url($u ? 'admin/' : 'admin/login.php')) ?>"><?= $u ? 'Dashboard' : 'Portal Admin' ?></a>
      </nav>
    </div>
  </header>
  <main class="site-main">
    <div class="container">
      <?php if ($f): ?>
        <div class="alert alert-<?= e($f[0]) ?>" role="alert"><?= e($f[1]) ?></div>
      <?php endif; ?>
<?php endif;
}

function page_footer(): void
{
    global $config;
    $mode = $GLOBALS['_ppdb_layout_mode'] ?? 'public';
    $appName = (string)($config['app_name'] ?? 'PPDB Cakrawala');
    $sekolah = (string)($config['sekolah'] ?? 'SMK Cakrawala');
    ?>
<?php if ($mode === 'admin'): ?>
    </main>
    <footer class="admin-footer no-print">
      <span>&copy; <?= date('Y') ?> <?= e($appName) ?> — <?= e($sekolah) ?></span>
      <span>Sistem Penerimaan Peserta Didik Baru</span>
    </footer>
  </div>
</div>
<?php elseif ($mode === 'admin_auth'): ?>
  </main>
  <footer class="site-footer no-print">
    <div class="container footer-inner">
      <span>&copy; <?= date('Y') ?> <?= e($appName) ?> — <?= e($sekolah) ?></span>
      <span>Portal Administrasi Panitia PPDB</span>
    </div>
  </footer>
<?php else: ?>
    </div>
  </main>
  <footer class="site-footer no-print">
    <div class="container footer-inner">
      <span>&copy; <?= date('Y') ?> <?= e($appName) ?> — <?= e($sekolah) ?></span>
      <span>Tahun Ajaran <?= e(setting('tahun_ajaran', '2027/2028')) ?></span>
    </div>
  </footer>
<?php endif; ?>
<script src="<?= e(url('assets/app.js')) ?>"></script>
</body>
</html>
<?php
}
