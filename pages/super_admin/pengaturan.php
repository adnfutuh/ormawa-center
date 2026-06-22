<?php
// pages/super_admin/pengaturan.php
require_once '../../koneksi/koneksi.php';
requireRole('super_admin');
$pageTitle = 'Pengaturan';

// Auto create settings table if not exists (fallback)
$conn->query("CREATE TABLE IF NOT EXISTS `settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key_name` VARCHAR(100) NOT NULL,
    `value` TEXT DEFAULT NULL,
    PRIMARY KEY (`id`), UNIQUE KEY `uq_key` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Helper to get/set setting
function getSetting($conn, $key, $default='') {
    $k = $conn->real_escape_string($key);
    $r = $conn->query("SELECT value FROM settings WHERE key_name='$k'")->fetch_assoc();
    return $r ? $r['value'] : $default;
}
function setSetting($conn, $key, $value) {
    $k = $conn->real_escape_string($key);
    $v = $conn->real_escape_string($value);
    $conn->query("INSERT INTO settings (key_name,value) VALUES ('$k','$v') ON DUPLICATE KEY UPDATE value='$v'");
}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'sistem') {
        setSetting($conn, 'nama_sistem', trim($_POST['nama_sistem'] ?? 'ORMAWA CENTER'));
        setSetting($conn, 'email_kampus', trim($_POST['email_kampus'] ?? ''));
        setSetting($conn, 'nama_kampus', trim($_POST['nama_kampus'] ?? ''));
        setSetting($conn, 'tagline', trim($_POST['tagline'] ?? ''));
        // Upload logo sistem
        if (!empty($_FILES['logo_sistem']['name'])) {
            $ext = strtolower(pathinfo($_FILES['logo_sistem']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                $newName = 'logo_sistem.' . $ext;
                move_uploaded_file($_FILES['logo_sistem']['tmp_name'], '../../uploads/logo/' . $newName);
                setSetting($conn, 'logo_sistem', $newName);
            }
        }
        logAktivitas($conn, 'Update Pengaturan Sistem', '');
        $success = 'Pengaturan sistem berhasil disimpan.';
    }

    if ($action === 'password') {
        $uid    = (int)$_SESSION['user_id'];
        $old    = $_POST['password_lama'] ?? '';
        $new    = $_POST['password_baru'] ?? '';
        $konfirm = $_POST['password_konfirm'] ?? '';

        $user = $conn->query("SELECT password FROM users WHERE id=$uid")->fetch_assoc();
        if (!$user || !password_verify($old, $user['password'])) {
            $error = 'Password lama tidak sesuai.';
        } elseif (strlen($new) < 6) {
            $error = 'Password baru minimal 6 karakter.';
        } elseif ($new !== $konfirm) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET password='$hash' WHERE id=$uid");
            logAktivitas($conn, 'Ganti Password', 'Super Admin');
            $success = 'Password berhasil diperbarui.';
        }
    }
}

$nama_sistem  = getSetting($conn, 'nama_sistem', 'ORMAWA CENTER');
$email_kampus = getSetting($conn, 'email_kampus', '');
$nama_kampus  = getSetting($conn, 'nama_kampus', '');
$tagline      = getSetting($conn, 'tagline', 'Sistem Informasi Ormawa');
$logo_sistem  = getSetting($conn, 'logo_sistem', '');
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_super_admin.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <div class="page-header">
    <h2>Pengaturan Sistem</h2>
    <p>Konfigurasi informasi dan keamanan sistem ORMAWA CENTER.</p>
  </div>

  <?php if ($success): ?>
  <div class="alert-custom alert-success-custom mb-4"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert-custom alert-danger-custom mb-4"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Sistem Info -->
    <div class="col-lg-8">
      <div class="card-custom">
        <div class="card-header-custom"><h6 class="fw-700 mb-0"><i class="fas fa-cog me-2 text-primary"></i>Informasi Sistem</h6></div>
        <div class="p-4">
          <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="sistem">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label-custom">Nama Sistem</label>
                <input type="text" name="nama_sistem" class="form-control form-control-custom" value="<?= htmlspecialchars($nama_sistem) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label-custom">Tagline</label>
                <input type="text" name="tagline" class="form-control form-control-custom" value="<?= htmlspecialchars($tagline) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label-custom">Nama Kampus/Institusi</label>
                <input type="text" name="nama_kampus" class="form-control form-control-custom" value="<?= htmlspecialchars($nama_kampus) ?>" placeholder="Universitas...">
              </div>
              <div class="col-md-6">
                <label class="form-label-custom">Email Kampus</label>
                <input type="email" name="email_kampus" class="form-control form-control-custom" value="<?= htmlspecialchars($email_kampus) ?>" placeholder="info@kampus.ac.id">
              </div>
              <div class="col-12">
                <label class="form-label-custom">Logo Sistem</label>
                <?php if ($logo_sistem && file_exists('../../uploads/logo/'.$logo_sistem)): ?>
                <div class="mb-2">
                  <img src="/ormawa_center/uploads/logo/<?= $logo_sistem ?>" alt="Logo" style="height:50px">
                  <small class="text-muted ms-2">Logo saat ini</small>
                </div>
                <?php endif; ?>
                <input type="file" name="logo_sistem" class="form-control form-control-custom" accept="image/*">
                <small class="text-muted">Format: JPG, PNG, WEBP.</small>
              </div>
            </div>
            <div class="mt-4">
              <button type="submit" class="btn-primary-custom"><i class="fas fa-save me-2"></i>Simpan Pengaturan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Password -->
    <div class="col-lg-4">
      <div class="card-custom">
        <div class="card-header-custom"><h6 class="fw-700 mb-0"><i class="fas fa-lock me-2 text-warning"></i>Ganti Password</h6></div>
        <div class="p-4">
          <form method="POST">
            <input type="hidden" name="action" value="password">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label-custom">Password Lama</label>
                <input type="password" name="password_lama" class="form-control form-control-custom" required>
              </div>
              <div class="col-12">
                <label class="form-label-custom">Password Baru</label>
                <input type="password" name="password_baru" class="form-control form-control-custom" required minlength="6">
              </div>
              <div class="col-12">
                <label class="form-label-custom">Konfirmasi Password</label>
                <input type="password" name="password_konfirm" class="form-control form-control-custom" required>
              </div>
            </div>
            <div class="mt-4">
              <button type="submit" class="btn-warning-custom w-100"><i class="fas fa-key me-2"></i>Ganti Password</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Info Admin -->
      <div class="card-custom mt-3">
        <div class="card-header-custom"><h6 class="fw-700 mb-0"><i class="fas fa-user me-2 text-primary"></i>Info Akun</h6></div>
        <div class="p-4 text-center">
          <img src="<?= avatarUrl('', $_SESSION['nama']??'A') ?>" class="rounded-circle mb-3" style="width:70px;height:70px;object-fit:cover">
          <div class="fw-700"><?= htmlspecialchars($_SESSION['nama']??'') ?></div>
          <div class="text-muted" style="font-size:12px"><?= htmlspecialchars($_SESSION['email']??'') ?></div>
          <span class="badge badge-aktif mt-2">Super Admin</span>
        </div>
      </div>
    </div>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
