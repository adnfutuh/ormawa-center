<?php
// pages/admin_org/kegiatan.php
require_once '../../koneksi/koneksi.php';
requireRole('admin');
$pageTitle = 'Kegiatan';

// ── Pastikan admin terhubung ke organisasi
$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT organisasi_id FROM admin_organisasi WHERE user_id=? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$ao = $stmt->get_result()->fetch_assoc();
$stmt->close();
$org_id = (int)($ao['organisasi_id'] ?? 0);
if (!$org_id) { redirect('/ormawa_center/pages/admin_org/dashboard.php'); }

// ── Pastikan folder upload ada
$upload_dir = __DIR__ . '/../../uploads/kegiatan/';
if (!is_dir($upload_dir)) @mkdir($upload_dir, 0775, true);

// ── Helper upload poster
function uploadPoster(&$err) {
    global $upload_dir;
    if (empty($_FILES['poster']['name'])) return '';
    $f = $_FILES['poster'];
    if ($f['error'] !== UPLOAD_ERR_OK) { $err = 'Gagal upload poster.'; return ''; }
    if ($f['size'] > 3 * 1024 * 1024)  { $err = 'Ukuran poster maksimal 3MB.'; return ''; }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','webp'])) { $err = 'Format poster tidak didukung.'; return ''; }
    $newName = 'poster_' . time() . '_' . rand(1000,9999) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $upload_dir . $newName)) { $err = 'Gagal menyimpan poster.'; return ''; }
    return $newName;
}

// ── Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $err = '';

    if (in_array($action, ['tambah','edit'])) {
        $judul     = trim($_POST['judul'] ?? '');
        $tanggal   = trim($_POST['tanggal'] ?? '');
        $waktu_m   = trim($_POST['waktu_mulai'] ?? '') ?: null;
        $waktu_s   = trim($_POST['waktu_selesai'] ?? '') ?: null;
        $lokasi    = trim($_POST['lokasi'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $kuota     = ($_POST['kuota'] ?? '') !== '' ? (int)$_POST['kuota'] : null;
        $status    = in_array($_POST['status'] ?? '', ['upcoming','ongoing','selesai','dibatalkan']) ? $_POST['status'] : 'upcoming';

        if ($judul === '' || $tanggal === '') {
            $_SESSION['flash'] = ['type'=>'danger', 'msg'=>'Judul dan tanggal wajib diisi.'];
            redirect('/ormawa_center/pages/admin_org/kegiatan.php');
        }

        $poster = $_POST['poster_lama'] ?? '';
        $newPoster = uploadPoster($err);
        if ($err) {
            $_SESSION['flash'] = ['type'=>'danger', 'msg'=>$err];
            redirect('/ormawa_center/pages/admin_org/kegiatan.php');
        }
        if ($newPoster) {
            // Hapus poster lama jika ada
            if ($poster && file_exists($upload_dir . $poster)) @unlink($upload_dir . $poster);
            $poster = $newPoster;
        }

        if ($action === 'tambah') {
            $stmt = $conn->prepare("INSERT INTO kegiatan
                (organisasi_id,judul,deskripsi,tanggal,waktu_mulai,waktu_selesai,lokasi,poster,kuota,status,created_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('isssssssisi',
                $org_id, $judul, $deskripsi, $tanggal, $waktu_m, $waktu_s, $lokasi, $poster, $kuota, $status, $uid);
            $stmt->execute();
            $stmt->close();
            logAktivitas($conn, 'Tambah Kegiatan', $judul);
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Kegiatan berhasil ditambahkan.'];
        } else {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("UPDATE kegiatan SET
                judul=?, deskripsi=?, tanggal=?, waktu_mulai=?, waktu_selesai=?, lokasi=?, poster=?, kuota=?, status=?
                WHERE id=? AND organisasi_id=?");
            $stmt->bind_param('sssssssisii',
                $judul, $deskripsi, $tanggal, $waktu_m, $waktu_s, $lokasi, $poster, $kuota, $status, $id, $org_id);
            $stmt->execute();
            $stmt->close();
            logAktivitas($conn, 'Edit Kegiatan', "ID:$id, $judul");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Kegiatan berhasil diperbarui.'];
        }
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        // Ambil poster untuk dihapus
        $st = $conn->prepare("SELECT poster FROM kegiatan WHERE id=? AND organisasi_id=?");
        $st->bind_param('ii', $id, $org_id);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        if ($row) {
            if ($row['poster'] && file_exists($upload_dir . $row['poster'])) @unlink($upload_dir . $row['poster']);
            $st = $conn->prepare("DELETE FROM kegiatan WHERE id=? AND organisasi_id=?");
            $st->bind_param('ii', $id, $org_id);
            $st->execute();
            $st->close();
            logAktivitas($conn, 'Hapus Kegiatan', "ID:$id");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Kegiatan berhasil dihapus.'];
        } else {
            $_SESSION['flash'] = ['type'=>'danger','msg'=>'Kegiatan tidak ditemukan.'];
        }
    }

    redirect('/ormawa_center/pages/admin_org/kegiatan.php');
}

// ── Filter & list
$search = trim($_GET['search'] ?? '');
$stat_f = $_GET['status'] ?? '';
$valid_status = ['upcoming','ongoing','selesai','dibatalkan'];

$sql    = "SELECT * FROM kegiatan WHERE organisasi_id=?";
$types  = 'i';
$params = [$org_id];
if ($search !== '') {
    $sql .= " AND judul LIKE ?";
    $types .= 's';
    $params[] = '%' . $search . '%';
}
if (in_array($stat_f, $valid_status, true)) {
    $sql .= " AND status=?";
    $types .= 's';
    $params[] = $stat_f;
}
$sql .= " ORDER BY tanggal DESC, id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$kegiatan = $stmt->get_result();

// ── Detail
$detail = null;
if (isset($_GET['detail'])) {
    $did = (int)$_GET['detail'];
    $st = $conn->prepare("SELECT * FROM kegiatan WHERE id=? AND organisasi_id=?");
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
    <div><h2>Kegiatan</h2><p>Kelola kegiatan organisasi Anda.</p></div>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="fas fa-plus me-2"></i>Tambah Kegiatan
    </button>
  </div>

  <div class="card-custom mb-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label-custom">Cari Kegiatan</label>
        <div class="search-box"><i class="fas fa-search"></i>
          <input type="text" name="search" class="form-control" placeholder="Judul kegiatan..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label-custom">Status</label>
        <select name="status" class="form-select form-select-custom">
          <option value="">Semua</option>
          <?php foreach($valid_status as $s): ?>
          <option value="<?= $s ?>" <?= $stat_f===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto"><button type="submit" class="btn-primary-custom"><i class="fas fa-filter me-1"></i>Filter</button></div>
      <div class="col-auto"><a href="kegiatan.php" class="btn-outline-custom"><i class="fas fa-times me-1"></i>Reset</a></div>
    </form>
  </div>

  <div class="row g-4">
    <?php if ($kegiatan->num_rows === 0): ?>
    <div class="col-12"><div class="empty-state"><i class="fas fa-calendar-alt"></i><p>Belum ada kegiatan.</p></div></div>
    <?php endif; ?>
    <?php while ($keg = $kegiatan->fetch_assoc()): ?>
    <div class="col-12 col-md-6 col-xl-4">
      <div class="kegiatan-card">
        <?php if ($keg['poster'] && file_exists('../../uploads/kegiatan/'.$keg['poster'])): ?>
        <div class="card-poster">
          <img src="/ormawa_center/uploads/kegiatan/<?= htmlspecialchars($keg['poster']) ?>" alt="Poster kegiatan">
        </div>
        <?php else: ?>
        <div class="card-poster">
          <i class="fas fa-calendar-alt"></i>
        </div>
        <?php endif; ?>
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start mb-3 gap-2">
            <span class="badge bg-primary-subtle text-primary" style="font-size:.75rem;padding:.35rem .65rem;border-radius:999px;"><?= formatTanggal($keg['tanggal']) ?></span>
            <?= badgeStatusKegiatan($keg['status']) ?>
          </div>
          <div class="card-title"><?= htmlspecialchars($keg['judul']) ?></div>
          <?php if ($keg['lokasi'] || $keg['waktu_mulai'] || $keg['kuota']): ?>
          <div class="card-meta flex-column align-items-start gap-2">
            <?php if ($keg['waktu_mulai']): ?><span><i class="fas fa-clock"></i> <?= substr($keg['waktu_mulai'],0,5) ?><?= $keg['waktu_selesai'] ? ' – '.substr($keg['waktu_selesai'],0,5) : '' ?></span><?php endif; ?>
            <?php if ($keg['lokasi']): ?><span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars(mb_strimwidth($keg['lokasi'],0,40,'...')) ?></span><?php endif; ?>
            <?php if ($keg['kuota']): ?><span><i class="fas fa-users"></i> Kuota: <?= (int)$keg['kuota'] ?></span><?php endif; ?>
          </div>
          <?php endif; ?>
          <div class="d-flex gap-2 mt-auto">
            <a href="?detail=<?= $keg['id'] ?>" class="btn-action btn-info-action" title="Detail"><i class="fas fa-eye"></i></a>
            <button class="btn-action btn-edit-action" title="Edit"
                    data-keg='<?= htmlspecialchars(json_encode($keg), ENT_QUOTES, "UTF-8") ?>'
                    onclick="editKeg(JSON.parse(this.dataset.keg))">
              <i class="fas fa-edit"></i>
            </button>
            <form method="POST" class="d-inline" onsubmit="return confirm('Hapus kegiatan ini?')">
              <input type="hidden" name="action" value="hapus">
              <input type="hidden" name="id" value="<?= $keg['id'] ?>">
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
          <h5>Detail Kegiatan</h5>
          <a href="kegiatan.php" class="btn-close-custom"><i class="fas fa-times"></i></a>
        </div>
        <div class="modal-body p-4">
          <div class="row g-4">
            <?php if ($detail['poster'] && file_exists('../../uploads/kegiatan/'.$detail['poster'])): ?>
            <div class="col-md-4"><img src="/ormawa_center/uploads/kegiatan/<?= htmlspecialchars($detail['poster']) ?>" class="img-fluid rounded-3"></div>
            <div class="col-md-8">
            <?php else: ?>
            <div class="col-12">
            <?php endif; ?>
              <h4><?= htmlspecialchars($detail['judul']) ?></h4>
              <div class="row g-2 mb-3 mt-2">
                <div class="col-auto"><span class="info-chip"><i class="fas fa-calendar me-1"></i><?= formatTanggal($detail['tanggal']) ?></span></div>
                <?php if ($detail['waktu_mulai']): ?><div class="col-auto"><span class="info-chip"><i class="fas fa-clock me-1"></i><?= substr($detail['waktu_mulai'],0,5) ?><?= $detail['waktu_selesai'] ? ' - '.substr($detail['waktu_selesai'],0,5) : '' ?></span></div><?php endif; ?>
                <?php if ($detail['lokasi']): ?><div class="col-auto"><span class="info-chip"><i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($detail['lokasi']) ?></span></div><?php endif; ?>
                <?php if ($detail['kuota']): ?><div class="col-auto"><span class="info-chip"><i class="fas fa-users me-1"></i>Kuota: <?= (int)$detail['kuota'] ?></span></div><?php endif; ?>
              </div>
              <?= badgeStatusKegiatan($detail['status']) ?>
              <?php if ($detail['deskripsi']): ?>
              <p class="mt-3"><?= nl2br(htmlspecialchars($detail['deskripsi'])) ?></p>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="modal-footer-custom"><a href="kegiatan.php" class="btn-outline-custom">Tutup</a></div>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div></div></div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom"><h5>Tambah Kegiatan</h5><button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button></div>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12"><label class="form-label-custom">Judul Kegiatan <span class="text-danger">*</span></label>
              <input type="text" name="judul" class="form-control form-control-custom" required placeholder="Judul kegiatan..."></div>
            <div class="col-md-4"><label class="form-label-custom">Tanggal <span class="text-danger">*</span></label>
              <input type="date" name="tanggal" class="form-control form-control-custom" required></div>
            <div class="col-md-4"><label class="form-label-custom">Waktu Mulai</label>
              <input type="time" name="waktu_mulai" class="form-control form-control-custom"></div>
            <div class="col-md-4"><label class="form-label-custom">Waktu Selesai</label>
              <input type="time" name="waktu_selesai" class="form-control form-control-custom"></div>
            <div class="col-md-8"><label class="form-label-custom">Lokasi</label>
              <input type="text" name="lokasi" class="form-control form-control-custom" placeholder="Nama lokasi / venue"></div>
            <div class="col-md-4"><label class="form-label-custom">Kuota</label>
              <input type="number" name="kuota" class="form-control form-control-custom" placeholder="kosong = tidak terbatas" min="0"></div>
            <div class="col-md-4"><label class="form-label-custom">Status</label>
              <select name="status" class="form-select form-select-custom">
                <option value="upcoming">Akan Datang</option><option value="ongoing">Berlangsung</option>
                <option value="selesai">Selesai</option><option value="dibatalkan">Dibatalkan</option>
              </select></div>
            <div class="col-md-8"><label class="form-label-custom">Poster</label>
              <input type="file" name="poster" class="form-control form-control-custom" accept="image/*">
              <small class="text-muted">JPG, PNG, WEBP — maks 3MB</small></div>
            <div class="col-12"><label class="form-label-custom">Deskripsi</label>
              <textarea name="deskripsi" class="form-control form-control-custom" rows="3"></textarea></div>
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
      <div class="modal-header-custom"><h5>Edit Kegiatan</h5><button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button></div>
      <form method="POST" enctype="multipart/form-data" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <input type="hidden" name="poster_lama" id="edit_poster_lama">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-12"><label class="form-label-custom">Judul Kegiatan <span class="text-danger">*</span></label>
              <input type="text" name="judul" class="form-control form-control-custom" required></div>
            <div class="col-md-4"><label class="form-label-custom">Tanggal <span class="text-danger">*</span></label>
              <input type="date" name="tanggal" class="form-control form-control-custom" required></div>
            <div class="col-md-4"><label class="form-label-custom">Waktu Mulai</label>
              <input type="time" name="waktu_mulai" class="form-control form-control-custom"></div>
            <div class="col-md-4"><label class="form-label-custom">Waktu Selesai</label>
              <input type="time" name="waktu_selesai" class="form-control form-control-custom"></div>
            <div class="col-md-8"><label class="form-label-custom">Lokasi</label>
              <input type="text" name="lokasi" class="form-control form-control-custom"></div>
            <div class="col-md-4"><label class="form-label-custom">Kuota</label>
              <input type="number" name="kuota" class="form-control form-control-custom" min="0"></div>
            <div class="col-md-4"><label class="form-label-custom">Status</label>
              <select name="status" class="form-select form-select-custom">
                <option value="upcoming">Akan Datang</option><option value="ongoing">Berlangsung</option>
                <option value="selesai">Selesai</option><option value="dibatalkan">Dibatalkan</option>
              </select></div>
            <div class="col-md-8"><label class="form-label-custom">Ganti Poster</label>
              <input type="file" name="poster" class="form-control form-control-custom" accept="image/*">
              <small class="text-muted">Kosongkan jika tidak diganti. JPG, PNG, WEBP — maks 3MB</small></div>
            <div class="col-12"><label class="form-label-custom">Deskripsi</label>
              <textarea name="deskripsi" class="form-control form-control-custom" rows="3"></textarea></div>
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
function editKeg(data) {
  document.getElementById('edit_id').value          = data.id;
  document.getElementById('edit_poster_lama').value = data.poster || '';
  const f = document.getElementById('formEdit');
  ['judul','tanggal','waktu_mulai','waktu_selesai','lokasi','deskripsi','kuota','status'].forEach(k => {
    const el = f.querySelector(`[name="${k}"]`);
    if (!el) return;
    let v = data[k] || '';
    if ((k === 'waktu_mulai' || k === 'waktu_selesai') && v) v = v.substring(0,5);
    el.value = v;
  });
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

