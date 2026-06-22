<?php // includes/topbar.php
// Usage: include after sidebar, pass $pageTitle variable
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<header class="topbar">
  <button class="topbar-btn d-lg-none me-2" id="sidebarToggle">
    <i class="fas fa-bars"></i>
  </button>
  <div class="topbar-title"><?= htmlspecialchars($pageTitle) ?></div>

  <div class="topbar-actions">
    <button class="topbar-btn" title="Notifikasi" data-bs-toggle="dropdown">
      <i class="fas fa-bell"></i>
      <span class="badge-dot"></span>
    </button>

    <div class="topbar-divider"></div>

    <div class="topbar-user" data-bs-toggle="dropdown">
      <img src="<?= avatarUrl($_SESSION['foto'] ?? '', $_SESSION['nama'] ?? 'U') ?>"
           alt="<?= htmlspecialchars($_SESSION['nama'] ?? '') ?>">
      <div class="user-info d-none d-sm-block">
        <div class="name"><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></div>
        <div class="role"><?= ucfirst(str_replace('_', ' ', $_SESSION['role'] ?? '')) ?></div>
      </div>
      <i class="fas fa-chevron-down text-muted ms-1" style="font-size:11px"></i>
    </div>
    <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="min-width:200px; border-radius:12px; margin-top:8px">
      <li>
        <div class="px-3 py-2 border-bottom">
          <div class="fw-600 text-dark" style="font-size:13px"><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></div>
          <div class="text-muted" style="font-size:12px"><?= htmlspecialchars($_SESSION['email'] ?? '') ?></div>
        </div>
      </li>
      <li>
        <?php
        $profil_url = match($_SESSION['role'] ?? '') {
            'super_admin' => '/ormawa_center/pages/super_admin/pengaturan.php',
            'admin'       => '/ormawa_center/pages/admin_org/dashboard.php',
            default       => '/ormawa_center/pages/anggota/profil.php',
        };
        ?>
        <a class="dropdown-item" style="font-size:13px; padding:10px 16px" href="<?= $profil_url ?>">
          <i class="fas fa-user me-2 text-muted"></i> Profil Saya
        </a>
      </li>
      <li><hr class="dropdown-divider my-1"></li>
      <li>
        <a class="dropdown-item text-danger" style="font-size:13px; padding:10px 16px"
           href="/ormawa_center/koneksi/logout.php">
          <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
      </li>
    </ul>
  </div>
</header>