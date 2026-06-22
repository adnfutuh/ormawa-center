<?php // includes/sidebar_super_admin.php
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir  = basename(dirname($_SERVER['PHP_SELF']));

function navLink($href, $icon, $label, $current, $match) {
    $active = ($current === $match) ? 'active' : '';
    echo "<a class=\"nav-link $active\" href=\"$href\">
            <span class=\"nav-icon\"><i class=\"fas fa-$icon\"></i></span>
            $label
          </a>";
}
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><i class="fas fa-graduation-cap"></i></div>
    <div>
      <div class="brand-name">ORMAWA CENTER</div>
      <div class="brand-sub">Sistem Informasi Ormawa</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-title">Utama</div>
    <a class="nav-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/super_admin/dashboard.php">
      <span class="nav-icon"><i class="fas fa-home"></i></span> Dashboard
    </a>

    <div class="nav-section-title">Manajemen</div>
    <a class="nav-link <?= $current_page === 'organisasi.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/super_admin/organisasi.php">
      <span class="nav-icon"><i class="fas fa-building"></i></span> Organisasi
    </a>
    <a class="nav-link <?= $current_page === 'admin_org.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/super_admin/admin_org.php">
      <span class="nav-icon"><i class="fas fa-user-shield"></i></span> Admin Organisasi
    </a>
    <a class="nav-link <?= $current_page === 'mahasiswa.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/super_admin/mahasiswa.php">
      <span class="nav-icon"><i class="fas fa-users"></i></span> Mahasiswa
    </a>
    <a class="nav-link <?= $current_page === 'kegiatan.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/super_admin/kegiatan.php">
      <span class="nav-icon"><i class="fas fa-calendar-alt"></i></span> Kegiatan
    </a>

    <div class="nav-section-title">Laporan</div>
    <a class="nav-link <?= $current_page === 'laporan.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/super_admin/laporan.php">
      <span class="nav-icon"><i class="fas fa-chart-bar"></i></span> Laporan
    </a>
    <a class="nav-link <?= $current_page === 'prestasi.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/super_admin/prestasi.php">
      <span class="nav-icon"><i class="fas fa-trophy"></i></span> Prestasi
    </a>

    <div class="nav-section-title">Sistem</div>
    <a class="nav-link <?= $current_page === 'pengaturan.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/super_admin/pengaturan.php">
      <span class="nav-icon"><i class="fas fa-cog"></i></span> Pengaturan
    </a>
    <a class="nav-link text-danger-hover"
       href="/ormawa_center/koneksi/logout.php">
      <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span> Logout
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <img src="<?= avatarUrl($_SESSION['foto'] ?? '', $_SESSION['nama'] ?? 'A') ?>"
           alt="<?= htmlspecialchars($_SESSION['nama'] ?? '') ?>">
      <div>
        <div class="user-name"><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></div>
        <div class="user-role">Super Admin</div>
      </div>
    </div>
  </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>