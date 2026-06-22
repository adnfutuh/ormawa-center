<?php
// pages/super_admin/organisasi.php
require_once '../../koneksi/koneksi.php';
requireRole('super_admin');
$pageTitle = 'Organisasi';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah' || $action === 'edit') {
        $nama       = esc($conn, $_POST['nama'] ?? '');
        $singkatan  = esc($conn, $_POST['singkatan'] ?? '');
        $kategori   = esc($conn, $_POST['kategori'] ?? 'Lainnya');
        $deskripsi  = esc($conn, $_POST['deskripsi'] ?? '');
        $visi       = esc($conn, $_POST['visi'] ?? '');
        $misi       = esc($conn, $_POST['misi'] ?? '');
        $email      = esc($conn, $_POST['email'] ?? '');
        $instagram  = esc($conn, $_POST['instagram'] ?? '');
        $status     = esc($conn, $_POST['status'] ?? 'aktif');

        // Upload logo
        $logo = esc($conn, $_POST['logo_lama'] ?? '');
        if (!empty($_FILES['logo']['name'])) {
            $ext  = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];
            if (in_array($ext, $allowed)) {
                $newName = 'logo_' . time() . '_' . rand(100,999) . '.' . $ext;
                $dest    = '../../uploads/logo/' . $newName;
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $dest)) {
                    $logo = $newName;
                }
            }
        }

        if ($action === 'tambah') {
            $conn->query("INSERT INTO organisasi (nama,singkatan,kategori,deskripsi,visi,misi,email,instagram,logo,status)
                          VALUES ('$nama','$singkatan','$kategori','$deskripsi','$visi','$misi','$email','$instagram','$logo','$status')");
            logAktivitas($conn, 'Tambah Organisasi', "Organisasi: $nama");
        } else {
            $id = (int)$_POST['id'];
            $conn->query("UPDATE organisasi SET nama='$nama',singkatan='$singkatan',kategori='$kategori',
                          deskripsi='$deskripsi',visi='$visi',misi='$misi',email='$email',instagram='$instagram',
                          logo='$logo',status='$status' WHERE id=$id");
            logAktivitas($conn, 'Edit Organisasi', "ID: $id, Nama: $nama");
        }
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM organisasi WHERE id=$id");
        logAktivitas($conn, 'Hapus Organisasi', "ID: $id");
    }

    if ($action === 'toggle_status') {
        $id = (int)$_POST['id'];
        $conn->query("UPDATE organisasi SET status = IF(status='aktif','nonaktif','aktif') WHERE id=$id");
    }

    redirect('/ormawa_center/pages/super_admin/organisasi.php');
}

// Fetch data
$search   = esc($conn, $_GET['search'] ?? '');
$kategori_filter = esc($conn, $_GET['kategori'] ?? '');
$where    = "WHERE 1=1";
if ($search)           $where .= " AND (o.nama LIKE '%$search%' OR o.singkatan LIKE '%$search%')";
if ($kategori_filter)  $where .= " AND o.kategori='$kategori_filter'";

$orgs = $conn->query("
    SELECT o.*, COUNT(ao.mahasiswa_id) AS total_anggota,
           COUNT(DISTINCT k.id) AS total_kegiatan
    FROM organisasi o
    LEFT JOIN anggota_organisasi ao ON ao.organisasi_id = o.id AND ao.status='aktif'
    LEFT JOIN kegiatan k ON k.organisasi_id = o.id
    $where
    GROUP BY o.id ORDER BY o.created_at DESC
");

// Detail view
$detail = null;
if (isset($_GET['detail'])) {
    $did    = (int)$_GET['detail'];
    $detail = $conn->query("SELECT * FROM organisasi WHERE id=$did")->fetch_assoc();
}
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_super_admin.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div>
      <h2>Organisasi</h2>
      <p>Kelola seluruh organisasi mahasiswa yang terdaftar.</p>
    </div>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="fas fa-plus me-2"></i>Tambah Organisasi
    </button>
  </div>

  <!-- Filter Bar -->
  <div class="card-custom mb-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label-custom">Cari Organisasi</label>
        <div class="search-box">
          <i class="fas fa-search"></i>
          <input type="text" name="search" class="form-control" placeholder="Nama atau singkatan..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label-custom">Kategori</label>
        <select name="kategori" class="form-select form-select-custom">
          <option value="">Semua Kategori</option>
          <?php foreach(['HIMA','BEM','UKM','Lainnya'] as $k): ?>
          <option value="<?= $k ?>" <?= $kategori_filter===$k?'selected':'' ?>><?= $k ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn-primary-custom w-100"><i class="fas fa-filter me-1"></i>Filter</button>
      </div>
      <div class="col-md-2">
        <a href="organisasi.php" class="btn-outline-custom w-100"><i class="fas fa-times me-1"></i>Reset</a>
      </div>
    </form>
  </div>

  <!-- Org Cards -->
  <div class="row g-3">
    <?php if ($orgs->num_rows === 0): ?>
    <div class="col-12"><div class="empty-state"><i class="fas fa-building"></i><p>Belum ada organisasi terdaftar.</p></div></div>
    <?php endif; ?>
    <?php while ($org = $orgs->fetch_assoc()): ?>
    <div class="col-12 col-md-6 col-xl-4">
      <div class="org-card">
        <div class="org-card-header">
          <div class="org-logo">
            <?php if ($org['logo'] && file_exists('../../uploads/logo/'.$org['logo'])): ?>
            <img src="/ormawa_center/uploads/logo/<?= $org['logo'] ?>" alt="Logo">
            <?php else: ?>
            <div class="org-logo-placeholder"><i class="fas fa-building"></i></div>
            <?php endif; ?>
          </div>
          <div class="org-info">
            <h5><?= htmlspecialchars($org['nama']) ?></h5>
            <span class="badge-kategori badge-<?= strtolower($org['kategori']) ?>"><?= $org['kategori'] ?></span>
          </div>
          <span class="badge <?= $org['status']==='aktif'?'badge-aktif':'badge-nonaktif' ?>">
            <?= ucfirst($org['status']) ?>
          </span>
        </div>
        <p class="org-desc"><?= htmlspecialchars(mb_strimwidth($org['deskripsi']??'',0,100,'...')) ?></p>
        <div class="org-stats">
          <div class="org-stat"><i class="fas fa-users text-primary"></i><span><?= $org['total_anggota'] ?> Anggota</span></div>
          <div class="org-stat"><i class="fas fa-calendar text-success"></i><span><?= $org['total_kegiatan'] ?> Kegiatan</span></div>
        </div>
        <div class="org-actions">
          <a href="?detail=<?= $org['id'] ?>" class="btn-action btn-info-action"><i class="fas fa-eye"></i></a>
          <button class="btn-action btn-edit-action" onclick="editOrg(<?= htmlspecialchars(json_encode($org)) ?>)"><i class="fas fa-edit"></i></button>
          <form method="POST" class="d-inline" onsubmit="return confirm('Toggle status organisasi?')">
            <input type="hidden" name="action" value="toggle_status">
            <input type="hidden" name="id" value="<?= $org['id'] ?>">
            <button type="submit" class="btn-action btn-warning-action"><i class="fas fa-power-off"></i></button>
          </form>
          <form method="POST" class="d-inline" onsubmit="return confirm('Hapus organisasi ini? Semua data terkait akan terhapus!')">
            <input type="hidden" name="action" value="hapus">
            <input type="hidden" name="id" value="<?= $org['id'] ?>">
            <button type="submit" class="btn-action btn-danger-action"><i class="fas fa-trash"></i></button>
          </form>
        </div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>

  <!-- DETAIL MODAL (via query string) -->
  <?php if ($detail): ?>
  <div class="modal fade show d-block" style="background:rgba(0,0,0,.5)" id="modalDetail" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content modal-custom">
        <div class="modal-header-custom">
          <h5 class="modal-title">Detail Organisasi</h5>
          <a href="organisasi.php" class="btn-close-custom"><i class="fas fa-times"></i></a>
        </div>
        <div class="modal-body p-4">
          <div class="row g-4">
            <div class="col-md-3 text-center">
              <?php if ($detail['logo'] && file_exists('../../uploads/logo/'.$detail['logo'])): ?>
              <img src="/ormawa_center/uploads/logo/<?= $detail['logo'] ?>" class="img-fluid rounded-3" style="max-height:120px">
              <?php else: ?>
              <div class="org-logo-placeholder lg"><i class="fas fa-building"></i></div>
              <?php endif; ?>
              <div class="mt-3">
                <span class="badge-kategori badge-<?= strtolower($detail['kategori']) ?>"><?= $detail['kategori'] ?></span>
              </div>
            </div>
            <div class="col-md-9">
              <h4><?= htmlspecialchars($detail['nama']) ?></h4>
              <p class="text-muted mb-3"><?= htmlspecialchars($detail['singkatan']??'') ?></p>
              <p><?= nl2br(htmlspecialchars($detail['deskripsi']??'')) ?></p>
              <?php if ($detail['visi']): ?>
              <div class="detail-block mt-3"><strong>Visi</strong><p><?= nl2br(htmlspecialchars($detail['visi'])) ?></p></div>
              <?php endif; ?>
              <?php if ($detail['misi']): ?>
              <div class="detail-block mt-2"><strong>Misi</strong><p><?= nl2br(htmlspecialchars($detail['misi'])) ?></p></div>
              <?php endif; ?>
              <div class="row mt-3 g-2">
                <?php if ($detail['email']): ?><div class="col-auto"><span class="info-chip"><i class="fas fa-envelope me-1"></i><?= htmlspecialchars($detail['email']) ?></span></div><?php endif; ?>
                <?php if ($detail['instagram']): ?><div class="col-auto"><span class="info-chip"><i class="fab fa-instagram me-1"></i><?= htmlspecialchars($detail['instagram']) ?></span></div><?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer-custom">
          <a href="organisasi.php" class="btn-outline-custom">Tutup</a>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div><!-- page-content -->
</div><!-- main-wrapper -->
</div><!-- layout-wrapper -->

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content modal-custom">
      <div class="modal-header-custom">
        <h5 class="modal-title">Tambah Organisasi</h5>
        <button type="button" class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah">
        <div class="modal-body p-4">
          <?php include '../../includes/form_organisasi.php'; ?>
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
        <h5 class="modal-title">Edit Organisasi</h5>
        <button type="button" class="btn-close-custom" data-bs-dismiss="modal"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" enctype="multipart/form-data" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <input type="hidden" name="logo_lama" id="edit_logo_lama">
        <div class="modal-body p-4">
          <?php include '../../includes/form_organisasi.php'; ?>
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
function editOrg(data) {
  document.getElementById('edit_id').value         = data.id;
  document.getElementById('edit_logo_lama').value  = data.logo || '';
  // Fill form fields in #modalEdit
  const f = document.getElementById('formEdit');
  ['nama','singkatan','kategori','deskripsi','visi','misi','email','instagram','status'].forEach(k => {
    const el = f.querySelector(`[name="${k}"]`);
    if (el) el.value = data[k] || '';
  });
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>
