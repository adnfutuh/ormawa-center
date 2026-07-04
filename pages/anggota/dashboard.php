<?php
// pages/anggota/dashboard.php
require_once '../../koneksi/koneksi.php';
requireRole('anggota');
$pageTitle = 'Dashboard';

$uid = (int)$_SESSION['user_id'];

// Get mahasiswa record
$stmt = $conn->prepare("SELECT m.*, u.email FROM mahasiswa m JOIN users u ON u.id = m.user_id WHERE m.user_id = ? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$mhs = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$mhs) {
    echo '<div class="p-5 text-center"><h4 class="text-muted">Data mahasiswa tidak ditemukan. Hubungi administrator.</h4></div>';
    exit;
}
$mhs_id = (int)$mhs['id'];

// Stats
$s_org   = $conn->query("SELECT COUNT(*) AS c FROM anggota_organisasi WHERE mahasiswa_id=$mhs_id AND status='aktif'")->fetch_assoc()['c'];
$s_daftar = $conn->query("SELECT COUNT(*) AS c FROM pendaftaran_kegiatan WHERE mahasiswa_id=$mhs_id")->fetch_assoc()['c'];
$s_diterima = $conn->query("SELECT COUNT(*) AS c FROM pendaftaran_kegiatan WHERE mahasiswa_id=$mhs_id AND status='diterima'")->fetch_assoc()['c'];

// Upcoming activities from organizations joined
$keg_upcoming = $conn->query("
    SELECT k.*, o.nama AS org_nama, o.singkatan
    FROM kegiatan k
    JOIN organisasi o ON o.id = k.organisasi_id
    JOIN anggota_organisasi ao ON ao.organisasi_id = k.organisasi_id
    WHERE ao.mahasiswa_id = $mhs_id
      AND k.status = 'upcoming'
      AND k.tanggal >= CURDATE()
    ORDER BY k.tanggal ASC
    LIMIT 5
");

// Latest announcements from organizations joined
$pengumuman = $conn->query("
    SELECT p.*, o.nama AS org_nama, o.singkatan
    FROM pengumuman p
    JOIN organisasi o ON o.id = p.organisasi_id
    JOIN anggota_organisasi ao ON ao.organisasi_id = p.organisasi_id
    WHERE ao.mahasiswa_id = $mhs_id
    ORDER BY p.is_pinned DESC, p.created_at DESC
    LIMIT 5
");
?>
<?php include '../../includes/head.php'; ?>
<div class="layout-wrapper">
<?php include '../../includes/sidebar_anggota.php'; ?>
<div class="main-wrapper">
<?php include '../../includes/topbar.php'; ?>
<div class="page-content">

<?php if (isset($_SESSION['flash'])): ?>
<div class="alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show mx-1 mb-3" role="alert">
  <?= htmlspecialchars($_SESSION['flash']['msg']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['flash']); endif; ?>

  <!-- Profile Banner -->
  <div class="org-banner mb-4">
    <div class="org-banner-content">
      <div class="org-banner-logo">
        <img src="<?= avatarUrl($mhs['foto'] ?? '', $mhs['nama']) ?>" alt="Foto Profil" style="border-radius:50%;width:64px;height:64px;object-fit:cover;">
      </div>
      <div>
        <h3 class="text-black mb-1"><?= htmlspecialchars($mhs['nama']) ?></h3>
        <p class="text-black-50 mb-0">
          <i class="fas fa-id-card me-1"></i><?= htmlspecialchars($mhs['nim']) ?>
          <?php if ($mhs['prodi']): ?> &nbsp;·&nbsp; <?= htmlspecialchars($mhs['prodi']) ?><?php endif; ?>
          <?php if ($mhs['angkatan']): ?> &nbsp;·&nbsp; Angkatan <?= $mhs['angkatan'] ?><?php endif; ?>
        </p>
      </div>
    </div>
  </div>

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <?php $stats = [
      ['Organisasi Aktif',      $s_org,      'building',        'icon-blue'],
      ['Total Pendaftaran',     $s_daftar,   'clipboard-list',  'icon-orange'],
      ['Kegiatan Diterima',     $s_diterima, 'check-circle',    'icon-green'],
    ];
    foreach ($stats as $s): ?>
    <div class="col-6 col-md-4">
      <div class="stat-card">
        <div class="stat-icon <?= $s[3] ?>"><i class="fas fa-<?= $s[2] ?>"></i></div>
        <div class="stat-value"><?= $s[1] ?></div>
        <div class="stat-label"><?= $s[0] ?></div>
      </div>
    </div>
    <?php endforeach; ?>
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
        <div class="p-4 text-center text-muted">
          <i class="fas fa-calendar-check mb-2 d-block" style="font-size:2rem;opacity:.3"></i>
          Tidak ada kegiatan mendatang dari organisasimu
        </div>
        <?php endif; ?>
        <?php while ($keg = $keg_upcoming->fetch_assoc()): ?>
        <div class="activity-item">
          <div class="activity-icon icon-orange"><i class="fas fa-calendar-alt"></i></div>
          <div class="activity-body">
            <div class="fw-600"><?= htmlspecialchars($keg['judul']) ?></div>
            <div class="text-muted" style="font-size:12px">
              <i class="fas fa-calendar me-1"></i><?= formatTanggal($keg['tanggal']) ?>
              &nbsp;·&nbsp; <?= htmlspecialchars($keg['singkatan'] ?: $keg['org_nama']) ?>
            </div>
          </div>
          <a href="detail_kegiatan.php?id=<?= $keg['id'] ?>" class="btn btn-sm btn-outline-primary" style="font-size:11px;white-space:nowrap">Detail</a>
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
        <?php if ($pengumuman->num_rows === 0): ?>
        <div class="p-4 text-center text-muted">
          <i class="fas fa-bullhorn mb-2 d-block" style="font-size:2rem;opacity:.3"></i>
          Belum ada pengumuman dari organisasimu
        </div>
        <?php endif; ?>
        <?php while ($peng = $pengumuman->fetch_assoc()): ?>
        <div class="activity-item py-2">
          <div class="activity-icon icon-blue"><i class="fas fa-bullhorn"></i></div>
          <div class="activity-body pt-2">
            <div class="fw-600">
              <?= htmlspecialchars($peng['judul']) ?>
              <?php if ($peng['is_pinned']): ?><i class="fas fa-thumbtack text-warning ms-1" style="font-size:11px"></i><?php endif; ?>
            </div>
            <div class="text-muted" style="font-size:12px">
              <?= htmlspecialchars($peng['singkatan'] ?: $peng['org_nama']) ?>
              &nbsp;·&nbsp; <?= date('d M Y', strtotime($peng['created_at'])) ?>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      </div>
    </div>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
