<?php
// pages/super_admin/laporan.php
require_once '../../koneksi/koneksi.php';
requireRole('super_admin');

$pageTitle = 'Laporan';

$s_org   = $conn->query("SELECT COUNT(*) AS c FROM organisasi WHERE status='aktif'")->fetch_assoc()['c'];
$s_mhs   = $conn->query("SELECT COUNT(*) AS c FROM mahasiswa")->fetch_assoc()['c'];
$s_keg   = $conn->query("SELECT COUNT(*) AS c FROM kegiatan")->fetch_assoc()['c'];
$s_pres  = $conn->query("SELECT COUNT(*) AS c FROM prestasi")->fetch_assoc()['c'];
$s_admin = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='admin'")->fetch_assoc()['c'];
$s_angg  = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='anggota'")->fetch_assoc()['c'];

$orgs    = $conn->query("
    SELECT o.nama, o.singkatan, o.kategori, o.status,
           COUNT(DISTINCT ao.mahasiswa_id) AS anggota,
           COUNT(DISTINCT k.id) AS kegiatan,
           COUNT(DISTINCT p.id) AS prestasi
    FROM organisasi o
    LEFT JOIN anggota_organisasi ao ON ao.organisasi_id=o.id AND ao.status='aktif'
    LEFT JOIN kegiatan k ON k.organisasi_id=o.id
    LEFT JOIN prestasi p ON p.organisasi_id=o.id
    GROUP BY o.id ORDER BY anggota DESC
");

$keg_list = $conn->query("
    SELECT k.judul, k.tanggal, k.status, k.lokasi, o.singkatan
    FROM kegiatan k LEFT JOIN organisasi o ON o.id=k.organisasi_id
    ORDER BY k.tanggal DESC LIMIT 20
");

$pres_list = $conn->query("
    SELECT p.judul, p.tingkat, p.tahun, o.nama AS org_nama
    FROM prestasi p LEFT JOIN organisasi o ON o.id=p.organisasi_id
    ORDER BY p.tahun DESC, p.id DESC LIMIT 20
");
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_super_admin.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content" id="printArea">

  <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div><h2>Laporan</h2><p>Ringkasan data seluruh organisasi mahasiswa.</p></div>
    <div class="d-flex gap-2 no-print">
      <a href="/ormawa_center/pages/super_admin/laporan_pdf.php" target="_blank" class="btn-danger-custom">
        <i class="fas fa-file-pdf me-2"></i>Export PDF
      </a>
      <button onclick="window.print()" class="btn-outline-custom">
        <i class="fas fa-print me-2"></i>Print
      </button>
    </div>
  </div>

  <!-- Summary Cards -->
  <div class="row g-3 mb-4">
    <?php $stats = [
      ['Total Organisasi',    $s_org,   'building',     'icon-blue'],
      ['Total Mahasiswa',     $s_mhs,   'users',        'icon-green'],
      ['Total Kegiatan',      $s_keg,   'calendar-alt', 'icon-orange'],
      ['Total Prestasi',      $s_pres,  'trophy',       'icon-cyan'],
      ['Admin Organisasi',    $s_admin, 'user-shield',  'icon-purple'],
      ['Anggota Terdaftar',   $s_angg,  'id-card',      'icon-pink'],
    ];
    foreach ($stats as $s): ?>
    <div class="col-6 col-md-4 col-xl-2 d-flex">
      <div class="stat-card">
        <div class="stat-icon <?= $s[3] ?>"><i class="fas fa-<?= $s[2] ?>"></i></div>
        <div class="stat-value"><?= $s[1] ?></div>
        <div class="stat-label"><?= $s[0] ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Organisasi Table -->
  <div class="card-custom mb-4">
    <div class="card-header-custom"><h6 class="mb-0 fw-700"><i class="fas fa-building me-2 text-primary"></i>Rekap Per Organisasi</h6></div>
    <div class="table-responsive">
      <table class="table-custom">
        <style>
          th,td {
            padding: 10px;
          }
        </style>
        <thead><tr><th>No</th><th>Organisasi</th><th>Kategori</th><th>Anggota Aktif</th><th>Kegiatan</th><th>Prestasi</th><th>Status</th></tr></thead>
        <tbody>
          <?php $no=1; while ($row = $orgs->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><strong><?= htmlspecialchars($row['nama']) ?></strong><br><small class="text-muted"><?= $row['singkatan'] ?></small></td>
            <td><span class="badge-kategori badge-<?= strtolower($row['kategori']) ?>"><?= $row['kategori'] ?></span></td>
            <td><span class="fw-600 text-primary"><?= $row['anggota'] ?></span></td>
            <td><?= $row['kegiatan'] ?></td>
            <td><?= $row['prestasi'] ?></td>
            <td><span class="badge <?= $row['status']==='aktif'?'badge-aktif':'badge-nonaktif' ?>"><?= ucfirst($row['status']) ?></span></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Kegiatan Terbaru -->
  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <div class="card-custom h-100">
        <div class="card-header-custom"><h6 class="mb-0 fw-700"><i class="fas fa-calendar-alt me-2 text-primary"></i>Kegiatan Terbaru</h6></div>
        <div class="table-responsive">
          <table class="table-custom">
            <style>
          th,td {
            padding: 10px;
          }
        </style>
            <thead><tr><th>Kegiatan</th><th>Kegiatan</th><th>Org</th><th>Tanggal</th><th>Status</th></tr></thead>
            <tbody>
              <?php while ($r = $keg_list->fetch_assoc()): ?>
              <tr>
                <td><?= htmlspecialchars(mb_strimwidth($r['judul'],0,35,'...')) ?></td>
                <td><small><?= $r['singkatan'] ?></small></td>
                <td><small><?= formatTanggal($r['tanggal']) ?></small></td>
                <td><?= badgeStatusKegiatan($r['status']) ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card-custom h-100">
        <div class="card-header-custom"><h6 class="mb-0 fw-700"><i class="fas fa-trophy me-2 text-warning"></i>Prestasi Terbaru</h6></div>
        <div class="table-responsive">
          <table class="table-custom">
            <thead><tr><th>Prestasi</th><th>Organisasi</th><th>Tingkat</th><th>Tahun</th></tr></thead>
            <tbody>
              <?php while ($r = $pres_list->fetch_assoc()): ?>
              <tr>
                <td><?= htmlspecialchars(mb_strimwidth($r['judul'],0,30,'...')) ?></td>
                <td><small><?= htmlspecialchars($r['org_nama']??'—') ?></small></td>
                <td><small><?= $r['tingkat'] ?></small></td>
                <td><?= $r['tahun'] ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
<style>
@media print {
  .no-print, .sidebar, .topbar { display: none !important; }
  .main-wrapper { margin: 0 !important; }
  .page-content { padding: 20px !important; }
}
</style>
