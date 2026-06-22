<?php // includes/sidebar_admin_org.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><i class="fas fa-graduation-cap"></i></div>
    <div>
      <div class="brand-name">ORMAWA CENTER</div>
      <div class="brand-sub">Admin Organisasi</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-title">Utama</div>
    <a class="nav-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/admin_org/dashboard.php">
      <span class="nav-icon"><i class="fas fa-home"></i></span> Dashboard
    </a>

    <div class="nav-section-title">Kelola</div>
    <a class="nav-link <?= $current_page === 'anggota.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/admin_org/anggota.php">
      <span class="nav-icon"><i class="fas fa-users"></i></span> Anggota
    </a>
    <a class="nav-link <?= $current_page === 'kegiatan.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/admin_org/kegiatan.php">
      <span class="nav-icon"><i class="fas fa-calendar-alt"></i></span> Kegiatan
    </a>
    <a class="nav-link <?= $current_page === 'pengumuman.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/admin_org/pengumuman.php">
      <span class="nav-icon"><i class="fas fa-bullhorn"></i></span> Pengumuman
    </a>
    <a class="nav-link <?= $current_page === 'galeri.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/admin_org/galeri.php">
      <span class="nav-icon"><i class="fas fa-images"></i></span> Galeri
    </a>
    <a class="nav-link <?= $current_page === 'prestasi.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/admin_org/prestasi.php">
      <span class="nav-icon"><i class="fas fa-trophy"></i></span> Prestasi
    </a>

    <div class="nav-section-title">Laporan</div>
    <a class="nav-link <?= ($current_page === 'laporan.php' || $current_page === 'laporan_pdf.php') ? 'active' : '' ?>"
       href="/ormawa_center/pages/admin_org/laporan.php">
      <span class="nav-icon"><i class="fas fa-chart-bar"></i></span> Laporan
    </a>

    <div class="nav-section-title">Organisasi</div>
    <a class="nav-link <?= $current_page === 'profil_organisasi.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/admin_org/profil_organisasi.php">
      <span class="nav-icon"><i class="fas fa-building"></i></span> Profil Organisasi
    </a>

    <div class="nav-section-title">Akun</div>
    <a class="nav-link" href="/ormawa_center/koneksi/logout.php">
      <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span> Logout
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <img src="<?= avatarUrl($_SESSION['foto'] ?? '', $_SESSION['nama'] ?? 'A') ?>"
           alt="<?= htmlspecialchars($_SESSION['nama'] ?? '') ?>">
      <div>
        <div class="user-name"><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></div>
        <div class="user-role">Admin Organisasi</div>
      </div>
    </div>
  </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

