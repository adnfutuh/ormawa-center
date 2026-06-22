<?php
// pages/anggota/pengumuman.php
require_once '../../koneksi/koneksi.php';
requireRole('anggota');
$pageTitle = 'Pengumuman';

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

// Filter by org
$filter_org = (int)($_GET['org'] ?? 0);

// Get orgs this member belongs to for filter dropdown
$my_orgs = $conn->query("
    SELECT o.id, o.nama, o.singkatan
    FROM organisasi o
    JOIN anggota_organisasi ao ON ao.organisasi_id = o.id
    WHERE ao.mahasiswa_id = $mhs_id
    ORDER BY o.nama ASC
");
$org_list = [];
while ($r = $my_orgs->fetch_assoc()) $org_list[] = $r;

$where = "WHERE ao.mahasiswa_id = $mhs_id";
if ($filter_org) {
    $where .= " AND p.organisasi_id = $filter_org";
}

$result = $conn->query("
    SELECT p.*, o.nama AS org_nama, o.singkatan
    FROM pengumuman p
    JOIN organisasi o ON o.id = p.organisasi_id
    JOIN anggota_organisasi ao ON ao.organisasi_id = p.organisasi_id
    $where
    GROUP BY p.id
    ORDER BY p.is_pinned DESC, p.created_at DESC
");
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_anggota.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <div class="card-custom">
    <div class="card-header-custom">
      <h6 class="fw-700 mb-0">Pengumuman Organisasi</h6>
    </div>

    <!-- Filter -->
    <?php if (!empty($org_list)): ?>
    <div class="p-3 border-bottom">
      <div class="d-flex gap-2 flex-wrap">
        <a href="pengumuman.php" class="btn btn-sm <?= !$filter_org ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua</a>
        <?php foreach ($org_list as $o): ?>
        <a href="?org=<?= $o['id'] ?>" class="btn btn-sm <?= $filter_org == $o['id'] ? 'btn-primary' : 'btn-outline-secondary' ?>">
          <?= htmlspecialchars($o['singkatan'] ?: $o['nama']) ?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($result->num_rows === 0): ?>
    <div class="p-5 text-center text-muted">
      <i class="fas fa-bullhorn mb-2 d-block" style="font-size:3rem;opacity:.2"></i>
      <h6>Belum ada pengumuman.</h6>
    </div>
    <?php else: ?>
    <div class="p-3">
      <?php while ($peng = $result->fetch_assoc()): ?>
      <div class="card border-0 shadow-sm mb-3" style="border-radius:12px;<?= $peng['is_pinned'] ? 'border-left:4px solid #F59E0B!important' : '' ?>">
        <div class="card-body p-4">
          <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
            <div>
              <h6 class="fw-700 mb-1">
                <?php if ($peng['is_pinned']): ?>
                <i class="fas fa-thumbtack text-warning me-2" style="font-size:12px" title="Disematkan"></i>
                <?php endif; ?>
                <?= htmlspecialchars($peng['judul']) ?>
              </h6>
              <div class="text-muted" style="font-size:12px">
                <span class="badge bg-light text-dark border me-2"><?= htmlspecialchars($peng['singkatan'] ?: $peng['org_nama']) ?></span>
                <i class="fas fa-clock me-1"></i><?= date('d M Y, H:i', strtotime($peng['created_at'])) ?>
              </div>
            </div>
            <?php if ($peng['is_pinned']): ?>
            <span class="badge bg-warning text-dark flex-shrink-0" style="font-size:11px">Disematkan</span>
            <?php endif; ?>
          </div>
          <p class="mb-0" style="font-size:14px;line-height:1.7;color:#374151"><?= nl2br(htmlspecialchars($peng['konten'])) ?></p>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
    <?php endif; ?>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
