<?php
// pages/admin_org/prestasi.php
require_once '../../koneksi/koneksi.php';
requireRole('admin');
$pageTitle = 'Prestasi';

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT organisasi_id FROM admin_organisasi WHERE user_id=? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$ao = $stmt->get_result()->fetch_assoc();
$stmt->close();
$org_id = (int)($ao['organisasi_id'] ?? 0);
if (!$org_id) { redirect('/ormawa_center/pages/admin_org/dashboard.php'); }

$valid_tingkat = ['Kampus','Kota','Provinsi','Nasional','Internasional'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['tambah','edit'])) {
        $judul   = trim($_POST['judul'] ?? '');
        $tingkat = in_array($_POST['tingkat'] ?? '', $valid_tingkat, true) ? $_POST['tingkat'] : 'Kampus';
        $tahun   = (int)($_POST['tahun'] ?? date('Y'));
        $ket     = trim($_POST['keterangan'] ?? '');

        if ($judul === '' || $tahun < 2000 || $tahun > (int)date('Y')+1) {
            $_SESSION['flash'] = ['type'=>'danger','msg'=>'Judul dan tahun wajib diisi dengan benar.'];
            redirect('/ormawa_center/pages/admin_org/prestasi.php');
        }

        if ($action === 'tambah') {
            $stmt = $conn->prepare("INSERT INTO prestasi (organisasi_id,judul,tingkat,tahun,keterangan) VALUES (?,?,?,?,?)");
            $stmt->bind_param('issis', $org_id, $judul, $tingkat, $tahun, $ket);
            $stmt->execute();
            $stmt->close();
            logAktivitas($conn, 'Tambah Prestasi', $judul);
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Prestasi berhasil ditambahkan.'];
        } else {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("UPDATE prestasi SET judul=?, tingkat=?, tahun=?, keterangan=? WHERE id=? AND organisasi_id=?");
            $stmt->bind_param('ssisii', $judul, $tingkat, $tahun, $ket, $id, $org_id);
            $stmt->execute();
            $stmt->close();
            logAktivitas($conn, 'Edit Prestasi', "ID:$id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Prestasi berhasil diperbarui.'];
        }
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("DELETE FROM prestasi WHERE id=? AND organisasi_id=?");
        $stmt->bind_param('ii', $id, $org_id);
        $stmt->execute();
        $stmt->close();
        logAktivitas($conn, 'Hapus Prestasi', "ID:$id");
        $_SESSION['flash'] = ['type'=>'success','msg'=>'Prestasi berhasil dihapus.'];
    }

    redirect('/ormawa_center/pages/admin_org/prestasi.php');
}

$search = trim($_GET['search'] ?? '');
$tk_f   = $_GET['tingkat'] ?? '';
$sql    = "SELECT * FROM prestasi WHERE organisasi_id=?";
$types  = 'i'; $params = [$org_id];
if ($search !== '') { $sql .= " AND judul LIKE ?"; $types.='s'; $params[]='%'.$search.'%'; }
if (in_array($tk_f, $valid_tingkat, true)) { $sql.=" AND tingkat=?"; $types.='s'; $params[]=$tk_f; }
$sql .= " ORDER BY tahun DESC, id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$prestasi = $stmt->get_result();

$tingkat_badge = [
    'Kampus'        => 'badge-hima',
    'Kota'          => 'badge-bem',
    'Provinsi'      => 'badge-ukm',
    'Nasional'      => 'badge-success',
    'Internasional' => 'badge-gold',
];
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

  <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div><h2>Prestasi</h2><p>Daftar prestasi yang diraih organisasi Anda.</p></div>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="fas fa-plus me-2"></i>Tambah Prestasi
    </button>
  </div>

  <div class="card-custom mb-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label-custom">Cari</label>
        <div class="search-box"><i class="fas fa-search"></i>
          <input type="text" name="search" class="form-control" placeholder="Judul prestasi..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label-custom">Tingkat</label>
        <select name="tingkat" class="form-select">
          <option value="">Semua</option>
          <?php foreach($valid_tingkat as $t): ?>
          <option value="<?= $t ?>" <?= $tk_f===$t?'selected':'' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto"><button type="submit" class="btn-primary-custom"><i class="fas fa-filter me-1"></i>Filter</button></div>
      <div class="col-auto"><a href="prestasi.php" class="btn-outline-custom"><i class="fas fa-times me-1"></i>Reset</a></div>
    </form>
  </div>

  <div class="card-custom">
    <div class="table-responsive">
      <table class="table-custom">
        <style>
          th,td{
            padding :20px;
          }
        </style>
        <thead><tr><th>No</th><th>Prestasi</th><th>Tingkat</th><th>Tahun</th><th>Keterangan</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if ($prestasi->num_rows === 0): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data prestasi</td></tr>
          <?php endif; ?>
          <?php $no=1; while ($row = $prestasi->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="trophy-icon"><i class="fas fa-trophy text-warning"></i></div>
                <strong><?= htmlspecialchars($row['judul']) ?></strong>
              </div>
            </td>
            <td><span class="badge-tingkat <?= $tingkat_badge[$row['tingkat']] ?? '' ?>"><?= htmlspecialchars($row['tingkat']) ?></span></td>
            <td><?= (int)$row['tahun'] ?></td>
            <td><small><?= htmlspecialchars(mb_strimwidth($row['keterangan']??'',0,80,'...')) ?></small></td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn-action btn-edit-action" onclick='editPres(<?= json_encode($row, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="fas fa-edit"></i></button>
                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus prestasi ini?')">
                  <input type="hidden" name="action" value="hapus">
                  <input type="hidden" name="id" value="<?= $row['id'] ?>">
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
      <div class="modal-header-custom"><h5>Tambah Prestasi</h5><button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="tambah">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12"><label class="form-label-custom">Nama Prestasi <span class="text-danger">*</span></label>
              <input type="text" name="judul" class="form-control form-control-custom" required placeholder="Juara 1 Kompetisi..."></div>
            <div class="col-md-6"><label class="form-label-custom">Tingkat</label>
              <select name="tingkat" class="form-select form-select-custom">
                <?php foreach($valid_tingkat as $t): ?>
                <option value="<?= $t ?>"><?= $t ?></option>
                <?php endforeach; ?>
              </select></div>
            <div class="col-md-6"><label class="form-label-custom">Tahun</label>
              <input type="number" name="tahun" class="form-control form-control-custom" value="<?= date('Y') ?>" min="2000" max="<?= date('Y')+1 ?>"></div>
            <div class="col-12"><label class="form-label-custom">Keterangan</label>
              <textarea name="keterangan" class="form-control form-control-custom" rows="3"></textarea></div>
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
      <div class="modal-header-custom"><h5>Edit Prestasi</h5><button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button></div>
      <form method="POST" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12"><label class="form-label-custom">Nama Prestasi <span class="text-danger">*</span></label>
              <input type="text" name="judul" class="form-control form-control-custom" required></div>
            <div class="col-md-6"><label class="form-label-custom">Tingkat</label>
              <select name="tingkat" class="form-select form-select-custom">
                <?php foreach($valid_tingkat as $t): ?>
                <option value="<?= $t ?>"><?= $t ?></option>
                <?php endforeach; ?>
              </select></div>
            <div class="col-md-6"><label class="form-label-custom">Tahun</label>
              <input type="number" name="tahun" class="form-control form-control-custom" min="2000" max="<?= date('Y')+1 ?>"></div>
            <div class="col-12"><label class="form-label-custom">Keterangan</label>
              <textarea name="keterangan" class="form-control form-control-custom" rows="3"></textarea></div>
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
function editPres(data) {
  document.getElementById('edit_id').value = data.id;
  const f = document.getElementById('formEdit');
  ['judul','tingkat','tahun','keterangan'].forEach(k => {
    const el = f.querySelector(`[name="${k}"]`);
    if (el) el.value = data[k] || '';
  });
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

