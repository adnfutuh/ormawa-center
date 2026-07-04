<?php
// pages/super_admin/prestasi.php
require_once '../../koneksi/koneksi.php';
requireRole('super_admin');
$pageTitle = 'Prestasi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['tambah','edit'])) {
        $judul   = esc($conn, $_POST['judul'] ?? '');
        $org_id  = (int)($_POST['organisasi_id'] ?? 0);
        $tingkat = esc($conn, $_POST['tingkat'] ?? 'Kampus');
        $tahun   = (int)($_POST['tahun'] ?? date('Y'));
        $ket     = esc($conn, $_POST['keterangan'] ?? '');
        if ($action === 'tambah') {
            $conn->query("INSERT INTO prestasi (organisasi_id,judul,tingkat,tahun,keterangan) VALUES ($org_id,'$judul','$tingkat',$tahun,'$ket')");
            logAktivitas($conn, 'Tambah Prestasi', $judul);
        } else {
            $id = (int)$_POST['id'];
            $conn->query("UPDATE prestasi SET organisasi_id=$org_id,judul='$judul',tingkat='$tingkat',tahun=$tahun,keterangan='$ket' WHERE id=$id");
        }
    }
    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM prestasi WHERE id=$id");
    }
    redirect('/ormawa_center/pages/super_admin/prestasi.php');
}

$search = esc($conn, $_GET['search'] ?? '');
$tk_f   = esc($conn, $_GET['tingkat'] ?? '');
$where  = "WHERE 1=1";
if ($search) $where .= " AND (p.judul LIKE '%$search%')";
if ($tk_f)   $where .= " AND p.tingkat='$tk_f'";

$prestasi  = $conn->query("
    SELECT p.*, o.nama AS org_nama, o.singkatan
    FROM prestasi p LEFT JOIN organisasi o ON o.id=p.organisasi_id
    $where ORDER BY p.tahun DESC, p.id DESC
");
$orgs_list = $conn->query("SELECT id,nama,singkatan FROM organisasi WHERE status='aktif' ORDER BY nama");

$tingkat_badge = [
    'Kampus'         => 'badge-hima',
    'Kota'           => 'badge-bem',
    'Provinsi'       => 'badge-ukm',
    'Nasional'       => 'badge-success',
    'Internasional'  => 'badge-gold',
];
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_super_admin.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div><h2>Prestasi</h2><p>Daftar prestasi seluruh organisasi mahasiswa.</p></div>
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
          <?php foreach(['Kampus','Kota','Provinsi','Nasional','Internasional'] as $t): ?>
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
          th,td {
            padding: 10px;
          }
        </style>
        <thead><tr><th>No</th><th>Prestasi</th><th>Organisasi</th><th>Tingkat</th><th>Tahun</th><th>Keterangan</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if ($prestasi->num_rows === 0): ?>
          <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data prestasi</td></tr>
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
            <td><?= htmlspecialchars($row['org_nama']??'—') ?></td>
            <td><span class="badge-tingkat <?= $tingkat_badge[$row['tingkat']] ?? '' ?>"><?= $row['tingkat'] ?></span></td>
            <td><?= $row['tahun'] ?></td>
            <td><small><?= htmlspecialchars(mb_strimwidth($row['keterangan']??'',0,60,'...')) ?></small></td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn-action btn-edit-action" onclick='editPrestasi(<?= json_encode($row) ?>)'><i class="fas fa-edit"></i></button>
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
          <?php $orgs_list->data_seek(0); include '../../includes/form_prestasi.php'; ?>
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
          <?php $orgs_list->data_seek(0); include '../../includes/form_prestasi.php'; ?>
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
function editPrestasi(data) {
  document.getElementById('edit_id').value = data.id;
  const f = document.getElementById('formEdit');
  ['judul','tingkat','tahun','keterangan'].forEach(k => {
    const el = f.querySelector(`[name="${k}"]`);
    if (el) el.value = data[k] || '';
  });
  const orgSel = f.querySelector('[name="organisasi_id"]');
  if (orgSel) orgSel.value = data.organisasi_id || '';
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>
