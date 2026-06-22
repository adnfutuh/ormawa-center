<?php
// pages/admin_org/laporan.php
require_once '../../koneksi/koneksi.php';
requireRole('admin');
$pageTitle = 'Laporan & Statistik';

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT ao.*, o.nama AS org_nama, o.singkatan, o.kategori, o.logo
                        FROM admin_organisasi ao LEFT JOIN organisasi o ON o.id=ao.organisasi_id
                        WHERE ao.user_id=? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$ao = $stmt->get_result()->fetch_assoc();
$stmt->close();
$org_id = (int)($ao['organisasi_id'] ?? 0);
if (!$org_id) { redirect('/ormawa_center/pages/admin_org/dashboard.php'); }

// ── Statistik
function getCount($conn, $sql, $org_id) {
    $st = $conn->prepare($sql);
    $st->bind_param('i', $org_id);
    $st->execute();
    $c = (int)($st->get_result()->fetch_assoc()['c'] ?? 0);
    $st->close();
    return $c;
}
$total_anggota    = getCount($conn, "SELECT COUNT(*) c FROM anggota_organisasi WHERE organisasi_id=?", $org_id);
$anggota_aktif    = getCount($conn, "SELECT COUNT(*) c FROM anggota_organisasi WHERE organisasi_id=? AND status='aktif'", $org_id);
$total_kegiatan   = getCount($conn, "SELECT COUNT(*) c FROM kegiatan WHERE organisasi_id=?", $org_id);
$keg_upcoming     = getCount($conn, "SELECT COUNT(*) c FROM kegiatan WHERE organisasi_id=? AND status='upcoming'", $org_id);
$keg_selesai      = getCount($conn, "SELECT COUNT(*) c FROM kegiatan WHERE organisasi_id=? AND status='selesai'", $org_id);
$total_pengumuman = getCount($conn, "SELECT COUNT(*) c FROM pengumuman WHERE organisasi_id=?", $org_id);
$total_prestasi   = getCount($conn, "SELECT COUNT(*) c FROM prestasi WHERE organisasi_id=?", $org_id);

// Chart: kegiatan per bulan (tahun ini)
$chartMonth = array_fill(0, 12, 0);
$st = $conn->prepare("SELECT MONTH(tanggal) m, COUNT(*) c FROM kegiatan WHERE organisasi_id=? AND YEAR(tanggal)=YEAR(CURDATE()) GROUP BY m");
$st->bind_param('i', $org_id);
$st->execute();
$res = $st->get_result();
while ($r = $res->fetch_assoc()) $chartMonth[(int)$r['m']-1] = (int)$r['c'];
$st->close();

// Chart: status kegiatan
$kegStatus = ['upcoming'=>0,'ongoing'=>0,'selesai'=>0,'dibatalkan'=>0];
$st = $conn->prepare("SELECT status, COUNT(*) c FROM kegiatan WHERE organisasi_id=? GROUP BY status");
$st->bind_param('i', $org_id);
$st->execute();
$res = $st->get_result();
while ($r = $res->fetch_assoc()) $kegStatus[$r['status']] = (int)$r['c'];
$st->close();

// Chart: anggota by jabatan (top 6)
$anggotaJab = [];
$st = $conn->prepare("SELECT jabatan, COUNT(*) c FROM anggota_organisasi WHERE organisasi_id=? GROUP BY jabatan ORDER BY c DESC LIMIT 6");
$st->bind_param('i', $org_id);
$st->execute();
$res = $st->get_result();
while ($r = $res->fetch_assoc()) $anggotaJab[$r['jabatan'] ?: 'Lainnya'] = (int)$r['c'];
$st->close();

// Chart: prestasi by tingkat
$presTingkat = ['Kampus'=>0,'Kota'=>0,'Provinsi'=>0,'Nasional'=>0,'Internasional'=>0];
$st = $conn->prepare("SELECT tingkat, COUNT(*) c FROM prestasi WHERE organisasi_id=? GROUP BY tingkat");
$st->bind_param('i', $org_id);
$st->execute();
$res = $st->get_result();
while ($r = $res->fetch_assoc()) $presTingkat[$r['tingkat']] = (int)$r['c'];
$st->close();

// Chart: prestasi per tahun (5 tahun terakhir)
$currentYear = (int)date('Y');
$presYears = [];
for ($i=4; $i>=0; $i--) $presYears[$currentYear - $i] = 0;
$st = $conn->prepare("SELECT tahun, COUNT(*) c FROM prestasi WHERE organisasi_id=? AND tahun >= ? GROUP BY tahun");
$yStart = $currentYear - 4;
$st->bind_param('ii', $org_id, $yStart);
$st->execute();
$res = $st->get_result();
while ($r = $res->fetch_assoc()) $presYears[(int)$r['tahun']] = (int)$r['c'];
$st->close();
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_admin_org.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div><h2>Laporan & Statistik</h2><p>Ringkasan data dan kinerja organisasi <strong><?= htmlspecialchars($ao['org_nama']) ?></strong>.</p></div>
    <a href="laporan_pdf.php" target="_blank" class="btn-primary-custom">
      <i class="fas fa-file-pdf me-2"></i>Export PDF
    </a>
  </div>

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <?php $stats = [
      ['Total Anggota',      $total_anggota,   'users',          'icon-blue'],
      ['Anggota Aktif',      $anggota_aktif,   'user-check',     'icon-green'],
      ['Total Kegiatan',     $total_kegiatan,  'calendar-alt',   'icon-orange'],
      ['Akan Datang',        $keg_upcoming,    'hourglass-half', 'icon-cyan'],
      ['Kegiatan Selesai',   $keg_selesai,     'check-circle',   'icon-pink'],
      ['Pengumuman',         $total_pengumuman,'bullhorn',       'icon-blue'],
      ['Prestasi',           $total_prestasi,  'trophy',         'icon-orange'],
    ];
    foreach ($stats as $s): ?>
    <div class="col-6 col-md-4 col-xl-3">
      <div class="stat-card">
        <div class="stat-icon <?= $s[3] ?>"><i class="fas fa-<?= $s[2] ?>"></i></div>
        <div class="stat-value"><?= $s[1] ?></div>
        <div class="stat-label"><?= $s[0] ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Charts row 1 -->
  <div class="row g-3 mb-4">
    <div class="col-md-7">
      <div class="card-custom">
        <div class="card-header-custom"><h6 class="fw-700 mb-0"><i class="fas fa-chart-bar me-2 text-primary"></i>Kegiatan per Bulan (<?= date('Y') ?>)</h6></div>
        <div class="p-3"><canvas id="chartKegBulan" height="110"></canvas></div>
      </div>
    </div>
    <div class="col-md-5">
      <div class="card-custom">
        <div class="card-header-custom"><h6 class="fw-700 mb-0"><i class="fas fa-chart-pie me-2 text-primary"></i>Status Kegiatan</h6></div>
        <div class="p-3 d-flex justify-content-center"><canvas id="chartKegStatus" style="max-height:240px"></canvas></div>
      </div>
    </div>
  </div>

  <!-- Charts row 2 -->
  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <div class="card-custom">
        <div class="card-header-custom"><h6 class="fw-700 mb-0"><i class="fas fa-users me-2 text-primary"></i>Anggota per Jabatan</h6></div>
        <div class="p-3"><canvas id="chartAnggota" height="180"></canvas></div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card-custom">
        <div class="card-header-custom"><h6 class="fw-700 mb-0"><i class="fas fa-trophy me-2 text-primary"></i>Prestasi per Tingkat</h6></div>
        <div class="p-3"><canvas id="chartPresTingkat" height="180"></canvas></div>
      </div>
    </div>
  </div>

  <!-- Chart row 3 -->
  <div class="row g-3 mb-4">
    <div class="col-12">
      <div class="card-custom">
        <div class="card-header-custom"><h6 class="fw-700 mb-0"><i class="fas fa-medal me-2 text-primary"></i>Prestasi 5 Tahun Terakhir</h6></div>
        <div class="p-3"><canvas id="chartPresYear" height="80"></canvas></div>
      </div>
    </div>
  </div>

</div></div></div>

<?php include '../../includes/scripts.php'; ?>
<script>
const monthLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

new Chart(document.getElementById('chartKegBulan'), {
  type:'bar',
  data:{ labels:monthLabels, datasets:[{ label:'Kegiatan', data:<?= json_encode(array_values($chartMonth)) ?>,
    backgroundColor:'rgba(37,99,235,.8)', borderRadius:6 }]},
  options:{ plugins:{legend:{display:false}}, scales:{ y:{ beginAtZero:true, ticks:{stepSize:1}}}}
});

new Chart(document.getElementById('chartKegStatus'), {
  type:'doughnut',
  data:{ labels:['Akan Datang','Berlangsung','Selesai','Dibatalkan'],
    datasets:[{ data:<?= json_encode(array_values($kegStatus)) ?>,
      backgroundColor:['#2563EB','#10B981','#64748B','#EF4444'], borderWidth:0 }]},
  options:{ plugins:{ legend:{ position:'bottom' }}, cutout:'60%' }
});

new Chart(document.getElementById('chartAnggota'), {
  type:'bar',
  data:{ labels:<?= json_encode(array_keys($anggotaJab)) ?>,
    datasets:[{ label:'Anggota', data:<?= json_encode(array_values($anggotaJab)) ?>,
      backgroundColor:'rgba(16,185,129,.8)', borderRadius:6 }]},
  options:{ indexAxis:'y', plugins:{legend:{display:false}}, scales:{ x:{ beginAtZero:true, ticks:{stepSize:1}}}}
});

new Chart(document.getElementById('chartPresTingkat'), {
  type:'polarArea',
  data:{ labels:<?= json_encode(array_keys($presTingkat)) ?>,
    datasets:[{ data:<?= json_encode(array_values($presTingkat)) ?>,
      backgroundColor:['#60A5FA','#34D399','#FBBF24','#F87171','#A78BFA'] }]},
  options:{ plugins:{ legend:{ position:'bottom' }}}
});

new Chart(document.getElementById('chartPresYear'), {
  type:'line',
  data:{ labels:<?= json_encode(array_keys($presYears)) ?>,
    datasets:[{ label:'Prestasi', data:<?= json_encode(array_values($presYears)) ?>,
      borderColor:'#F59E0B', backgroundColor:'rgba(245,158,11,.15)',
      fill:true, tension:.35, pointRadius:5 }]},
  options:{ plugins:{legend:{display:false}}, scales:{ y:{ beginAtZero:true, ticks:{stepSize:1}}}}
});
</script>
