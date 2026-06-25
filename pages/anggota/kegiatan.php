<?php
// pages/anggota/kegiatan.php
require_once '../../koneksi/koneksi.php';
requireRole('anggota');
$pageTitle = 'Kegiatan';

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id FROM mahasiswa WHERE user_id = ? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$mhs = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$mhs) {
    echo '<div class="p-5 text-center"><h4 class="text-muted">Data mahasiswa tidak ditemukan.</h4></div>';
    exit;
}
$mhs_id = (int)$mhs['id'];

// Search & filter
$search  = trim($_GET['q'] ?? '');
$filter_status = $_GET['status'] ?? '';

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($search !== '') {
    $s = '%' . $conn->real_escape_string($search) . '%';
    $where .= " AND (k.judul LIKE '$s' OR k.lokasi LIKE '$s' OR o.nama LIKE '$s')";
}
if (in_array($filter_status, ['upcoming','ongoing','selesai','dibatalkan'])) {
    $st = $conn->real_escape_string($filter_status);
    $where .= " AND k.status='$st'";
}

$result = $conn->query("
    SELECT k.*, o.nama AS org_nama, o.singkatan,
           (SELECT COUNT(*) FROM pendaftaran_kegiatan pk WHERE pk.kegiatan_id=k.id AND pk.mahasiswa_id=$mhs_id) AS sudah_daftar,
           (SELECT COUNT(*) FROM pendaftaran_kegiatan pk WHERE pk.kegiatan_id=k.id) AS total_daftar
    FROM kegiatan k
    JOIN organisasi o ON o.id = k.organisasi_id
    $where
    ORDER BY k.tanggal ASC, k.created_at DESC
");
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_anggota.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

<?php if (isset($_SESSION['flash'])): ?>
<div class="alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show mb-3" role="alert">
  <?= htmlspecialchars($_SESSION['flash']['msg']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['flash']); endif; ?>

  <div class="card-custom">
    <div class="card-header-custom">
      <h6 class="fw-700 mb-0">Semua Kegiatan</h6>
    </div>
    <!-- Search & Filter -->
    <div class="p-3 border-bottom">
      <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-6">
          <label class="form-label visually-hidden" for="searchKegiatan">Cari kegiatan</label>
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
            <input id="searchKegiatan" type="text" name="q" class="form-control" placeholder="Cari kegiatan atau organisasi..." value="<?= htmlspecialchars($search) ?>">
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label visually-hidden" for="filterStatus">Status</label>
          <select id="filterStatus" name="status" class="form-select form-select-sm">
            <option value="">Semua Status</option>
            <?php foreach (['upcoming'=>'Akan Datang','ongoing'=>'Berlangsung','selesai'=>'Selesai','dibatalkan'=>'Dibatalkan'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= $filter_status===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-primary btn-sm">Filter</button>
          <?php if ($search || $filter_status): ?>
          <a href="kegiatan.php" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <?php if ($result->num_rows === 0): ?>
    <div class="p-5 text-center text-muted">
      <i class="fas fa-calendar-times mb-2 d-block" style="font-size:3rem;opacity:.2"></i>
      <h6>Tidak ada kegiatan ditemukan.</h6>
    </div>
    <?php else: ?>
    <div class="row g-3 p-3">
      <?php while ($keg = $result->fetch_assoc()): ?>
      <div class="col-md-6 col-xl-4">
        <article class="kegiatan-card">
          <div class="card-poster">
            <?php if ($keg['poster'] && file_exists('../../uploads/kegiatan/'.$keg['poster'])): ?>
            <img src="/ormawa_center/uploads/kegiatan/<?= htmlspecialchars($keg['poster']) ?>" alt="Poster kegiatan">
            <?php else: ?>
            <i class="fas fa-calendar-alt"></i>
            <?php endif; ?>
          </div>
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-3 gap-2">
              <div><?= badgeStatusKegiatan($keg['status']) ?></div>
              <?php if ($keg['sudah_daftar']): ?>
              <span class="badge bg-success-subtle text-success" style="font-size:11px"><i class="fas fa-check me-1"></i>Terdaftar</span>
              <?php endif; ?>
            </div>

            <h3 class="card-title"><?= htmlspecialchars($keg['judul']) ?></h3>
            <div class="card-meta mb-3"><i class="fas fa-building"></i> <?= htmlspecialchars($keg['singkatan'] ?: $keg['org_nama']) ?></div>

            <div class="card-meta mb-2"><i class="fas fa-calendar"></i> <?= formatTanggal($keg['tanggal']) ?></div>
            <?php if ($keg['waktu_mulai']): ?>
            <div class="card-meta mb-2"><i class="fas fa-clock"></i> <?= substr($keg['waktu_mulai'],0,5) ?><?= $keg['waktu_selesai'] ? ' – '.substr($keg['waktu_selesai'],0,5) : '' ?></div>
            <?php endif; ?>
            <?php if ($keg['lokasi']): ?>
            <div class="card-meta mb-2"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars(mb_strimwidth($keg['lokasi'],0,40,'...')) ?></div>
            <?php endif; ?>
            <?php if ($keg['kuota']): ?>
            <div class="card-meta mb-3"><i class="fas fa-users"></i> Kuota: <?= $keg['total_daftar'] ?>/<?= $keg['kuota'] ?></div>
            <?php endif; ?>

            <a href="detail_kegiatan.php?id=<?= $keg['id'] ?>" class="btn btn-primary btn-sm w-100 mt-auto">
              <i class="fas fa-info-circle me-1"></i>Lihat Detail
            </a>
          </div>
        </article>
      </div>
      <?php endwhile; ?>
    </div>
    <?php endif; ?>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
