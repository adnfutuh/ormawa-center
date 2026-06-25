<?php
// pages/super_admin/kegiatan.php
require_once '../../koneksi/koneksi.php';
requireRole('super_admin');
$pageTitle = 'Kegiatan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['tambah','edit'])) {
        $judul      = esc($conn, $_POST['judul'] ?? '');
        $org_id     = (int)($_POST['organisasi_id'] ?? 0);
        $tanggal    = esc($conn, $_POST['tanggal'] ?? '');
        $waktu_m    = esc($conn, $_POST['waktu_mulai'] ?? '');
        $waktu_s    = esc($conn, $_POST['waktu_selesai'] ?? '');
        $lokasi     = esc($conn, $_POST['lokasi'] ?? '');
        $deskripsi  = esc($conn, $_POST['deskripsi'] ?? '');
        $kuota      = $_POST['kuota'] ? (int)$_POST['kuota'] : 'NULL';
        $status     = esc($conn, $_POST['status'] ?? 'upcoming');
        $uid        = (int)($_SESSION['user_id'] ?? 0);

        // Upload poster
        $poster = esc($conn, $_POST['poster_lama'] ?? '');
        if (!empty($_FILES['poster']['name'])) {
            $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                $newName = 'poster_' . time() . '_' . rand(100,999) . '.' . $ext;
                if (move_uploaded_file($_FILES['poster']['tmp_name'], '../../uploads/poster/' . $newName)) {
                    $poster = $newName;
                }
            }
        }

        if ($action === 'tambah') {
            $conn->query("INSERT INTO kegiatan (organisasi_id,judul,deskripsi,tanggal,waktu_mulai,waktu_selesai,lokasi,poster,kuota,status,created_by)
                          VALUES ($org_id,'$judul','$deskripsi','$tanggal','$waktu_m','$waktu_s','$lokasi','$poster',$kuota,'$status',$uid)");
            logAktivitas($conn, 'Tambah Kegiatan', $judul);
        } else {
            $id = (int)$_POST['id'];
            $conn->query("UPDATE kegiatan SET organisasi_id=$org_id,judul='$judul',deskripsi='$deskripsi',
                          tanggal='$tanggal',waktu_mulai='$waktu_m',waktu_selesai='$waktu_s',lokasi='$lokasi',
                          poster='$poster',kuota=$kuota,status='$status' WHERE id=$id");
            logAktivitas($conn, 'Edit Kegiatan', "ID:$id, $judul");
        }
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM kegiatan WHERE id=$id");
        logAktivitas($conn, 'Hapus Kegiatan', "ID:$id");
    }

    redirect('/ormawa_center/pages/super_admin/kegiatan.php');
}

$search  = esc($conn, $_GET['search'] ?? '');
$org_f   = (int)($_GET['org'] ?? 0);
$stat_f  = esc($conn, $_GET['status'] ?? '');
$where   = "WHERE 1=1";
if ($search) $where .= " AND k.judul LIKE '%$search%'";
if ($org_f)  $where .= " AND k.organisasi_id=$org_f";
if ($stat_f) $where .= " AND k.status='$stat_f'";

$kegiatan  = $conn->query("
    SELECT k.*, o.nama AS org_nama, o.singkatan, u.nama AS creator
    FROM kegiatan k
    LEFT JOIN organisasi o ON o.id = k.organisasi_id
    LEFT JOIN users u ON u.id = k.created_by
    $where ORDER BY k.tanggal DESC
");

$orgs_list = $conn->query("SELECT id, nama, singkatan FROM organisasi WHERE status='aktif' ORDER BY nama");

// Detail
$detail = null;
if (isset($_GET['detail'])) {
    $did    = (int)$_GET['detail'];
    $detail = $conn->query("
        SELECT k.*, o.nama AS org_nama, o.singkatan
        FROM kegiatan k LEFT JOIN organisasi o ON o.id=k.organisasi_id
        WHERE k.id=$did
    ")->fetch_assoc();
}
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_super_admin.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div><h2>Kegiatan</h2><p>Kelola seluruh kegiatan organisasi mahasiswa.</p></div>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="fas fa-plus me-2"></i>Tambah Kegiatan
    </button>
  </div>

  <!-- Filter -->
  <div class="card-custom mb-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label-custom">Cari Kegiatan</label>
        <div class="search-box"><i class="fas fa-search"></i>
          <input type="text" name="search" class="form-control" placeholder="Judul kegiatan..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label-custom">Organisasi</label>
        <select name="org" class="form-select form-select-custom">
          <option value="">Semua</option>
          <?php $orgs_list->data_seek(0); while ($o = $orgs_list->fetch_assoc()): ?>
          <option value="<?= $o['id'] ?>" <?= $org_f==$o['id']?'selected':'' ?>><?= htmlspecialchars($o['singkatan']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label-custom">Status</label>
        <select name="status" class="form-select form-select-custom">
          <option value="">Semua</option>
          <?php foreach(['upcoming','ongoing','selesai','dibatalkan'] as $s): ?>
          <option value="<?= $s ?>" <?= $stat_f===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto"><button type="submit" class="btn-primary-custom"><i class="fas fa-filter me-1"></i>Filter</button></div>
      <div class="col-auto"><a href="kegiatan.php" class="btn-outline-custom"><i class="fas fa-times me-1"></i>Reset</a></div>
    </form>
  </div>

  <!-- Cards -->
  <div class="row g-4">
    <?php if ($kegiatan->num_rows === 0): ?>
    <div class="col-12"><div class="empty-state"><i class="fas fa-calendar-alt"></i><p>Belum ada kegiatan.</p></div></div>
    <?php endif; ?>
    <?php while ($keg = $kegiatan->fetch_assoc()): ?>
    <div class="col-12 col-md-6 col-xl-4">
      <div class="kegiatan-card">
        <?php if ($keg['poster'] && file_exists('../../uploads/poster/'.$keg['poster'])): ?>
        <div class="card-poster">
          <img src="/ormawa_center/uploads/poster/<?= htmlspecialchars($keg['poster']) ?>" alt="Poster kegiatan">
        </div>
        <?php else: ?>
        <div class="card-poster">
          <i class="fas fa-calendar-alt"></i>
        </div>
        <?php endif; ?>
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start mb-3 gap-2">
            <span class="badge bg-secondary-subtle text-secondary" style="font-size:.75rem;padding:.35rem .65rem;border-radius:999px;"><?= htmlspecialchars($keg['singkatan']??$keg['org_nama']) ?></span>
            <?= badgeStatusKegiatan($keg['status']) ?>
          </div>
          <div class="card-title"><?= htmlspecialchars($keg['judul']) ?></div>
          <div class="card-meta flex-column align-items-start gap-2">
            <span><i class="fas fa-calendar"></i> <?= formatTanggal($keg['tanggal']) ?></span>
            <?php if ($keg['lokasi']): ?><span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars(mb_strimwidth($keg['lokasi'],0,40,'...')) ?></span><?php endif; ?>
          </div>
          <div class="d-flex gap-2 mt-auto">
            <a href="?detail=<?= $keg['id'] ?>" class="btn-action btn-info-action" title="Detail"><i class="fas fa-eye"></i></a>
            <button class="btn-action btn-edit-action" type="button" onclick='editKeg(<?= json_encode($keg) ?>)' title="Edit"><i class="fas fa-edit"></i></button>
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

  <!-- Detail -->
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
            <?php if ($detail['poster'] && file_exists('../../uploads/poster/'.$detail['poster'])): ?>
            <div class="col-md-4">
              <img src="/ormawa_center/uploads/poster/<?= $detail['poster'] ?>" class="img-fluid rounded-3">
            </div>
            <div class="col-md-8">
            <?php else: ?>
            <div class="col-12">
            <?php endif; ?>
              <h4><?= htmlspecialchars($detail['judul']) ?></h4>
              <p class="text-muted mb-3"><?= htmlspecialchars($detail['org_nama']) ?></p>
              <div class="row g-2 mb-3">
                <div class="col-auto"><span class="info-chip"><i class="fas fa-calendar me-1"></i><?= formatTanggal($detail['tanggal']) ?></span></div>
                <?php if ($detail['waktu_mulai']): ?><div class="col-auto"><span class="info-chip"><i class="fas fa-clock me-1"></i><?= substr($detail['waktu_mulai'],0,5) ?><?= $detail['waktu_selesai'] ? ' - '.substr($detail['waktu_selesai'],0,5) : '' ?></span></div><?php endif; ?>
                <?php if ($detail['lokasi']): ?><div class="col-auto"><span class="info-chip"><i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($detail['lokasi']) ?></span></div><?php endif; ?>
                <?php if ($detail['kuota']): ?><div class="col-auto"><span class="info-chip"><i class="fas fa-users me-1"></i>Kuota: <?= $detail['kuota'] ?></span></div><?php endif; ?>
              </div>
              <?= badgeStatusKegiatan($detail['status']) ?>
              <?php if ($detail['deskripsi']): ?>
              <p class="mt-3"><?= nl2br(htmlspecialchars($detail['deskripsi'])) ?></p>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="modal-footer-custom">
          <a href="kegiatan.php" class="btn-outline-custom">Tutup</a>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div></div></div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom">
        <h5>Tambah Kegiatan</h5>
        <button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah">
        <div class="modal-body p-4">
          <?php $orgs_list->data_seek(0); include '../../includes/form_kegiatan.php'; ?>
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
        <h5>Edit Kegiatan</h5>
        <button class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" enctype="multipart/form-data" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <input type="hidden" name="poster_lama" id="edit_poster_lama">
        <div class="modal-body p-4">
          <?php $orgs_list->data_seek(0); include '../../includes/form_kegiatan.php'; ?>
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
  document.getElementById('edit_id').value           = data.id;
  document.getElementById('edit_poster_lama').value  = data.poster || '';
  const f = document.getElementById('formEdit');
  ['judul','tanggal','waktu_mulai','waktu_selesai','lokasi','deskripsi','kuota','status'].forEach(k => {
    const el = f.querySelector(`[name="${k}"]`);
    if (el) el.value = data[k] || '';
  });
  const orgSel = f.querySelector('[name="organisasi_id"]');
  if (orgSel) orgSel.value = data.organisasi_id || '';
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>
