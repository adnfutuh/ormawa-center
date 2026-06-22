<?php
// pages/anggota/pendaftaran.php
require_once '../../koneksi/koneksi.php';
requireRole('anggota');
$pageTitle = 'Pendaftaran Saya';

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

// Filter by status
$filter_status = $_GET['status'] ?? '';
$where = "WHERE pk.mahasiswa_id = $mhs_id";
if (in_array($filter_status, ['pending','diterima','ditolak'])) {
    $fs = $conn->real_escape_string($filter_status);
    $where .= " AND pk.status = '$fs'";
}

$result = $conn->query("
    SELECT pk.*, k.judul, k.tanggal, k.lokasi, k.status AS keg_status,
           k.waktu_mulai, o.nama AS org_nama, o.singkatan
    FROM pendaftaran_kegiatan pk
    JOIN kegiatan k ON k.id = pk.kegiatan_id
    JOIN organisasi o ON o.id = k.organisasi_id
    $where
    ORDER BY pk.created_at DESC
");

// Stats
$s_pending  = $conn->query("SELECT COUNT(*) AS c FROM pendaftaran_kegiatan WHERE mahasiswa_id=$mhs_id AND status='pending'")->fetch_assoc()['c'];
$s_diterima = $conn->query("SELECT COUNT(*) AS c FROM pendaftaran_kegiatan WHERE mahasiswa_id=$mhs_id AND status='diterima'")->fetch_assoc()['c'];
$s_ditolak  = $conn->query("SELECT COUNT(*) AS c FROM pendaftaran_kegiatan WHERE mahasiswa_id=$mhs_id AND status='ditolak'")->fetch_assoc()['c'];
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_anggota.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <?php $stats = [
      ['Menunggu Konfirmasi', $s_pending,  'hourglass-half', 'icon-orange', 'pending'],
      ['Diterima',            $s_diterima, 'check-circle',   'icon-green',  'diterima'],
      ['Ditolak',             $s_ditolak,  'times-circle',   'icon-pink',   'ditolak'],
    ];
    foreach ($stats as $s): ?>
    <div class="col-4">
      <a href="?status=<?= $s[4] ?>" class="text-decoration-none">
        <div class="stat-card <?= $filter_status === $s[4] ? 'border border-primary' : '' ?>">
          <div class="stat-icon <?= $s[3] ?>"><i class="fas fa-<?= $s[2] ?>"></i></div>
          <div class="stat-value"><?= $s[1] ?></div>
          <div class="stat-label"><?= $s[0] ?></div>
        </div>
      </a>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="card-custom">
    <div class="card-header-custom d-flex justify-content-between align-items-center">
      <h6 class="fw-700 mb-0">Riwayat Pendaftaran</h6>
      <?php if ($filter_status): ?>
      <a href="pendaftaran.php" class="btn btn-outline-secondary btn-sm">Reset Filter</a>
      <?php endif; ?>
    </div>

    <?php if ($result->num_rows === 0): ?>
    <div class="p-5 text-center text-muted">
      <i class="fas fa-clipboard-list mb-2 d-block" style="font-size:3rem;opacity:.2"></i>
      <h6>Belum ada pendaftaran.</h6>
      <a href="kegiatan.php" class="btn btn-primary btn-sm mt-2">Jelajahi Kegiatan</a>
    </div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="font-size:13px">
        <thead style="background:#f8fafc">
          <tr>
            <th class="ps-3">#</th>
            <th>Kegiatan</th>
            <th>Organisasi</th>
            <th>Tanggal</th>
            <th>Status Kegiatan</th>
            <th>Status Pendaftaran</th>
            <th>Catatan</th>
            <th>Didaftarkan</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td class="ps-3 text-muted"><?= $no++ ?></td>
          <td class="fw-600"><?= htmlspecialchars($row['judul']) ?></td>
          <td><?= htmlspecialchars($row['singkatan'] ?: $row['org_nama']) ?></td>
          <td><?= formatTanggal($row['tanggal']) ?><?= $row['waktu_mulai'] ? '<br><small class="text-muted">'.substr($row['waktu_mulai'],0,5).' WIB</small>' : '' ?></td>
          <td><?= badgeStatusKegiatan($row['keg_status']) ?></td>
          <td>
            <?php
            $rb = ['pending'=>'warning','diterima'=>'success','ditolak'=>'danger'];
            $rl = ['pending'=>'Pending','diterima'=>'Diterima','ditolak'=>'Ditolak'];
            $c = $rb[$row['status']] ?? 'secondary';
            $l = $rl[$row['status']] ?? ucfirst($row['status']);
            ?>
            <span class="badge bg-<?= $c ?>"><?= $l ?></span>
          </td>
          <td><?= $row['catatan'] ? htmlspecialchars(mb_strimwidth($row['catatan'],0,40,'...')) : '<span class="text-muted">—</span>' ?></td>
          <td class="text-muted"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
          <td>
            <a href="detail_kegiatan.php?id=<?= $row['kegiatan_id'] ?>" class="btn btn-outline-primary btn-sm" style="font-size:11px">
              <i class="fas fa-eye me-1"></i>Lihat
            </a>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
