<?php // includes/sidebar_anggota.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><i class="fas fa-graduation-cap"></i></div>
    <div>
      <div class="brand-name">ORMAWA CENTER</div>
      <div class="brand-sub">Portal Mahasiswa</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-title">Utama</div>
    <a class="nav-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/anggota/dashboard.php">
      <span class="nav-icon"><i class="fas fa-home"></i></span> Dashboard
    </a>

    <div class="nav-section-title">Profil & Organisasi</div>
    <a class="nav-link <?= $current_page === 'profil.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/anggota/profil.php">
      <span class="nav-icon"><i class="fas fa-user-circle"></i></span> Profil Saya
    </a>
    <a class="nav-link <?= $current_page === 'organisasi_saya.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/anggota/organisasi_saya.php">
      <span class="nav-icon"><i class="fas fa-building"></i></span> Organisasi Saya
    </a>

    <div class="nav-section-title">Kegiatan</div>
    <a class="nav-link <?= in_array($current_page, ['kegiatan.php','detail_kegiatan.php']) ? 'active' : '' ?>"
       href="/ormawa_center/pages/anggota/kegiatan.php">
      <span class="nav-icon"><i class="fas fa-calendar-alt"></i></span> Kegiatan
    </a>
    <a class="nav-link <?= $current_page === 'pendaftaran.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/anggota/pendaftaran.php">
      <span class="nav-icon"><i class="fas fa-clipboard-list"></i></span> Pendaftaran Saya
    </a>

    <div class="nav-section-title">Informasi</div>
    <a class="nav-link <?= $current_page === 'pengumuman.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/anggota/pengumuman.php">
      <span class="nav-icon"><i class="fas fa-bullhorn"></i></span> Pengumuman
    </a>
    <a class="nav-link <?= $current_page === 'galeri.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/anggota/galeri.php">
      <span class="nav-icon"><i class="fas fa-images"></i></span> Galeri
    </a>
    <a class="nav-link <?= $current_page === 'prestasi.php' ? 'active' : '' ?>"
       href="/ormawa_center/pages/anggota/prestasi.php">
      <span class="nav-icon"><i class="fas fa-trophy"></i></span> Prestasi
    </a>

    <div class="nav-section-title">Akun</div>
    <a class="nav-link" href="/ormawa_center/koneksi/logout.php">
      <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span> Logout
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <img src="<?= avatarUrl($_SESSION['foto'] ?? '', $_SESSION['nama'] ?? 'M') ?>"
           alt="<?= htmlspecialchars($_SESSION['nama'] ?? '') ?>">
      <div>
        <div class="user-name"><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></div>
        <div class="user-role">Mahasiswa</div>
      </div>
    </div>
  </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
