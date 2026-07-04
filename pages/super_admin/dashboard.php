<?php
// pages/super_admin/dashboard.php
require_once '../../koneksi/koneksi.php';
requireRole('super_admin');

$pageTitle = 'Dashboard';

// Stats
$s_org   = $conn->query("SELECT COUNT(*) AS c FROM organisasi WHERE status='aktif'")->fetch_assoc()['c'];
$s_mhs   = $conn->query("SELECT COUNT(*) AS c FROM mahasiswa")->fetch_assoc()['c'];
$s_keg   = $conn->query("SELECT COUNT(*) AS c FROM kegiatan")->fetch_assoc()['c'];
$s_admin = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='admin' AND status='aktif'")->fetch_assoc()['c'];
$s_pres  = $conn->query("SELECT COUNT(*) AS c FROM prestasi")->fetch_assoc()['c'];
$s_peng  = $conn->query("SELECT COUNT(*) AS c FROM pengumuman")->fetch_assoc()['c'];

// Chart: anggota per organisasi
$chart_org = $conn->query("
  SELECT o.singkatan, COUNT(ao.mahasiswa_id) AS total
  FROM organisasi o
  LEFT JOIN anggota_organisasi ao ON ao.organisasi_id = o.id AND ao.status='aktif'
  WHERE o.status='aktif'
  GROUP BY o.id ORDER BY total DESC
");
$chartOrgLabels = []; $chartOrgData = [];
while ($r = $chart_org->fetch_assoc()) {
    $chartOrgLabels[] = $r['singkatan'];
    $chartOrgData[]   = (int)$r['total'];
}

// Chart: kegiatan per bulan (tahun ini)
$chartMonthData = array_fill(0, 12, 0);
$res = $conn->query("SELECT MONTH(tanggal) AS m, COUNT(*) AS c FROM kegiatan WHERE YEAR(tanggal)=YEAR(CURDATE()) GROUP BY m");
while ($r = $res->fetch_assoc()) $chartMonthData[(int)$r['m'] - 1] = (int)$r['c'];

// Aktivitas log
$aktivitas = $conn->query("
  SELECT al.*, u.nama, u.role FROM aktivitas_log al
  LEFT JOIN users u ON u.id = al.user_id
  ORDER BY al.created_at DESC LIMIT 8
");

// Organisasi + anggota
$orgs = $conn->query("
  SELECT o.*, COUNT(ao.mahasiswa_id) AS total_anggota
  FROM organisasi o
  LEFT JOIN anggota_organisasi ao ON ao.organisasi_id = o.id AND ao.status='aktif'
  WHERE o.status = 'aktif'
  GROUP BY o.id ORDER BY total_anggota DESC
");
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_super_admin.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>

<div class="page-content">

  <!-- Page Header -->
  <div class="page-header">
    <h2>Dashboard</h2>
    <p>Selamat datang kembali, <?= htmlspecialchars($_SESSION['nama']) ?>! Berikut ringkasan sistem hari ini.</p>
  </div>

  <!-- Stats Row 1 -->
  <div class="row g-3 mb-4">
    <?php $stats = [
      ['Total Organisasi',   $s_org,   'building',        'icon-blue'],
      ['Total Mahasiswa',    $s_mhs,   'users',           'icon-green'],
      ['Total Kegiatan',     $s_keg,   'calendar-alt',    'icon-orange'],
      ['Admin Organisasi',   $s_admin, 'user-shield',     'icon-purple'],
      ['Total Prestasi',     $s_pres,  'trophy',          'icon-cyan'],
      ['Pengumuman',         $s_peng,  'bullhorn',        'icon-pink'],
    ];
    foreach ($stats as $s): ?>
    <div class="col-6 col-xl-2 col-md-4 d-flex">
      <div class="stat-card">
        <div class="stat-icon <?= $s[3] ?>"><i class="fas fa-<?= $s[1] ?>"></i></div>
        <div class="stat-value"><?= $s[1] ?></div>
        <div class="stat-label"><?= $s[0] ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Charts Row -->
  <div class="row g-4 mb-4">
    <!-- Bar Chart: Anggota per Org -->
    <div class="col-lg-7">
      <div class="card h-100">
        <div class="card-header">
          <h5><i class="fas fa-chart-bar me-2 text-primary"></i>Anggota per Organisasi</h5>
          <span class="badge badge-soft-primary">Aktif</span>
        </div>
        <div class="card-body">
          <div class="chart-container" style="height:260px">
            <canvas id="chartOrg"></canvas>
          </div>
        </div>
      </div>
    </div>
    <!-- Line Chart: Kegiatan per Bulan -->
    <div class="col-lg-5">
      <div class="card h-100">
        <div class="card-header">
          <h5><i class="fas fa-chart-line me-2 text-primary"></i>Kegiatan <?= date('Y') ?></h5>
        </div>
        <div class="card-body">
          <div class="chart-container" style="height:260px">
            <canvas id="chartMonth"></canvas>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Org Table + Aktivitas -->
  <div class="row g-4">
    <!-- Organisasi -->
    <div class="col-lg-7">
      <div class="table-wrapper">
        <div class="table-header">
          <h5>Ringkasan Organisasi</h5>
          <a href="organisasi.php" class="btn btn-outline-primary btn-sm">Lihat Semua</a>
        </div>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <th>Organisasi</th>
                <th>Kategori</th>
                <th>Anggota</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($org = $orgs->fetch_assoc()): ?>
              <tr>
                <td>
                  <div class="fw-600"><?= htmlspecialchars($org['singkatan'] ?: $org['nama']) ?></div>
                  <div class="text-muted" style="font-size:12px"><?= htmlspecialchars($org['nama']) ?></div>
                </td>
                <td><span class="badge badge-soft-info"><?= htmlspecialchars($org['kategori']) ?></span></td>
                <td><strong><?= $org['total_anggota'] ?></strong> orang</td>
                <td><span class="badge <?= $org['status']==='aktif' ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= ucfirst($org['status']) ?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Aktivitas Log -->
    <div class="col-lg-5">
      <div class="card h-100">
        <div class="card-header">
          <h5>Aktivitas Terbaru</h5>
        </div>
        <div class="card-body p-0">
          <div class="activity-list px-4 py-2">
            <?php while ($log = $aktivitas->fetch_assoc()):
              $iconMap = ['Login' => ['fa-sign-in-alt','icon-blue'], 'Logout' => ['fa-sign-out-alt','icon-green']];
              $aksiKey = explode(' ', $log['aksi'])[0];
              $icn = $iconMap[$aksiKey] ?? ['fa-circle-dot','icon-orange'];
            ?>
            <div class="activity-item">
              <div class="activity-icon <?= $icn[1] ?>">
                <i class="fas <?= $icn[0] ?>"></i>
              </div>
              <div class="activity-content">
                <div class="activity-text">
                  <strong><?= htmlspecialchars($log['nama'] ?? 'Sistem') ?></strong>
                  — <?= htmlspecialchars($log['aksi']) ?>
                </div>
                <div class="activity-time">
                  <?= date('d M Y, H:i', strtotime($log['created_at'])) ?>
                </div>
              </div>
            </div>
            <?php endwhile; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

</div><!-- /page-content -->
</div><!-- /main-wrapper -->
</div><!-- /layout-wrapper -->

<?php include '../../includes/scripts.php'; ?>
<script>
// Bar Chart
new Chart(document.getElementById('chartOrg'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($chartOrgLabels) ?>,
    datasets: [{
      label: 'Anggota Aktif',
      data: <?= json_encode($chartOrgData) ?>,
      backgroundColor: '#2563EB',
      borderRadius: 8,
      borderSkipped: false,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, grid: { color: '#F1F5F9' }, ticks: { precision: 0 } },
      x: { grid: { display: false } }
    }
  }
});

// Line Chart
new Chart(document.getElementById('chartMonth'), {
  type: 'line',
  data: {
    labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
    datasets: [{
      label: 'Kegiatan',
      data: <?= json_encode(array_values($chartMonthData)) ?>,
      borderColor: '#2563EB',
      backgroundColor: 'rgba(37,99,235,.08)',
      tension: 0.4, fill: true, pointRadius: 4,
      pointBackgroundColor: '#fff', pointBorderColor: '#2563EB', pointBorderWidth: 2
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, grid: { color: '#F1F5F9' }, ticks: { precision: 0 } },
      x: { grid: { display: false } }
    }
  }
});
</script>