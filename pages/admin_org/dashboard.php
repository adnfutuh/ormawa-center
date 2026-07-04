<?php
// pages/admin_org/dashboard.php
require_once '../../koneksi/koneksi.php';
requireRole('admin');
$pageTitle = 'Dashboard';

// Get this admin's organisasi
$uid  = (int)$_SESSION['user_id'];
$ao   = $conn->query("SELECT ao.*, o.nama AS org_nama, o.singkatan, o.logo, o.kategori
                       FROM admin_organisasi ao
                       LEFT JOIN organisasi o ON o.id=ao.organisasi_id
                       WHERE ao.user_id=$uid LIMIT 1")->fetch_assoc();

if (!$ao) {
    echo '<div class="p-5 text-center"><h4>Anda belum di-assign ke organisasi manapun.</h4></div>';
    exit;
}
$org_id = (int)$ao['organisasi_id'];

$s_angg  = $conn->query("SELECT COUNT(*) AS c FROM anggota_organisasi WHERE organisasi_id=$org_id AND status='aktif'")->fetch_assoc()['c'];
$s_keg   = $conn->query("SELECT COUNT(*) AS c FROM kegiatan WHERE organisasi_id=$org_id")->fetch_assoc()['c'];
$s_peng  = $conn->query("SELECT COUNT(*) AS c FROM pengumuman WHERE organisasi_id=$org_id")->fetch_assoc()['c'];
$s_gal   = $conn->query("SELECT COUNT(*) AS c FROM galeri WHERE organisasi_id=$org_id")->fetch_assoc()['c'];
$s_pres  = $conn->query("SELECT COUNT(*) AS c FROM prestasi WHERE organisasi_id=$org_id")->fetch_assoc()['c'];

// Chart: kegiatan per bulan
$chartMonthData = array_fill(0, 12, 0);
$res = $conn->query("SELECT MONTH(tanggal) AS m, COUNT(*) AS c FROM kegiatan WHERE organisasi_id=$org_id AND YEAR(tanggal)=YEAR(CURDATE()) GROUP BY m");
while ($r = $res->fetch_assoc()) $chartMonthData[(int)$r['m']-1] = (int)$r['c'];

// Chart: anggota per status
$statusData = $conn->query("SELECT status, COUNT(*) AS c FROM anggota_organisasi WHERE organisasi_id=$org_id GROUP BY status");
$statusLabels=[]; $statusValues=[];
while ($r = $statusData->fetch_assoc()) { $statusLabels[]=$r['status']; $statusValues[]=(int)$r['c']; }

// Kegiatan upcoming
$keg_upcoming = $conn->query("SELECT * FROM kegiatan WHERE organisasi_id=$org_id AND status='upcoming' ORDER BY tanggal ASC LIMIT 5");

// Pengumuman terbaru
$peng_terbaru = $conn->query("SELECT * FROM pengumuman WHERE organisasi_id=$org_id ORDER BY created_at DESC LIMIT 5");

// Aktivitas log
$aktivitas = $conn->query("
    SELECT al.*, u.nama FROM aktivitas_log al
    LEFT JOIN users u ON u.id=al.user_id
    ORDER BY al.created_at DESC LIMIT 6
");
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_admin_org.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <!-- Org Banner -->
  <div class="org-banner mb-4">
    <div class="org-banner-content">
      <div style="display:inline-block; float:left; margin-right:15px"class="org-banner-logo">
        <?php if ($ao['logo'] && file_exists('../../uploads/logo/'.$ao['logo'])): ?>
        <img src="/ormawa_center/uploads/logo/<?= $ao['logo'] ?>" alt="Logo">
        <?php else: ?>
        <div class="org-logo-placeholder"><i class="fas fa-building"></i></div>
        <?php endif; ?>
      </div>
      <div>
        <h3 class="text-black mb-1"><?= htmlspecialchars($ao['org_nama']) ?></h3>
        <p class="text-black-50 mb-0"><?= htmlspecialchars($ao['jabatan']) ?> · <?= $ao['kategori'] ?></p>
      </div>
    </div>
  </div>

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <?php $stats = [
      ['Anggota Aktif',   $s_angg,  'users',        'icon-green'],
      ['Total Kegiatan',  $s_keg,   'calendar-alt', 'icon-orange'],
      ['Pengumuman',      $s_peng,  'bullhorn',      'icon-blue'],
      ['Galeri',          $s_gal,   'images',        'icon-pink'],
      ['Prestasi',        $s_pres,  'trophy',        'icon-cyan'],
    ];
    foreach ($stats as $s): ?>
    <div class="col-6 col-xl-2 col-md-4 d-flex align-items-stretch">
      <div class="stat-card w-100 h-100">
        <div class="stat-icon <?= $s[3] ?>"><i class="fas fa-<?= $s[1] ?>"></i></div>
        <div class="stat-value"><?= $s[1] ?></div>
        <div class="stat-label"><?= $s[0] ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Charts -->
  <div class="row g-3 mb-4">
    <div class="col-md-7">
      <div class="card-custom">
        <div class="card-header-custom"><h6 class="fw-700 mb-0">Kegiatan Per Bulan (<?= date('Y') ?>)</h6></div>
        <div class="p-3"><canvas id="chartBulan" height="100"></canvas></div>
      </div>
    </div>
    <div class="col-md-5">
      <div class="card-custom">
        <div class="card-header-custom"><h6 class="fw-700 mb-0">Distribusi Status Anggota</h6></div>
        <div class="p-3 d-flex justify-content-center"><canvas id="chartStatus" style="max-height:200px"></canvas></div>
      </div>
    </div>
  </div>

  <!-- Kegiatan & Pengumuman -->
  <div class="row g-3">
    <div class="col-md-6">
      <div class="card-custom">
        <div class="card-header-custom d-flex justify-content-between align-items-center">
          <h6 class="fw-700 mb-0">Kegiatan Mendatang</h6>
          <a href="kegiatan.php" class="btn-sm-link">Lihat Semua</a>
        </div>
        <?php if ($keg_upcoming->num_rows === 0): ?>
        <div class="p-4 text-center text-muted"><i class="fas fa-calendar-check mb-2 d-block" style="font-size:2rem;opacity:.3"></i>Tidak ada kegiatan mendatang</div>
        <?php endif; ?>
        <?php while ($keg = $keg_upcoming->fetch_assoc()): ?>
        <div class="activity-item" style="margin-top:20px">
          <div class="activity-icon icon-orange"><i class="fas fa-calendar-alt"></i></div>
          <div class="activity-body" style="margin-top:10px">
            <div class="fw-600"><?= htmlspecialchars($keg['judul']) ?></div>
            <div class="text-muted" style="font-size:12px"><i class="fas fa-calendar me-1"></i><?= formatTanggal($keg['tanggal']) ?><?php if ($keg['lokasi']): ?> · <?= htmlspecialchars(mb_strimwidth($keg['lokasi'],0,25,'...')) ?><?php endif; ?></div>
          </div>
          <?= badgeStatusKegiatan($keg['status']) ?>
        </div>
        <?php endwhile; ?>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card-custom">
        <div class="card-header-custom d-flex justify-content-between align-items-center">
          <h6 class="fw-700 mb-0">Pengumuman Terbaru</h6>
          <a href="pengumuman.php" class="btn-sm-link">Lihat Semua</a>
        </div>
        <?php if ($peng_terbaru->num_rows === 0): ?>
        <div class="p-4 text-center text-muted"><i class="fas fa-bullhorn mb-2 d-block" style="font-size:2rem;opacity:.3"></i>Belum ada pengumuman</div>
        <?php endif; ?>
        <?php while ($peng = $peng_terbaru->fetch_assoc()): ?>
        <div class="activity-item" style="margin-top:20px">
          <div class="activity-icon icon-blue"><i class="fas fa-bullhorn"></i></div>
          <div class="activity-body" style="margin-top:10px">
            <div class="fw-600"><?= htmlspecialchars($peng['judul']) ?><?php if ($peng['is_pinned']): ?> <i class="fas fa-thumbtack text-warning ms-1" style="font-size:11px"></i><?php endif; ?></div>
            <div class="text-muted" style="font-size:12px"><?= date('d M Y', strtotime($peng['created_at'])) ?></div>
          </div>
        </div>
        <?php endwhile; ?>
      </div>
    </div>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
<script>
const monthLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
const monthData   = <?= json_encode(array_values($chartMonthData)) ?>;
const statusLabels= <?= json_encode($statusLabels) ?>;
const statusValues= <?= json_encode($statusValues) ?>;

new Chart(document.getElementById('chartBulan'), {
  type:'bar',
  data:{ labels:monthLabels, datasets:[{ label:'Kegiatan', data:monthData,
    backgroundColor:'rgba(37,99,235,.75)', borderRadius:6 }]},
  options:{ plugins:{legend:{display:false}}, scales:{ y:{ beginAtZero:true, ticks:{stepSize:1}}}}
});

new Chart(document.getElementById('chartStatus'), {
  type:'doughnut',
  data:{ labels:statusLabels, datasets:[{ data:statusValues,
    backgroundColor:['#10B981','#64748B','#F59E0B'], borderWidth:0 }]},
  options:{ plugins:{ legend:{ position:'bottom' }}, cutout:'65%' }
});
</script>
