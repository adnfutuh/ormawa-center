<?php
// pages/admin_org/anggota.php
require_once '../../koneksi/koneksi.php';
requireRole('admin');
$pageTitle = 'Anggota';

$uid    = (int)$_SESSION['user_id'];
$ao     = $conn->query("SELECT * FROM admin_organisasi WHERE user_id=$uid LIMIT 1")->fetch_assoc();
$org_id = (int)($ao['organisasi_id'] ?? 0);
if (!$org_id) { redirect('/ormawa_center/pages/admin_org/dashboard.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $mhs_id  = (int)$_POST['mahasiswa_id'];
        $jabatan = esc($conn, $_POST['jabatan'] ?? 'Anggota');
        $periode = esc($conn, $_POST['periode'] ?? '');
        $status  = esc($conn, $_POST['status'] ?? 'aktif');
        $conn->query("INSERT IGNORE INTO anggota_organisasi (mahasiswa_id,organisasi_id,jabatan,periode,status,tgl_bergabung)
                      VALUES ($mhs_id,$org_id,'$jabatan','$periode','$status',CURDATE())");
        logAktivitas($conn, 'Tambah Anggota', "OrgID:$org_id, MhsID:$mhs_id");
    }
    if ($action === 'edit') {
        $id      = (int)$_POST['id'];
        $jabatan = esc($conn, $_POST['jabatan'] ?? 'Anggota');
        $periode = esc($conn, $_POST['periode'] ?? '');
        $status  = esc($conn, $_POST['status'] ?? 'aktif');
        $conn->query("UPDATE anggota_organisasi SET jabatan='$jabatan',periode='$periode',status='$status' WHERE id=$id AND organisasi_id=$org_id");
    }
    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM anggota_organisasi WHERE id=$id AND organisasi_id=$org_id");
    }
    redirect('/ormawa_center/pages/admin_org/anggota.php');
}

$search = esc($conn, $_GET['search'] ?? '');
$where  = $search ? "AND (m.nama LIKE '%$search%' OR m.nim LIKE '%$search%')" : '';

$anggota = $conn->query("
    SELECT ao.*, m.nim, m.nama, m.prodi, m.angkatan, m.foto, u.email
    FROM anggota_organisasi ao
    LEFT JOIN mahasiswa m ON m.id=ao.mahasiswa_id
    LEFT JOIN users u ON u.id=m.user_id
    WHERE ao.organisasi_id=$org_id $where
    ORDER BY ao.created_at DESC
");

// Mahasiswa not yet member
$mhs_available = $conn->query("
    SELECT m.id, m.nim, m.nama FROM mahasiswa m
    WHERE m.id NOT IN (SELECT mahasiswa_id FROM anggota_organisasi WHERE organisasi_id=$org_id)
    ORDER BY m.nama
");
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_admin_org.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div><h2>Anggota Organisasi</h2><p>Kelola keanggotaan organisasi Anda.</p></div>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="fas fa-plus me-2"></i>Tambah Anggota
    </button>
  </div>

  <div class="card-custom mb-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label-custom">Cari Anggota</label>
        <div class="search-box"><i class="fas fa-search"></i>
          <input type="text" name="search" class="form-control" placeholder="Nama atau NIM..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-auto"><button type="submit" class="btn-primary-custom"><i class="fas fa-filter me-1"></i>Filter</button></div>
      <div class="col-auto"><a href="anggota.php" class="btn-outline-custom"><i class="fas fa-times me-1"></i>Reset</a></div>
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
        <thead><tr><th>No</th><th>Mahasiswa</th><th>NIM</th><th>Prodi</th><th>Jabatan</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if ($anggota->num_rows === 0): ?>
          <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada anggota</td></tr>
          <?php endif; ?>
          <?php $no=1; while ($row = $anggota->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <img src="<?= avatarUrl($row['foto']??'', $row['nama']) ?>" class="avatar-sm">
                <div>
                  <div class="fw-600"><?= htmlspecialchars($row['nama']) ?></div>
                  <div class="text-muted" style="font-size:11px"><?= htmlspecialchars($row['email']??'') ?></div>
                </div>
              </div>
            </td>
            <td><code><?= htmlspecialchars($row['nim']??'') ?></code></td>
            <td><?= htmlspecialchars($row['prodi']??'—') ?></td>
            <td><?= htmlspecialchars($row['jabatan']) ?></td>
            <td><?= htmlspecialchars($row['periode']??'—') ?></td>
            <td><span class="badge <?= $row['status']==='aktif'?'badge-aktif':($row['status']==='alumni'?'badge-alumni':'badge-nonaktif') ?>"><?= ucfirst($row['status']) ?></span></td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn-action btn-edit-action" onclick='editAngg(<?= json_encode($row) ?>)'><i class="fas fa-edit"></i></button>
                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus anggota?')">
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
      <div class="modal-header-custom"><h5>Tambah Anggota</h5><button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="tambah">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label-custom">Pilih Mahasiswa <span class="text-danger">*</span></label>
              <select name="mahasiswa_id" class="form-select form-select-custom" required>
                <option value="">— Pilih Mahasiswa —</option>
                <?php while ($m = $mhs_available->fetch_assoc()): ?>
                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nim'].' - '.$m['nama']) ?></option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label-custom">Jabatan</label>
              <input type="text" name="jabatan" class="form-control form-control-custom" value="Anggota" placeholder="Anggota, Ketua, dll">
            </div>
            <div class="col-md-6">
              <label class="form-label-custom">Periode</label>
              <input type="text" name="periode" class="form-control form-control-custom" placeholder="2024/2025">
            </div>
            <div class="col-12">
              <label class="form-label-custom">Status</label>
              <select name="status" class="form-select form-select-custom">
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Non-Aktif</option>
                <option value="alumni">Alumni</option>
              </select>
            </div>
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
      <div class="modal-header-custom"><h5>Edit Anggota</h5><button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button></div>
      <form method="POST" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12" id="edit_nama_display"></div>
            <div class="col-md-6">
              <label class="form-label-custom">Jabatan</label>
              <input type="text" name="jabatan" class="form-control form-control-custom">
            </div>
            <div class="col-md-6">
              <label class="form-label-custom">Periode</label>
              <input type="text" name="periode" class="form-control form-control-custom">
            </div>
            <div class="col-12">
              <label class="form-label-custom">Status</label>
              <select name="status" class="form-select form-select-custom">
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Non-Aktif</option>
                <option value="alumni">Alumni</option>
              </select>
            </div>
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
function editAngg(data) {
  document.getElementById('edit_id').value = data.id;
  document.getElementById('edit_nama_display').innerHTML =
    `<div class="info-chip"><strong>${data.nama}</strong> (${data.nim})</div>`;
  const f = document.getElementById('formEdit');
  ['jabatan','periode','status'].forEach(k => {
    const el = f.querySelector(`[name="${k}"]`);
    if (el) el.value = data[k] || '';
  });
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>
