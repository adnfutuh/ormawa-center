<?php
// pages/admin_org/pengumuman.php
require_once '../../koneksi/koneksi.php';
requireRole('admin');
$pageTitle = 'Pengumuman';

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT organisasi_id FROM admin_organisasi WHERE user_id=? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$ao = $stmt->get_result()->fetch_assoc();
$stmt->close();
$org_id = (int)($ao['organisasi_id'] ?? 0);
if (!$org_id) { redirect('/ormawa_center/pages/admin_org/dashboard.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['tambah','edit'])) {
        $judul     = trim($_POST['judul'] ?? '');
        $konten    = trim($_POST['konten'] ?? '');
        $is_pinned = !empty($_POST['is_pinned']) ? 1 : 0;

        if ($judul === '' || $konten === '') {
            $_SESSION['flash'] = ['type'=>'danger','msg'=>'Judul dan konten wajib diisi.'];
            redirect('/ormawa_center/pages/admin_org/pengumuman.php');
        }

        if ($action === 'tambah') {
            $stmt = $conn->prepare("INSERT INTO pengumuman (organisasi_id,judul,konten,penulis_id,is_pinned) VALUES (?,?,?,?,?)");
            $stmt->bind_param('issii', $org_id, $judul, $konten, $uid, $is_pinned);
            $stmt->execute();
            $stmt->close();
            logAktivitas($conn, 'Tambah Pengumuman', $judul);
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Pengumuman berhasil ditambahkan.'];
        } else {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("UPDATE pengumuman SET judul=?, konten=?, is_pinned=? WHERE id=? AND organisasi_id=?");
            $stmt->bind_param('ssiii', $judul, $konten, $is_pinned, $id, $org_id);
            $stmt->execute();
            $stmt->close();
            logAktivitas($conn, 'Edit Pengumuman', "ID:$id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Pengumuman berhasil diperbarui.'];
        }
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("DELETE FROM pengumuman WHERE id=? AND organisasi_id=?");
        $stmt->bind_param('ii', $id, $org_id);
        $stmt->execute();
        $stmt->close();
        logAktivitas($conn, 'Hapus Pengumuman', "ID:$id");
        $_SESSION['flash'] = ['type'=>'success','msg'=>'Pengumuman berhasil dihapus.'];
    }

    if ($action === 'toggle_pin') {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("UPDATE pengumuman SET is_pinned = IF(is_pinned=1,0,1) WHERE id=? AND organisasi_id=?");
        $stmt->bind_param('ii', $id, $org_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash'] = ['type'=>'success','msg'=>'Status pin diperbarui.'];
    }

    redirect('/ormawa_center/pages/admin_org/pengumuman.php');
}

$search = trim($_GET['search'] ?? '');
$sql    = "SELECT p.*, u.nama AS penulis FROM pengumuman p LEFT JOIN users u ON u.id=p.penulis_id WHERE p.organisasi_id=?";
$types  = 'i'; $params = [$org_id];
if ($search !== '') {
    $sql .= " AND p.judul LIKE ?";
    $types .= 's'; $params[] = '%' . $search . '%';
}
$sql .= " ORDER BY p.is_pinned DESC, p.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$pengumuman = $stmt->get_result();

$detail = null;
if (isset($_GET['detail'])) {
    $did = (int)$_GET['detail'];
    $st = $conn->prepare("SELECT p.*, u.nama AS penulis FROM pengumuman p LEFT JOIN users u ON u.id=p.penulis_id WHERE p.id=? AND p.organisasi_id=?");
    $st->bind_param('ii', $did, $org_id);
    $st->execute();
    $detail = $st->get_result()->fetch_assoc();
    $st->close();
}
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
    <div><h2>Pengumuman</h2><p>Kelola pengumuman untuk anggota organisasi Anda.</p></div>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="fas fa-plus me-2"></i>Tambah Pengumuman
    </button>
  </div>

  <div class="card-custom mb-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-8">
        <label class="form-label-custom">Cari Pengumuman</label>
        <div class="search-box"><i class="fas fa-search"></i>
          <input type="text" name="search" class="form-control" placeholder="Judul pengumuman..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-auto"><button type="submit" class="btn-primary-custom"><i class="fas fa-filter me-1"></i>Filter</button></div>
      <div class="col-auto"><a href="pengumuman.php" class="btn-outline-custom"><i class="fas fa-times me-1"></i>Reset</a></div>
    </form>
  </div>

  <div class="row g-3">
    <?php if ($pengumuman->num_rows === 0): ?>
    <div class="col-12"><div class="empty-state"><i class="fas fa-bullhorn"></i><p>Belum ada pengumuman.</p></div></div>
    <?php endif; ?>
    <?php while ($row = $pengumuman->fetch_assoc()): ?>
    <div class="col-12">
      <div class="card-custom p-4 <?= $row['is_pinned'] ? 'border border-2 border-warning' : '' ?>">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
          <div class="flex-grow-1">
            <div class="d-flex align-items-center gap-2 mb-1">
              <?php if ($row['is_pinned']): ?>
              <span class="badge bg-warning text-dark"><i class="fas fa-thumbtack me-1"></i>Pinned</span>
              <?php endif; ?>
              <h5 class="fw-700 mb-0"><?= htmlspecialchars($row['judul']) ?></h5>
            </div>
            <div class="text-muted small mb-2">
              <i class="fas fa-user me-1"></i><?= htmlspecialchars($row['penulis'] ?? '-') ?>
              · <i class="fas fa-clock ms-1 me-1"></i><?= date('d M Y, H:i', strtotime($row['created_at'])) ?>
            </div>
            <p class="mb-0"><?= nl2br(htmlspecialchars(mb_strimwidth($row['konten'], 0, 220, '...'))) ?></p>
          </div>
          <div class="d-flex gap-1 flex-shrink-0">
            <a href="?detail=<?= $row['id'] ?>" class="btn-action btn-info-action" title="Detail"><i class="fas fa-eye"></i></a>
            <form method="POST" class="d-inline">
              <input type="hidden" name="action" value="toggle_pin">
              <input type="hidden" name="id" value="<?= $row['id'] ?>">
              <button class="btn-action btn-warning-action" title="<?= $row['is_pinned']?'Unpin':'Pin' ?>"><i class="fas fa-thumbtack"></i></button>
            </form>
            <button class="btn-action btn-edit-action" title="Edit" onclick='editPeng(<?= json_encode($row, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="fas fa-edit"></i></button>
            <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengumuman ini?')">
              <input type="hidden" name="action" value="hapus">
              <input type="hidden" name="id" value="<?= $row['id'] ?>">
              <button class="btn-action btn-danger-action" title="Hapus"><i class="fas fa-trash"></i></button>
            </form>
          </div>
        </div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>

  <?php if ($detail): ?>
  <div class="modal fade show d-block" style="background:rgba(0,0,0,.5)" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content modal-custom">
        <div class="modal-header-custom">
          <h5><?= $detail['is_pinned'] ? '<i class="fas fa-thumbtack text-warning me-2"></i>' : '' ?>Detail Pengumuman</h5>
          <a href="pengumuman.php" class="btn-close-custom"><i class="fas fa-times"></i></a>
        </div>
        <div class="modal-body p-4">
          <h4><?= htmlspecialchars($detail['judul']) ?></h4>
          <div class="text-muted small mb-3">
            <i class="fas fa-user me-1"></i><?= htmlspecialchars($detail['penulis'] ?? '-') ?>
            · <i class="fas fa-clock ms-1 me-1"></i><?= date('d M Y, H:i', strtotime($detail['created_at'])) ?>
          </div>
          <div><?= nl2br(htmlspecialchars($detail['konten'])) ?></div>
        </div>
        <div class="modal-footer-custom"><a href="pengumuman.php" class="btn-outline-custom">Tutup</a></div>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div></div></div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom"><h5>Tambah Pengumuman</h5><button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="tambah">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12"><label class="form-label-custom">Judul <span class="text-danger">*</span></label>
              <input type="text" name="judul" class="form-control form-control-custom" required></div>
            <div class="col-12"><label class="form-label-custom">Konten <span class="text-danger">*</span></label>
              <textarea name="konten" class="form-control form-control-custom" rows="6" required></textarea></div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_pinned" id="pin1" value="1">
                <label class="form-check-label" for="pin1"><i class="fas fa-thumbtack me-1 text-warning"></i>Pin pengumuman ini di atas</label>
              </div>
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
  <div class="modal-dialog modal-lg">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom"><h5>Edit Pengumuman</h5><button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button></div>
      <form method="POST" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12"><label class="form-label-custom">Judul <span class="text-danger">*</span></label>
              <input type="text" name="judul" class="form-control form-control-custom" required></div>
            <div class="col-12"><label class="form-label-custom">Konten <span class="text-danger">*</span></label>
              <textarea name="konten" class="form-control form-control-custom" rows="6" required></textarea></div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_pinned" id="pin2" value="1">
                <label class="form-check-label" for="pin2"><i class="fas fa-thumbtack me-1 text-warning"></i>Pin pengumuman ini di atas</label>
              </div>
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
function editPeng(data) {
  document.getElementById('edit_id').value = data.id;
  const f = document.getElementById('formEdit');
  f.querySelector('[name="judul"]').value  = data.judul || '';
  f.querySelector('[name="konten"]').value = data.konten || '';
  f.querySelector('[name="is_pinned"]').checked = String(data.is_pinned) === '1';
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>
