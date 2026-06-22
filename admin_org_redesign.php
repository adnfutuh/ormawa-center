<?php
// pages/super_admin/admin_org.php
require_once '../../koneksi/koneksi.php';
requireRole('super_admin');
$pageTitle = 'Admin Organisasi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $nama    = esc($conn, $_POST['nama'] ?? '');
        $email   = esc($conn, $_POST['email'] ?? '');
        $pass    = password_hash($_POST['password'] ?? 'admin123', PASSWORD_DEFAULT);
        $org_id  = (int)($_POST['organisasi_id'] ?? 0);
        $jabatan = esc($conn, $_POST['jabatan'] ?? 'Admin');
        $status  = esc($conn, $_POST['status'] ?? 'aktif');

        $conn->query("INSERT INTO users (nama,email,password,role,status) VALUES ('$nama','$email','$pass','admin','$status')");
        $uid = $conn->insert_id;
        if ($org_id) {
            $conn->query("INSERT INTO admin_organisasi (user_id,organisasi_id,jabatan) VALUES ($uid,$org_id,'$jabatan')");
        }
        logAktivitas($conn, 'Tambah Admin Org', "Admin: $nama");
    }

    if ($action === 'edit') {
        $id      = (int)$_POST['id'];
        $uid     = (int)$_POST['user_id'];
        $nama    = esc($conn, $_POST['nama'] ?? '');
        $email   = esc($conn, $_POST['email'] ?? '');
        $org_id  = (int)($_POST['organisasi_id'] ?? 0);
        $jabatan = esc($conn, $_POST['jabatan'] ?? 'Admin');
        $status  = esc($conn, $_POST['status'] ?? 'aktif');

        $conn->query("UPDATE users SET nama='$nama',email='$email',status='$status' WHERE id=$uid");
        if (!empty($_POST['password'])) {
            $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET password='$pass' WHERE id=$uid");
        }
        // Update or insert admin_organisasi
        $exists = $conn->query("SELECT id FROM admin_organisasi WHERE user_id=$uid")->num_rows;
        if ($exists) {
            $conn->query("UPDATE admin_organisasi SET organisasi_id=$org_id,jabatan='$jabatan' WHERE user_id=$uid");
        } else {
            $conn->query("INSERT INTO admin_organisasi (user_id,organisasi_id,jabatan) VALUES ($uid,$org_id,'$jabatan')");
        }
        logAktivitas($conn, 'Edit Admin Org', "ID: $uid, Nama: $nama");
    }

    if ($action === 'hapus') {
        $uid = (int)$_POST['user_id'];
        $conn->query("DELETE FROM users WHERE id=$uid AND role='admin'");
        logAktivitas($conn, 'Hapus Admin Org', "UserID: $uid");
    }

    redirect('/ormawa_center/pages/super_admin/admin_org.php');
}

$search = esc($conn, $_GET['search'] ?? '');
$where  = $search ? "AND (u.nama LIKE '%$search%' OR u.email LIKE '%$search%')" : '';

$admins = $conn->query("
    SELECT u.id AS user_id, u.nama, u.email, u.status, u.created_at,
           ao.id, ao.jabatan, o.id AS org_id, o.nama AS org_nama, o.kategori, o.singkatan
    FROM users u
    LEFT JOIN admin_organisasi ao ON ao.user_id = u.id
    LEFT JOIN organisasi o ON o.id = ao.organisasi_id
    WHERE u.role='admin' $where
    ORDER BY u.created_at DESC
");

$orgs_list = $conn->query("SELECT id, nama, singkatan FROM organisasi WHERE status='aktif' ORDER BY nama");
?>
<?php include '../../includes/head.php'; ?>

<style>
.page-header{
background:linear-gradient(135deg,#2563eb,#1e40af);
padding:24px 30px;border-radius:20px;color:#fff;margin-bottom:24px}
.stats-card{background:#fff;border-radius:20px;padding:20px;display:flex;gap:15px;align-items:center;box-shadow:0 10px 25px rgba(0,0,0,.06)}
.stats-icon{width:60px;height:60px;border-radius:16px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:22px}
.bg-blue{background:#2563eb}.bg-green{background:#16a34a}.bg-orange{background:#f59e0b}
.card-custom{border:none;border-radius:20px;box-shadow:0 10px 25px rgba(0,0,0,.05)}
.table-custom tbody tr:hover{background:#f8fafc}
.avatar-sm{width:44px!important;height:44px!important;border-radius:50%}
.btn-action{width:38px;height:38px;border-radius:12px}
</style>

<div class="layout-wrapper">
<?php include '../../includes/sidebar_super_admin.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

<?php
$totalAdmin = $conn->query("SELECT COUNT(*) total FROM users WHERE role='admin'")->fetch_assoc()['total'];
$totalAktif = $conn->query("SELECT COUNT(*) total FROM users WHERE role='admin' AND status='aktif'")->fetch_assoc()['total'];
$totalOrg = $conn->query("SELECT COUNT(*) total FROM organisasi WHERE status='aktif'")->fetch_assoc()['total'];
?>
<div class="row g-3 mb-4">
<div class="col-md-4"><div class="stats-card"><div class="stats-icon bg-blue"><i class="fas fa-users"></i></div><div><h3><?= $totalAdmin ?></h3><small>Total Admin</small></div></div></div>
<div class="col-md-4"><div class="stats-card"><div class="stats-icon bg-green"><i class="fas fa-check-circle"></i></div><div><h3><?= $totalAktif ?></h3><small>Admin Aktif</small></div></div></div>
<div class="col-md-4"><div class="stats-card"><div class="stats-icon bg-orange"><i class="fas fa-building"></i></div><div><h3><?= $totalOrg ?></h3><small>Organisasi Aktif</small></div></div></div>
</div>


  <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div><h2>Admin Organisasi</h2><p>Kelola akun admin untuk setiap organisasi.</p></div>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="fas fa-plus me-2"></i>Tambah Admin
    </button>
  </div>

  <!-- Search -->
  <div class="card-custom mb-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label-custom">Cari Admin</label>
        <div class="search-box"><i class="fas fa-search"></i>
          <input type="text" name="search" class="form-control" placeholder="Nama atau email..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-auto"><button type="submit" class="btn-primary-custom"><i class="fas fa-filter me-1"></i>Filter</button></div>
      <div class="col-auto"><a href="admin_org.php" class="btn-outline-custom"><i class="fas fa-times me-1"></i>Reset</a></div>
    </form>
  </div>

  <!-- Table -->
  <div class="card-custom">
    <div class="table-responsive">
      <table class="table-custom">
        <thead>
          <tr>
            <th>#</th>
            <th>Admin</th>
            <th>Email</th>
            <th>Organisasi</th>
            <th>Jabatan</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($admins->num_rows === 0): ?>
          <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada admin organisasi</td></tr>
          <?php endif; ?>
          <?php $no = 1; while ($row = $admins->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <img src="<?= avatarUrl('', $row['nama']) ?>" class="avatar-sm">
                <strong><?= htmlspecialchars($row['nama']) ?></strong>
              </div>
            </td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td>
              <?php if ($row['org_nama']): ?>
              <span class="badge-kategori badge-<?= strtolower($row['kategori']??'') ?>"><?= htmlspecialchars($row['org_nama']) ?></span>
              <?php else: ?><span class="text-muted">—</span><?php endif; ?>
            </td>
            <td><?= htmlspecialchars($row['jabatan']??'Admin') ?></td>
            <td><span class="badge <?= $row['status']==='aktif'?'badge-aktif':'badge-nonaktif' ?>"><?= ucfirst($row['status']) ?></span></td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn-action btn-edit-action" onclick='editAdmin(<?= json_encode($row) ?>)'>
                  <i class="fas fa-edit"></i>
                </button>
                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus admin ini?')">
                  <input type="hidden" name="action" value="hapus">
                  <input type="hidden" name="user_id" value="<?= $row['user_id'] ?>">
                  <button class="btn-action btn-danger-action"><i class="fas fa-trash"></i></button>
                </form>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

</div></div></div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom">
        <h5 class="modal-title">Tambah Admin Organisasi</h5>
        <button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="tambah">
        <div class="modal-body p-4">
          <?php $orgs_list->data_seek(0); include '../../includes/form_admin_org.php'; ?>
          <div class="mt-3">
            <label class="form-label-custom">Password <span class="text-danger">*</span></label>
            <input type="password" name="password" class="form-control form-control-custom" required placeholder="Password admin">
          </div>
        </div>
        <div class="modal-footer-custom">
          <button type="button" class="btn-outline-custom" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn-primary-custom"><i class="fas fa-save me-1"></i>Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom">
        <h5 class="modal-title">Edit Admin Organisasi</h5>
        <button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <input type="hidden" name="user_id" id="edit_user_id">
        <div class="modal-body p-4">
          <?php $orgs_list->data_seek(0); include '../../includes/form_admin_org.php'; ?>
          <div class="mt-3">
            <label class="form-label-custom">Password Baru <small class="text-muted">(kosongkan jika tidak diganti)</small></label>
            <input type="password" name="password" class="form-control form-control-custom" placeholder="Password baru...">
          </div>
        </div>
        <div class="modal-footer-custom">
          <button type="button" class="btn-outline-custom" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn-primary-custom"><i class="fas fa-save me-1"></i>Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include '../../includes/scripts.php'; ?>
<script>
function editAdmin(data) {
  document.getElementById('edit_id').value      = data.id || '';
  document.getElementById('edit_user_id').value = data.user_id;
  const f = document.getElementById('formEdit');
  ['nama','email','jabatan','status'].forEach(k => {
    const el = f.querySelector(`[name="${k}"]`);
    if (el) el.value = data[k] || '';
  });
  const orgSel = f.querySelector('[name="organisasi_id"]');
  if (orgSel) orgSel.value = data.org_id || '';
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>
