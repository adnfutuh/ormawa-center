<?php
// pages/super_admin/mahasiswa.php
require_once '../../koneksi/koneksi.php';
requireRole('super_admin');
$pageTitle = 'Mahasiswa';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $nim      = esc($conn, $_POST['nim'] ?? '');
        $nama     = esc($conn, $_POST['nama'] ?? '');
        $email    = esc($conn, $_POST['email'] ?? '');
        $gender   = esc($conn, $_POST['gender'] ?? 'Laki-Laki');
        $notelp   = esc($conn, $_POST['notelp'] ?? '');
        $prodi    = esc($conn, $_POST['prodi'] ?? '');
        $kelas    = esc($conn, $_POST['kelas'] ?? '');
        $angkatan = (int)($_POST['angkatan'] ?? date('Y'));
        $alamat   = esc($conn, $_POST['alamat'] ?? '');
        $org_id   = (int)($_POST['organisasi_id'] ?? 0);

        // Create user account
        $pass = password_hash('mahasiswa123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (nama,email,password,role,status) VALUES ('$nama','$email','$pass','anggota','aktif')");
        $uid = $conn->insert_id;
        $conn->query("INSERT INTO mahasiswa (user_id,nim,nama,gender,notelp,prodi,kelas,angkatan,alamat)
                      VALUES ($uid,'$nim','$nama','$gender','$notelp','$prodi','$kelas',$angkatan,'$alamat')");
        $mhs_id = $conn->insert_id;
        if ($org_id) {
            $conn->query("INSERT IGNORE INTO anggota_organisasi (mahasiswa_id,organisasi_id,status,tgl_bergabung) VALUES ($mhs_id,$org_id,'aktif',CURDATE())");
        }
        logAktivitas($conn, 'Tambah Mahasiswa', "NIM: $nim, Nama: $nama");
    }

    if ($action === 'edit') {
        $id       = (int)$_POST['id'];
        $uid      = (int)$_POST['user_id'];
        $nim      = esc($conn, $_POST['nim'] ?? '');
        $nama     = esc($conn, $_POST['nama'] ?? '');
        $email    = esc($conn, $_POST['email'] ?? '');
        $gender   = esc($conn, $_POST['gender'] ?? 'Laki-Laki');
        $notelp   = esc($conn, $_POST['notelp'] ?? '');
        $prodi    = esc($conn, $_POST['prodi'] ?? '');
        $kelas    = esc($conn, $_POST['kelas'] ?? '');
        $angkatan = (int)($_POST['angkatan'] ?? date('Y'));
        $alamat   = esc($conn, $_POST['alamat'] ?? '');

        $conn->query("UPDATE users SET nama='$nama',email='$email' WHERE id=$uid");
        $conn->query("UPDATE mahasiswa SET nim='$nim',nama='$nama',gender='$gender',notelp='$notelp',
                      prodi='$prodi',kelas='$kelas',angkatan=$angkatan,alamat='$alamat' WHERE id=$id");
        logAktivitas($conn, 'Edit Mahasiswa', "ID: $id, Nama: $nama");
    }

    if ($action === 'hapus') {
        $uid = (int)$_POST['user_id'];
        $conn->query("DELETE FROM users WHERE id=$uid");
        logAktivitas($conn, 'Hapus Mahasiswa', "UserID: $uid");
    }

    redirect('/ormawa_center/pages/super_admin/mahasiswa.php');
}

$search   = esc($conn, $_GET['search'] ?? '');
$prodi_f  = esc($conn, $_GET['prodi'] ?? '');
$ang_f    = (int)($_GET['angkatan'] ?? 0);
$where    = "WHERE 1=1";
if ($search)  $where .= " AND (m.nama LIKE '%$search%' OR m.nim LIKE '%$search%')";
if ($prodi_f) $where .= " AND m.prodi='$prodi_f'";
if ($ang_f)   $where .= " AND m.angkatan=$ang_f";

$mahasiswa = $conn->query("
    SELECT m.*, u.email, u.status AS user_status,
           GROUP_CONCAT(o.nama SEPARATOR ', ') AS orgs
    FROM mahasiswa m
    LEFT JOIN users u ON u.id = m.user_id
    LEFT JOIN anggota_organisasi ao ON ao.mahasiswa_id = m.id AND ao.status='aktif'
    LEFT JOIN organisasi o ON o.id = ao.organisasi_id
    $where GROUP BY m.id ORDER BY m.created_at DESC
");

$prodi_list  = $conn->query("SELECT DISTINCT prodi FROM mahasiswa WHERE prodi IS NOT NULL AND prodi!='' ORDER BY prodi");
$angkatan_list = $conn->query("SELECT DISTINCT angkatan FROM mahasiswa WHERE angkatan IS NOT NULL ORDER BY angkatan DESC");
$orgs_list   = $conn->query("SELECT id, nama, singkatan FROM organisasi WHERE status='aktif' ORDER BY nama");
$total_mhs  = $conn->query("SELECT COUNT(*) AS c FROM mahasiswa")->fetch_assoc()['c'];
$total_aktif = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='anggota' AND status='aktif'")->fetch_assoc()['c'];
$total_nonaktif = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='anggota' AND status='nonaktif'")->fetch_assoc()['c'];
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_super_admin.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div><h2>Data Mahasiswa</h2><p>Kelola data mahasiswa dan keanggotaan organisasi.</p></div>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="fas fa-plus me-2"></i>Tambah Mahasiswa
    </button>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
      <div class="stat-card">
        <div class="stat-icon bg-blue"><i class="fas fa-users"></i></div>
        <div>
          <div class="stat-value"><?= $total_mhs ?></div>
          <div class="stat-label">Total Mahasiswa</div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-4">
      <div class="stat-card">
        <div class="stat-icon bg-green"><i class="fas fa-user-check"></i></div>
        <div>
          <div class="stat-value"><?= $total_aktif ?></div>
          <div class="stat-label">Mahasiswa Aktif</div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-4">
      <div class="stat-card">
        <div class="stat-icon bg-red"><i class="fas fa-user-slash"></i></div>
        <div>
          <div class="stat-value"><?= $total_nonaktif ?></div>
          <div class="stat-label">Mahasiswa Nonaktif</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Filter -->
  <div class="card-custom mb-4">
    <div class="card-header-custom"><h6 class="fw-700 mb-0">Filter Data Mahasiswa</h6></div>
    <div class="p-3 border-top">
      <form method="GET" class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label-custom">Cari</label>
        <div class="search-box"><i class="fas fa-search"></i>
          <input type="text" name="search" class="form-control" placeholder="Nama atau NIM..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label-custom">Program Studi</label>
        <select name="prodi" class="form-select">
          <option value="">Semua Prodi</option>
          <?php while ($r = $prodi_list->fetch_assoc()): ?>
          <option value="<?= htmlspecialchars($r['prodi']) ?>" <?= $prodi_f===$r['prodi']?'selected':'' ?>><?= htmlspecialchars($r['prodi']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label-custom">Angkatan</label>
        <select name="angkatan" class="form-select">
          <option value="">Semua</option>
          <?php while ($r = $angkatan_list->fetch_assoc()): ?>
          <option value="<?= $r['angkatan'] ?>" <?= $ang_f==$r['angkatan']?'selected':'' ?>><?= $r['angkatan'] ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-auto"><button type="submit" class="btn-primary-custom"><i class="fas fa-filter me-1"></i>Filter</button></div>
      <div class="col-auto"><a href="mahasiswa.php" class="btn-outline-custom"><i class="fas fa-times me-1"></i>Reset</a></div>
    </form>
  </div>

  <!-- Table -->
  <div class="card-custom">
    <div class="table-responsive">
      <table class="table-custom">
        <style>
          th,td {
            padding: 8px;
          }
        </style>
        <thead><tr>
          <th>#</th><th>NIM</th><th>Nama</th><th>Prodi</th><th>Angkatan</th><th>Organisasi</th><th>Status</th><th>Aksi</th>
        </tr></thead>
        <tbody>
          <?php if ($mahasiswa->num_rows === 0): ?>
          <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data mahasiswa</td></tr>
          <?php endif; ?>
          <?php $no=1; while ($row = $mahasiswa->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
      
            <td>
              <div class="d-flex align-items-center gap-2">
                <img src="<?= avatarUrl($row['foto']??'', $row['nama']) ?>" class="avatar-sm">
                <div style="min-width:150px;">
                  <div class="fw-600"><?= htmlspecialchars($row['nama']) ?></div>
                  <div class="text-muted" style="font-size:11px"><?= htmlspecialchars($row['email']) ?></div>
                </div>
              </div>
            </td>
                  <td><code><?= htmlspecialchars($row['nim']) ?></code></td>
            <td><?= htmlspecialchars($row['prodi']??'—') ?></td>
            <td><?= $row['angkatan'] ?? '—' ?></td>
            <td><small class="text-muted text-truncate d-block" style="max-width:140px"><?= htmlspecialchars($row['orgs']??'—') ?></small></td>
            <td><span class="badge <?= ($row['user_status']??'aktif')==='aktif'?'badge-soft-success':'badge-soft-danger' ?>"><?= ucfirst($row['user_status']??'aktif') ?></span></td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn-action btn-edit-action" onclick='editMhs(<?= json_encode($row) ?>)'><i class="fas fa-edit"></i></button>
                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus data mahasiswa ini?')">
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
  <div class="modal-dialog modal-lg">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom">
        <h5 class="modal-title">Tambah Mahasiswa</h5>
        <button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="tambah">
        <div class="modal-body p-4">
          <?php $orgs_list->data_seek(0); include '../../includes/form_mahasiswa.php'; ?>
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
  <div class="modal-dialog modal-lg">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom">
        <h5 class="modal-title">Edit Mahasiswa</h5>
        <button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <input type="hidden" name="user_id" id="edit_user_id">
        <div class="modal-body p-4">
          <?php $orgs_list->data_seek(0); include '../../includes/form_mahasiswa.php'; ?>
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
function editMhs(data) {
  document.getElementById('edit_id').value      = data.id;
  document.getElementById('edit_user_id').value = data.user_id;
  const f = document.getElementById('formEdit');
  ['nim','nama','email','gender','notelp','prodi','kelas','angkatan','alamat'].forEach(k => {
    const el = f.querySelector(`[name="${k}"]`);
    if (el) el.value = data[k] || '';
  });
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>
