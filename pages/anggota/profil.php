<?php
// pages/anggota/profil.php
require_once '../../koneksi/koneksi.php';
requireRole('anggota');
$pageTitle = 'Profil Saya';

$uid = (int)$_SESSION['user_id'];

// Fetch mahasiswa
$stmt = $conn->prepare("SELECT m.*, u.email, u.nama AS user_nama FROM mahasiswa m JOIN users u ON u.id = m.user_id WHERE m.user_id = ? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$mhs = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$mhs) {
    echo '<div class="p-5 text-center"><h4 class="text-muted">Data mahasiswa tidak ditemukan.</h4></div>';
    exit;
}
$mhs_id = (int)$mhs['id'];

// Handle POST: update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profil') {
        $notelp = trim($_POST['notelp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $err = '';

        // Upload foto
        $foto = $mhs['foto'];
        if (!empty($_FILES['foto']['name'])) {
            $f = $_FILES['foto'];
            if ($f['error'] !== UPLOAD_ERR_OK) {
                $err = 'Gagal mengunggah foto.';
            } elseif ($f['size'] > 2 * 1024 * 1024) {
                $err = 'Ukuran foto maksimal 2MB.';
            } else {
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png','webp'])) {
                    $err = 'Format foto tidak didukung (jpg/png/webp).';
                } else {
                    $upload_dir = __DIR__ . '/../../uploads/foto/';
                    if (!is_dir($upload_dir)) @mkdir($upload_dir, 0775, true);
                    $newName = 'foto_' . $mhs_id . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($f['tmp_name'], $upload_dir . $newName)) {
                        // Delete old foto
                        if ($foto && file_exists($upload_dir . $foto)) @unlink($upload_dir . $foto);
                        $foto = $newName;
                        // Update users.foto for session/avatar
                        $conn->query("UPDATE users SET foto='".esc($conn,$newName)."' WHERE id=$uid");
                        $_SESSION['foto'] = $newName;
                    } else {
                        $err = 'Gagal menyimpan foto.';
                    }
                }
            }
        }

        if ($err) {
            $_SESSION['flash'] = ['type'=>'danger','msg'=>$err];
        } else {
            $stmt = $conn->prepare("UPDATE mahasiswa SET notelp=?, alamat=?, foto=? WHERE id=?");
            $stmt->bind_param('sssi', $notelp, $alamat, $foto, $mhs_id);
            $stmt->execute();
            $stmt->close();
            logAktivitas($conn, 'Update Profil', 'Mahasiswa ID '.$mhs_id);
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Profil berhasil diperbarui.'];
        }
        redirect('/ormawa_center/pages/anggota/profil.php');
    }
}
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_anggota.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

<?php if (isset($_SESSION['flash'])): ?>
<div class="alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show mb-3" role="alert">
  <?= htmlspecialchars($_SESSION['flash']['msg']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['flash']); endif; ?>

<div class="row g-4">
  <!-- Avatar & Info Column -->
  <div class="col-md-4">
    <div class="card-custom p-4 text-center">
      <div class="mb-3">
        <img src="<?= avatarUrl($mhs['foto'], $mhs['nama']) ?>"
             alt="Foto Profil"
             style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:4px solid #e2e8f0;">
      </div>
      <h5 class="fw-700 mb-1"><?= htmlspecialchars($mhs['nama']) ?></h5>
      <p class="text-muted mb-0" style="font-size:13px"><?= htmlspecialchars($mhs['nim']) ?></p>
      <p class="text-muted" style="font-size:13px"><?= htmlspecialchars($mhs['prodi'] ?? '-') ?></p>
      <hr>
      <div class="text-start" style="font-size:13px">
        <div class="mb-2"><i class="fas fa-envelope me-2 text-muted"></i><?= htmlspecialchars($mhs['email']) ?></div>
        <div class="mb-2"><i class="fas fa-phone me-2 text-muted"></i><?= htmlspecialchars($mhs['notelp'] ?? '-') ?></div>
        <div class="mb-2"><i class="fas fa-venus-mars me-2 text-muted"></i><?= htmlspecialchars($mhs['gender'] ?? '-') ?></div>
        <div class="mb-2"><i class="fas fa-chalkboard-teacher me-2 text-muted"></i><?= htmlspecialchars($mhs['kelas'] ?? '-') ?></div>
        <div><i class="fas fa-calendar me-2 text-muted"></i>Angkatan <?= $mhs['angkatan'] ?? '-' ?></div>
      </div>
    </div>
  </div>

  <!-- Edit Form Column -->
  <div class="col-md-8">
    <div class="card-custom">
      <div class="card-header-custom"><h6 class="fw-700 mb-0">Edit Profil</h6></div>
      <div class="p-4">
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="action" value="update_profil">

          <div class="mb-3">
            <label class="form-label fw-600" style="font-size:13px">Nama Lengkap</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($mhs['nama']) ?>" disabled style="background:#f8fafc">
            <div class="form-text">Nama tidak dapat diubah. Hubungi administrator.</div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-600" style="font-size:13px">NIM</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($mhs['nim']) ?>" disabled style="background:#f8fafc">
          </div>

          <div class="mb-3">
            <label class="form-label fw-600" style="font-size:13px">Nomor Telepon</label>
            <input type="text" name="notelp" class="form-control"
                   value="<?= htmlspecialchars($mhs['notelp'] ?? '') ?>"
                   placeholder="Contoh: 08123456789" maxlength="20">
          </div>

          <div class="mb-3">
            <label class="form-label fw-600" style="font-size:13px">Alamat</label>
            <textarea name="alamat" class="form-control" rows="3"
                      placeholder="Alamat tempat tinggal"><?= htmlspecialchars($mhs['alamat'] ?? '') ?></textarea>
          </div>

          <div class="mb-4">
            <label class="form-label fw-600" style="font-size:13px">Foto Profil</label>
            <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
            <div class="form-text">Format: JPG/PNG/WEBP. Maks 2MB.</div>
            <?php if ($mhs['foto']): ?>
            <div class="mt-2">
              <img src="/ormawa_center/uploads/foto/<?= htmlspecialchars($mhs['foto']) ?>"
                   alt="Foto saat ini" style="height:60px;border-radius:8px;object-fit:cover;">
              <span class="text-muted ms-2" style="font-size:12px">Foto saat ini</span>
            </div>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn btn-primary px-4">
            <i class="fas fa-save me-2"></i>Simpan Perubahan
          </button>
        </form>
      </div>
    </div>

    <!-- Read-only info -->
    <div class="card-custom mt-3">
      <div class="card-header-custom"><h6 class="fw-700 mb-0">Informasi Akademik</h6></div>
      <div class="p-4">
        <div class="row g-3" style="font-size:13px">
          <div class="col-6">
            <div class="text-muted mb-1">Program Studi</div>
            <div class="fw-600"><?= htmlspecialchars($mhs['prodi'] ?? '-') ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted mb-1">Kelas</div>
            <div class="fw-600"><?= htmlspecialchars($mhs['kelas'] ?? '-') ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted mb-1">Angkatan</div>
            <div class="fw-600"><?= $mhs['angkatan'] ?? '-' ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted mb-1">Jenis Kelamin</div>
            <div class="fw-600"><?= htmlspecialchars($mhs['gender'] ?? '-') ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
