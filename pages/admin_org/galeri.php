<?php
// pages/admin_org/galeri.php
require_once '../../koneksi/koneksi.php';
requireRole('admin');
$pageTitle = 'Galeri';

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT organisasi_id FROM admin_organisasi WHERE user_id=? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$ao = $stmt->get_result()->fetch_assoc();
$stmt->close();
$org_id = (int)($ao['organisasi_id'] ?? 0);
if (!$org_id) { redirect('/ormawa_center/pages/admin_org/dashboard.php'); }

$upload_dir = __DIR__ . '/../../uploads/galeri/';
if (!is_dir($upload_dir)) @mkdir($upload_dir, 0775, true);

function uploadFoto(&$err, $required = true) {
    global $upload_dir;
    if (empty($_FILES['foto']['name'])) {
        if ($required) $err = 'Foto wajib di-upload.';
        return '';
    }
    $f = $_FILES['foto'];
    if ($f['error'] !== UPLOAD_ERR_OK) { $err = 'Gagal upload foto.'; return ''; }
    if ($f['size'] > 5 * 1024 * 1024)  { $err = 'Ukuran foto maksimal 5MB.'; return ''; }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) { $err = 'Format foto tidak didukung.'; return ''; }
    $newName = 'gal_' . time() . '_' . rand(1000,9999) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $upload_dir . $newName)) { $err = 'Gagal menyimpan foto.'; return ''; }
    return $newName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $err = '';

    if (in_array($action, ['tambah','edit'])) {
        $judul      = trim($_POST['judul'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        $keg_id     = ($_POST['kegiatan_id'] ?? '') !== '' ? (int)$_POST['kegiatan_id'] : null;

        if ($judul === '') {
            $_SESSION['flash'] = ['type'=>'danger','msg'=>'Judul wajib diisi.'];
            redirect('/ormawa_center/pages/admin_org/galeri.php');
        }

        // Pastikan kegiatan_id milik organisasi ini (jika diisi)
        if ($keg_id !== null) {
            $chk = $conn->prepare("SELECT id FROM kegiatan WHERE id=? AND organisasi_id=?");
            $chk->bind_param('ii', $keg_id, $org_id);
            $chk->execute();
            if (!$chk->get_result()->fetch_assoc()) $keg_id = null;
            $chk->close();
        }

        if ($action === 'tambah') {
            $foto = uploadFoto($err, true);
            if ($err) {
                $_SESSION['flash'] = ['type'=>'danger','msg'=>$err];
                redirect('/ormawa_center/pages/admin_org/galeri.php');
            }
            $stmt = $conn->prepare("INSERT INTO galeri (organisasi_id,kegiatan_id,judul,foto,keterangan,uploaded_by) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('iisssi', $org_id, $keg_id, $judul, $foto, $keterangan, $uid);
            $stmt->execute();
            $stmt->close();
            logAktivitas($conn, 'Tambah Galeri', $judul);
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Foto berhasil ditambahkan ke galeri.'];
        } else {
            $id   = (int)$_POST['id'];
            $foto = $_POST['foto_lama'] ?? '';
            $newFoto = uploadFoto($err, false);
            if ($err) {
                $_SESSION['flash'] = ['type'=>'danger','msg'=>$err];
                redirect('/ormawa_center/pages/admin_org/galeri.php');
            }
            if ($newFoto) {
                if ($foto && file_exists($upload_dir . $foto)) @unlink($upload_dir . $foto);
                $foto = $newFoto;
            }
            $stmt = $conn->prepare("UPDATE galeri SET kegiatan_id=?, judul=?, foto=?, keterangan=? WHERE id=? AND organisasi_id=?");
            $stmt->bind_param('isssii', $keg_id, $judul, $foto, $keterangan, $id, $org_id);
            $stmt->execute();
            $stmt->close();
            logAktivitas($conn, 'Edit Galeri', "ID:$id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Galeri berhasil diperbarui.'];
        }
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $st = $conn->prepare("SELECT foto FROM galeri WHERE id=? AND organisasi_id=?");
        $st->bind_param('ii', $id, $org_id);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        if ($row) {
            if ($row['foto'] && file_exists($upload_dir . $row['foto'])) @unlink($upload_dir . $row['foto']);
            $st = $conn->prepare("DELETE FROM galeri WHERE id=? AND organisasi_id=?");
            $st->bind_param('ii', $id, $org_id);
            $st->execute();
            $st->close();
            logAktivitas($conn, 'Hapus Galeri', "ID:$id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Foto berhasil dihapus.'];
        }
    }

    redirect('/ormawa_center/pages/admin_org/galeri.php');
}

$search = trim($_GET['search'] ?? '');
$sql    = "SELECT g.*, k.judul AS kegiatan_judul FROM galeri g
           LEFT JOIN kegiatan k ON k.id=g.kegiatan_id
           WHERE g.organisasi_id=?";
$types = 'i'; $params = [$org_id];
if ($search !== '') {
    $sql .= " AND g.judul LIKE ?";
    $types .= 's'; $params[] = '%' . $search . '%';
}
$sql .= " ORDER BY g.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$galeri = $stmt->get_result();

$kegList = $conn->prepare("SELECT id, judul FROM kegiatan WHERE organisasi_id=? ORDER BY tanggal DESC");
$kegList->bind_param('i', $org_id);
$kegList->execute();
$kegList = $kegList->get_result();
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
    <div><h2>Galeri</h2><p>Dokumentasi foto kegiatan organisasi.</p></div>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="fas fa-plus me-2"></i>Tambah Foto
    </button>
  </div>

  <div class="card-custom mb-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-8">
        <label class="form-label-custom">Cari</label>
        <div class="search-box"><i class="fas fa-search"></i>
          <input type="text" name="search" class="form-control" placeholder="Judul foto..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-auto"><button type="submit" class="btn-primary-custom"><i class="fas fa-filter me-1"></i>Filter</button></div>
      <div class="col-auto"><a href="galeri.php" class="btn-outline-custom"><i class="fas fa-times me-1"></i>Reset</a></div>
    </form>
  </div>

  <div class="row g-3">
    <?php if ($galeri->num_rows === 0): ?>
    <div class="col-12"><div class="empty-state"><i class="fas fa-images"></i><p>Belum ada foto di galeri.</p></div></div>
    <?php endif; ?>
    <?php while ($g = $galeri->fetch_assoc()): ?>
    <div class="col-6 col-md-4 col-xl-3">
      <div class="card-custom h-100 overflow-hidden">
        <?php if ($g['foto'] && file_exists('../../uploads/galeri/'.$g['foto'])): ?>
        <div style="aspect-ratio:4/3; overflow:hidden; cursor:zoom-in"
             onclick="previewImg('/ormawa_center/uploads/galeri/<?= htmlspecialchars($g['foto']) ?>','<?= htmlspecialchars(addslashes($g['judul'])) ?>')">
          <img src="/ormawa_center/uploads/galeri/<?= htmlspecialchars($g['foto']) ?>" style="width:100%;height:100%;object-fit:cover">
        </div>
        <?php endif; ?>
        <div class="p-3">
          <h6 class="fw-700 mb-1"><?= htmlspecialchars($g['judul']) ?></h6>
          <?php if ($g['kegiatan_judul']): ?>
          <div class="text-muted small mb-2"><i class="fas fa-calendar-alt me-1"></i><?= htmlspecialchars($g['kegiatan_judul']) ?></div>
          <?php endif; ?>
          <?php if ($g['keterangan']): ?>
          <p class="text-muted small mb-2"><?= htmlspecialchars(mb_strimwidth($g['keterangan'], 0, 80, '...')) ?></p>
          <?php endif; ?>
          <div class="d-flex gap-1">
            <button class="btn-action btn-edit-action" onclick='editGal(<?= json_encode($g, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)' title="Edit"><i class="fas fa-edit"></i></button>
            <form method="POST" class="d-inline" onsubmit="return confirm('Hapus foto ini?')">
              <input type="hidden" name="action" value="hapus">
              <input type="hidden" name="id" value="<?= $g['id'] ?>">
              <button class="btn-action btn-danger-action" title="Hapus"><i class="fas fa-trash"></i></button>
            </form>
          </div>
        </div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>

</div></div></div>

<!-- Modal Preview -->
<div class="modal fade" id="modalPreview" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom">
        <h5 id="prevTitle">Preview</h5>
        <button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button>
      </div>
      <div class="modal-body p-0 text-center bg-dark"><img id="prevImg" src="" style="max-width:100%; max-height:80vh"></div>
    </div>
  </div>
</div>

<!-- Modal Tambah -->
<?php $kegList->data_seek(0); ?>
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom"><h5>Tambah Foto</h5><button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button></div>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12"><label class="form-label-custom">Judul <span class="text-danger">*</span></label>
              <input type="text" name="judul" class="form-control form-control-custom" required></div>
            <div class="col-12"><label class="form-label-custom">Foto <span class="text-danger">*</span></label>
              <input type="file" name="foto" class="form-control form-control-custom" accept="image/*" required>
              <small class="text-muted">JPG, PNG, WEBP, GIF — maks 5MB</small></div>
            <div class="col-12"><label class="form-label-custom">Kegiatan Terkait (opsional)</label>
              <select name="kegiatan_id" class="form-select form-select-custom">
                <option value="">— Tidak terkait kegiatan —</option>
                <?php while ($k = $kegList->fetch_assoc()): ?>
                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['judul']) ?></option>
                <?php endwhile; ?>
              </select></div>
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
<?php $kegList->data_seek(0); ?>
<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom"><h5>Edit Foto</h5><button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button></div>
      <form method="POST" enctype="multipart/form-data" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <input type="hidden" name="foto_lama" id="edit_foto_lama">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12 text-center"><img id="edit_preview" src="" style="max-height:160px; border-radius:8px; display:none"></div>
            <div class="col-12"><label class="form-label-custom">Judul <span class="text-danger">*</span></label>
              <input type="text" name="judul" class="form-control form-control-custom" required></div>
            <div class="col-12"><label class="form-label-custom">Ganti Foto</label>
              <input type="file" name="foto" class="form-control form-control-custom" accept="image/*">
              <small class="text-muted">Kosongkan jika tidak diganti. Maks 5MB</small></div>
            <div class="col-12"><label class="form-label-custom">Kegiatan Terkait (opsional)</label>
              <select name="kegiatan_id" class="form-select form-select-custom">
                <option value="">— Tidak terkait kegiatan —</option>
                <?php while ($k = $kegList->fetch_assoc()): ?>
                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['judul']) ?></option>
                <?php endwhile; ?>
              </select></div>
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
function previewImg(src, title) {
  document.getElementById('prevImg').src = src;
  document.getElementById('prevTitle').textContent = title;
  new bootstrap.Modal(document.getElementById('modalPreview')).show();
}
function editGal(data) {
  document.getElementById('edit_id').value        = data.id;
  document.getElementById('edit_foto_lama').value = data.foto || '';
  const f = document.getElementById('formEdit');
  f.querySelector('[name="judul"]').value       = data.judul || '';
  f.querySelector('[name="keterangan"]').value  = data.keterangan || '';
  f.querySelector('[name="kegiatan_id"]').value = data.kegiatan_id || '';
  const img = document.getElementById('edit_preview');
  if (data.foto) {
    img.src = '/ormawa_center/uploads/galeri/' + data.foto;
    img.style.display = 'inline-block';
  } else { img.style.display = 'none'; }
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

