<?php
// pages/anggota/prestasi.php
require_once '../../koneksi/koneksi.php';
requireRole('anggota');
$pageTitle = 'Prestasi';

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

// Filter
$filter_org    = (int)($_GET['org'] ?? 0);
$filter_tingkat = $_GET['tingkat'] ?? '';

// Get member's orgs
$my_orgs = $conn->query("
    SELECT o.id, o.nama, o.singkatan
    FROM organisasi o
    JOIN anggota_organisasi ao ON ao.organisasi_id = o.id
    WHERE ao.mahasiswa_id = $mhs_id
    ORDER BY o.nama ASC
");
$org_list = [];
while ($r = $my_orgs->fetch_assoc()) $org_list[] = $r;

// Build query - show all org prestasi (not limited to joined orgs per requirement "Display organization achievements")
$where = "WHERE 1=1";
if ($filter_org) {
    $where .= " AND p.organisasi_id = $filter_org";
} else if (!empty($org_list)) {
    // Default: show only orgs the member belongs to
    $org_ids = implode(',', array_column($org_list, 'id'));
    $where .= " AND p.organisasi_id IN ($org_ids)";
}
$tingkat_valid = ['Kampus','Kota','Provinsi','Nasional','Internasional'];
if (in_array($filter_tingkat, $tingkat_valid)) {
    $ft = $conn->real_escape_string($filter_tingkat);
    $where .= " AND p.tingkat='$ft'";
}

$result = $conn->query("
    SELECT p.*, o.nama AS org_nama, o.singkatan, o.logo
    FROM prestasi p
    JOIN organisasi o ON o.id = p.organisasi_id
    $where
    ORDER BY p.tahun DESC, p.tingkat DESC
");

// Tingkat badge color map
$tingkat_color = [
    'Kampus'         => 'secondary',
    'Kota'           => 'info',
    'Provinsi'       => 'primary',
    'Nasional'       => 'warning',
    'Internasional'  => 'danger',
];
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_anggota.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <div class="card-custom">
    <div class="card-header-custom">
      <h6 class="fw-700 mb-0">Prestasi Organisasi</h6>
    </div>

    <!-- Filter -->
    <div class="p-3 border-bottom">
      <form method="GET" class="row g-2 align-items-center">
        <?php if (!empty($org_list)): ?>
        <div class="col-auto">
          <select name="org" class="form-select form-select-sm">
            <option value="">Semua Organisasi</option>
            <?php foreach ($org_list as $o): ?>
            <option value="<?= $o['id'] ?>" <?= $filter_org==$o['id']?'selected':'' ?>>
              <?= htmlspecialchars($o['singkatan'] ?: $o['nama']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div class="col-auto">
          <select name="tingkat" class="form-select form-select-sm">
            <option value="">Semua Tingkat</option>
            <?php foreach ($tingkat_valid as $t): ?>
            <option value="<?= $t ?>" <?= $filter_tingkat===$t?'selected':'' ?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-primary btn-sm">Filter</button>
          <?php if ($filter_org || $filter_tingkat): ?>
          <a href="prestasi.php" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <?php if ($result->num_rows === 0): ?>
    <div class="p-5 text-center text-muted">
      <i class="fas fa-trophy mb-2 d-block" style="font-size:3rem;opacity:.2"></i>
      <h6>Belum ada prestasi tercatat.</h6>
    </div>
    <?php else: ?>
    <div class="row g-3 p-3">
      <?php while ($pres = $result->fetch_assoc()): ?>
      <div class="col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius:12px">
          <div class="card-body p-3">
            <div class="d-flex align-items-start gap-3 mb-2">
              <div style="width:44px;height:44px;background:linear-gradient(135deg,#F59E0B,#EF4444);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i class="fas fa-trophy text-white" style="font-size:18px"></i>
              </div>
              <div class="flex-grow-1">
                <div class="fw-700" style="font-size:14px;line-height:1.3"><?= htmlspecialchars($pres['judul']) ?></div>
                <div class="text-muted mt-1" style="font-size:12px"><?= htmlspecialchars($pres['singkatan'] ?: $pres['org_nama']) ?></div>
              </div>
            </div>
            <div class="d-flex align-items-center gap-2 mt-2">
              <?php $tc = $tingkat_color[$pres['tingkat']] ?? 'secondary'; ?>
              <span class="badge bg-<?= $tc ?>"><?= htmlspecialchars($pres['tingkat']) ?></span>
              <span class="text-muted" style="font-size:12px"><i class="fas fa-calendar me-1"></i><?= $pres['tahun'] ?></span>
            </div>
            <?php if ($pres['keterangan']): ?>
            <p class="mb-0 mt-2 text-muted" style="font-size:12px;line-height:1.5"><?= htmlspecialchars(mb_strimwidth($pres['keterangan'],0,100,'...')) ?></p>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
    <?php endif; ?>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
