<?php
// pages/admin_org/profil_organisasi.php
require_once '../../koneksi/koneksi.php';
requireRole('admin');
$pageTitle = 'Profil Organisasi';

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT organisasi_id FROM admin_organisasi WHERE user_id=? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$ao = $stmt->get_result()->fetch_assoc();
$stmt->close();
$org_id = (int)($ao['organisasi_id'] ?? 0);
if (!$org_id) { redirect('/ormawa_center/pages/admin_org/dashboard.php'); }

$upload_dir = __DIR__ . '/../../uploads/logo/';
if (!is_dir($upload_dir)) @mkdir($upload_dir, 0775, true);

$valid_kategori = ['HIMA','BEM','UKM','Lainnya'];
$valid_status   = ['aktif','nonaktif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama'] ?? '');
    $singkatan = trim($_POST['singkatan'] ?? '');
    $kategori  = in_array($_POST['kategori'] ?? '', $valid_kategori, true) ? $_POST['kategori'] : 'Lainnya';
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $visi      = trim($_POST['visi'] ?? '');
    $misi      = trim($_POST['misi'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $instagram = trim($_POST['instagram'] ?? '');
    $status    = in_array($_POST['status'] ?? '', $valid_status, true) ? $_POST['status'] : 'aktif';
    $logo      = trim($_POST['logo_lama'] ?? '');

    if ($nama === '') {
        $_SESSION['flash'] = ['type'=>'danger','msg'=>'Nama organisasi wajib diisi.'];
        redirect('/ormawa_center/pages/admin_org/profil_organisasi.php');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash'] = ['type'=>'danger','msg'=>'Format email tidak valid.'];
        redirect('/ormawa_center/pages/admin_org/profil_organisasi.php');
    }

    // Upload logo
    if (!empty($_FILES['logo']['name'])) {
        $f = $_FILES['logo'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['flash'] = ['type'=>'danger','msg'=>'Gagal upload logo.'];
            redirect('/ormawa_center/pages/admin_org/profil_organisasi.php');
        }
        if ($f['size'] > 2 * 1024 * 1024) {
            $_SESSION['flash'] = ['type'=>'danger','msg'=>'Ukuran logo maksimal 2MB.'];
            redirect('/ormawa_center/pages/admin_org/profil_organisasi.php');
        }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
            $_SESSION['flash'] = ['type'=>'danger','msg'=>'Format logo tidak didukung.'];
            redirect('/ormawa_center/pages/admin_org/profil_organisasi.php');
        }
        $newName = 'logo_' . time() . '_' . rand(1000,9999) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $upload_dir . $newName)) {
            $_SESSION['flash'] = ['type'=>'danger','msg'=>'Gagal menyimpan logo.'];
            redirect('/ormawa_center/pages/admin_org/profil_organisasi.php');
        }
        if ($logo && file_exists($upload_dir . $logo)) @unlink($upload_dir . $logo);
        $logo = $newName;
    }

    $stmt = $conn->prepare("UPDATE organisasi SET
        nama=?, singkatan=?, kategori=?, deskripsi=?, visi=?, misi=?,
        email=?, instagram=?, logo=?, status=?
        WHERE id=?");
    $stmt->bind_param('ssssssssssi', $nama, $singkatan, $kategori, $deskripsi, $visi, $misi, $email, $instagram, $logo, $status, $org_id);
    $stmt->execute();
    $stmt->close();

    logAktivitas($conn, 'Edit Profil Organisasi', "OrgID:$org_id");
    $_SESSION['flash'] = ['type'=>'success','msg'=>'Profil organisasi berhasil diperbarui.'];
    redirect('/ormawa_center/pages/admin_org/profil_organisasi.php');
}

$stmt = $conn->prepare("SELECT * FROM organisasi WHERE id=?");
$stmt->bind_param('i', $org_id);
$stmt->execute();
$org = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_admin_org.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <?php if (!empty($_SESSION['flash'])): $f=$_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="alert alert-<?= htmlspecialchars($f['type']) ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($f['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <div class="page-header">
    <h2>Profil Organisasi</h2>
    <p>Kelola informasi profil organisasi Anda yang akan ditampilkan secara publik.</p>
  </div>

  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="logo_lama" value="<?= htmlspecialchars($org['logo'] ?? '') ?>">

    <div class="row g-3">
      <!-- Logo -->
      <div class="col-md-4">
        <div class="card-custom p-4 text-center h-100">
          <h6 class="fw-700 mb-3">Logo Organisasi</h6>
          <div class="mb-3">
            <?php if ($org['logo'] && file_exists($upload_dir . $org['logo'])): ?>
            <img id="logoPreview" src="/ormawa_center/uploads/logo/<?= htmlspecialchars($org['logo']) ?>"
                 alt="Logo" style="width:160px; height:160px; object-fit:cover; border-radius:50%; border:4px solid var(--primary-light)">
            <?php else: ?>
            <img id="logoPreview" src="https://ui-avatars.com/api/?name=<?= urlencode($org['nama']) ?>&background=2563EB&color=fff&size=160"
                 alt="Logo" style="width:160px; height:160px; object-fit:cover; border-radius:50%; border:4px solid var(--primary-light)">
            <?php endif; ?>
          </div>
          <label class="form-label-custom">Ganti Logo</label>
          <input type="file" name="logo" id="logoInput" class="form-control form-control-custom" accept="image/*">
          <small class="text-muted d-block mt-2">JPG, PNG, WEBP — maks 2MB</small>
        </div>
      </div>

      <!-- Info utama -->
      <div class="col-md-8">
        <div class="card-custom p-4">
          <h6 class="fw-700 mb-3"><i class="fas fa-info-circle me-2 text-primary"></i>Informasi Dasar</h6>
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label-custom">Nama Organisasi <span class="text-danger">*</span></label>
              <input type="text" name="nama" class="form-control form-control-custom" required value="<?= htmlspecialchars($org['nama']) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label-custom">Singkatan</label>
              <input type="text" name="singkatan" class="form-control form-control-custom" value="<?= htmlspecialchars($org['singkatan'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label-custom">Kategori <span class="text-danger">*</span></label>
              <select name="kategori" class="form-select form-select-custom" required>
                <?php foreach ($valid_kategori as $k): ?>
                <option value="<?= $k ?>" <?= ($org['kategori']??'')===$k?'selected':'' ?>><?= $k ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label-custom">Status</label>
              <select name="status" class="form-select form-select-custom">
                <?php foreach ($valid_status as $s): ?>
                <option value="<?= $s ?>" <?= ($org['status']??'')===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label-custom">Deskripsi</label>
              <textarea name="deskripsi" class="form-control form-control-custom" rows="3"
                placeholder="Deskripsi singkat tentang organisasi..."><?= htmlspecialchars($org['deskripsi'] ?? '') ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- Visi Misi -->
      <div class="col-12">
        <div class="card-custom p-4">
          <h6 class="fw-700 mb-3"><i class="fas fa-bullseye me-2 text-primary"></i>Visi & Misi</h6>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label-custom">Visi</label>
              <textarea name="visi" class="form-control form-control-custom" rows="4"
                placeholder="Visi organisasi..."><?= htmlspecialchars($org['visi'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label-custom">Misi</label>
              <textarea name="misi" class="form-control form-control-custom" rows="4"
                placeholder="Misi organisasi (1 misi per baris)..."><?= htmlspecialchars($org['misi'] ?? '') ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- Kontak -->
      <div class="col-12">
        <div class="card-custom p-4">
          <h6 class="fw-700 mb-3"><i class="fas fa-address-book me-2 text-primary"></i>Kontak & Media Sosial</h6>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label-custom">Email</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                <input type="email" name="email" class="form-control form-control-custom" value="<?= htmlspecialchars($org['email'] ?? '') ?>" placeholder="email@organisasi.ac.id">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label-custom">Instagram</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fab fa-instagram"></i></span>
                <input type="text" name="instagram" class="form-control form-control-custom" value="<?= htmlspecialchars($org['instagram'] ?? '') ?>" placeholder="@username">
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12">
        <div class="d-flex justify-content-end gap-2">
          <a href="dashboard.php" class="btn-outline-custom">Batal</a>
          <button type="submit" class="btn-primary-custom"><i class="fas fa-save me-1"></i>Simpan Perubahan</button>
        </div>
      </div>
    </div>
  </form>

</div></div></div>

<?php include '../../includes/scripts.php'; ?>
<script>
document.getElementById('logoInput').addEventListener('change', function(e){
  const file = e.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = ev => document.getElementById('logoPreview').src = ev.target.result;
  reader.readAsDataURL(file);
});
</script>
