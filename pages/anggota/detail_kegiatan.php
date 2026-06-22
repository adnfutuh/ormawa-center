<?php
// pages/anggota/detail_kegiatan.php
require_once '../../koneksi/koneksi.php';
requireRole('anggota');
$pageTitle = 'Detail Kegiatan';

$uid    = (int)$_SESSION['user_id'];
$keg_id = (int)($_GET['id'] ?? 0);

if (!$keg_id) {
    redirect('/ormawa_center/pages/anggota/kegiatan.php');
}

// Get mahasiswa
$stmt = $conn->prepare("SELECT id FROM mahasiswa WHERE user_id = ? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$mhs = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$mhs) {
    redirect('/ormawa_center/pages/anggota/kegiatan.php');
}
$mhs_id = (int)$mhs['id'];

// Get kegiatan
$stmt = $conn->prepare("
    SELECT k.*, o.nama AS org_nama, o.singkatan, o.logo, o.kategori
    FROM kegiatan k
    JOIN organisasi o ON o.id = k.organisasi_id
    WHERE k.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $keg_id);
$stmt->execute();
$keg = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$keg) {
    $_SESSION['flash'] = ['type'=>'danger','msg'=>'Kegiatan tidak ditemukan.'];
    redirect('/ormawa_center/pages/anggota/kegiatan.php');
}

// Check existing registration
$stmt = $conn->prepare("SELECT * FROM pendaftaran_kegiatan WHERE kegiatan_id=? AND mahasiswa_id=? LIMIT 1");
$stmt->bind_param('ii', $keg_id, $mhs_id);
$stmt->execute();
$reg = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Count registrations
$total_daftar = $conn->query("SELECT COUNT(*) AS c FROM pendaftaran_kegiatan WHERE kegiatan_id=$keg_id")->fetch_assoc()['c'];

// Handle POST: register
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'daftar') {
    if ($reg) {
        $_SESSION['flash'] = ['type'=>'warning','msg'=>'Kamu sudah mendaftar kegiatan ini.'];
    } elseif ($keg['status'] === 'dibatalkan') {
        $_SESSION['flash'] = ['type'=>'danger','msg'=>'Kegiatan ini telah dibatalkan.'];
    } elseif ($keg['kuota'] && $total_daftar >= $keg['kuota']) {
        $_SESSION['flash'] = ['type'=>'danger','msg'=>'Kuota kegiatan sudah penuh.'];
    } else {
        $stmt = $conn->prepare("INSERT INTO pendaftaran_kegiatan (kegiatan_id, mahasiswa_id, status) VALUES (?, ?, 'pending')");
        $stmt->bind_param('ii', $keg_id, $mhs_id);
        if ($stmt->execute()) {
            logAktivitas($conn, 'Daftar Kegiatan', $keg['judul']);
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Pendaftaran berhasil dikirim. Menunggu konfirmasi.'];
        } else {
            $_SESSION['flash'] = ['type'=>'danger','msg'=>'Gagal mendaftar. Silakan coba lagi.'];
        }
        $stmt->close();
    }
    redirect('/ormawa_center/pages/anggota/detail_kegiatan.php?id=' . $keg_id);
}

// Handle POST: cancel (optional - allow withdrawal when still pending)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'batal') {
    if ($reg && $reg['status'] === 'pending') {
        $stmt = $conn->prepare("DELETE FROM pendaftaran_kegiatan WHERE kegiatan_id=? AND mahasiswa_id=?");
        $stmt->bind_param('ii', $keg_id, $mhs_id);
        $stmt->execute();
        $stmt->close();
        logAktivitas($conn, 'Batal Daftar Kegiatan', $keg['judul']);
        $_SESSION['flash'] = ['type'=>'success','msg'=>'Pendaftaran berhasil dibatalkan.'];
    } else {
        $_SESSION['flash'] = ['type'=>'warning','msg'=>'Pendaftaran tidak dapat dibatalkan pada status ini.'];
    }
    redirect('/ormawa_center/pages/anggota/detail_kegiatan.php?id=' . $keg_id);
}

// Refresh reg state after POST
$stmt = $conn->prepare("SELECT * FROM pendaftaran_kegiatan WHERE kegiatan_id=? AND mahasiswa_id=? LIMIT 1");
$stmt->bind_param('ii', $keg_id, $mhs_id);
$stmt->execute();
$reg = $stmt->get_result()->fetch_assoc();
$stmt->close();
$total_daftar = $conn->query("SELECT COUNT(*) AS c FROM pendaftaran_kegiatan WHERE kegiatan_id=$keg_id")->fetch_assoc()['c'];

$kuota_penuh = $keg['kuota'] && $total_daftar >= $keg['kuota'];
$bisa_daftar = !$reg && $keg['status'] === 'upcoming' && !$kuota_penuh;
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

  <div class="mb-3">
    <a href="kegiatan.php" class="btn btn-outline-secondary btn-sm">
      <i class="fas fa-arrow-left me-1"></i>Kembali ke Kegiatan
    </a>
  </div>

  <div class="row g-4">
    <!-- Detail Column -->
    <div class="col-md-8">
      <div class="card-custom overflow-hidden">
        <?php if ($keg['poster'] && file_exists('../../uploads/kegiatan/'.$keg['poster'])): ?>
        <img src="/ormawa_center/uploads/kegiatan/<?= htmlspecialchars($keg['poster']) ?>"
             alt="Poster" style="width:100%;max-height:320px;object-fit:cover">
        <?php else: ?>
        <div style="height:120px;background:linear-gradient(135deg,#2563EB,#7C3AED);display:flex;align-items:center;justify-content:center">
          <i class="fas fa-calendar-alt text-white" style="font-size:3rem;opacity:.5"></i>
        </div>
        <?php endif; ?>
        <div class="p-4">
          <div class="d-flex align-items-start gap-3 mb-3">
            <?= badgeStatusKegiatan($keg['status']) ?>
            <h5 class="fw-700 mb-0 flex-grow-1"><?= htmlspecialchars($keg['judul']) ?></h5>
          </div>
          <div class="text-muted mb-1" style="font-size:13px">
            <i class="fas fa-building me-2"></i><?= htmlspecialchars($keg['org_nama']) ?> (<?= htmlspecialchars($keg['singkatan'] ?? $keg['kategori']) ?>)
          </div>
          <?php if ($keg['deskripsi']): ?>
          <hr>
          <div style="font-size:14px;line-height:1.7"><?= nl2br(htmlspecialchars($keg['deskripsi'])) ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Info & Register Column -->
    <div class="col-md-4">
      <div class="card-custom p-3 mb-3">
        <h6 class="fw-700 mb-3">Informasi Kegiatan</h6>
        <div style="font-size:13px">
          <div class="mb-2 d-flex gap-2">
            <i class="fas fa-calendar text-primary mt-1" style="width:16px"></i>
            <div><div class="text-muted" style="font-size:11px">Tanggal</div><?= formatTanggal($keg['tanggal']) ?></div>
          </div>
          <?php if ($keg['waktu_mulai']): ?>
          <div class="mb-2 d-flex gap-2">
            <i class="fas fa-clock text-primary mt-1" style="width:16px"></i>
            <div><div class="text-muted" style="font-size:11px">Waktu</div>
              <?= substr($keg['waktu_mulai'],0,5) ?><?= $keg['waktu_selesai'] ? ' – '.substr($keg['waktu_selesai'],0,5).' WIB' : ' WIB' ?></div>
          </div>
          <?php endif; ?>
          <?php if ($keg['lokasi']): ?>
          <div class="mb-2 d-flex gap-2">
            <i class="fas fa-map-marker-alt text-primary mt-1" style="width:16px"></i>
            <div><div class="text-muted" style="font-size:11px">Lokasi</div><?= htmlspecialchars($keg['lokasi']) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($keg['kuota']): ?>
          <div class="mb-2 d-flex gap-2">
            <i class="fas fa-users text-primary mt-1" style="width:16px"></i>
            <div>
              <div class="text-muted" style="font-size:11px">Kuota</div>
              <?= $total_daftar ?> / <?= $keg['kuota'] ?> peserta
              <?php if ($kuota_penuh): ?><span class="badge bg-danger ms-1" style="font-size:10px">Penuh</span><?php endif; ?>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Registration Card -->
      <div class="card-custom p-3">
        <h6 class="fw-700 mb-3">Status Pendaftaran</h6>
        <?php if ($reg): ?>
          <?php
          $reg_badge = ['pending'=>'warning','diterima'=>'success','ditolak'=>'danger'];
          $reg_label = ['pending'=>'Menunggu Konfirmasi','diterima'=>'Diterima','ditolak'=>'Ditolak'];
          $rb = $reg_badge[$reg['status']] ?? 'secondary';
          $rl = $reg_label[$reg['status']] ?? ucfirst($reg['status']);
          ?>
          <div class="text-center py-2 mb-3">
            <span class="badge bg-<?= $rb ?> px-3 py-2" style="font-size:13px"><?= $rl ?></span>
            <div class="text-muted mt-2" style="font-size:12px">Didaftarkan <?= date('d M Y', strtotime($reg['created_at'])) ?></div>
          </div>
          <?php if ($reg['catatan']): ?>
          <div class="alert alert-info py-2 px-3 mb-3" style="font-size:12px">
            <i class="fas fa-info-circle me-1"></i> <?= htmlspecialchars($reg['catatan']) ?>
          </div>
          <?php endif; ?>
          <?php if ($reg['status'] === 'pending'): ?>
          <form method="POST" onsubmit="return confirm('Batalkan pendaftaran ini?')">
            <input type="hidden" name="action" value="batal">
            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
              <i class="fas fa-times me-1"></i>Batalkan Pendaftaran
            </button>
          </form>
          <?php endif; ?>
        <?php elseif ($keg['status'] === 'dibatalkan'): ?>
          <div class="text-center text-muted py-3" style="font-size:13px">
            <i class="fas fa-ban d-block mb-2" style="font-size:1.5rem;color:#ef4444"></i>
            Kegiatan ini telah dibatalkan.
          </div>
        <?php elseif ($keg['status'] === 'selesai'): ?>
          <div class="text-center text-muted py-3" style="font-size:13px">
            <i class="fas fa-check-circle d-block mb-2" style="font-size:1.5rem;color:#64748b"></i>
            Kegiatan ini sudah selesai.
          </div>
        <?php elseif ($kuota_penuh): ?>
          <div class="text-center text-muted py-3" style="font-size:13px">
            <i class="fas fa-user-slash d-block mb-2" style="font-size:1.5rem;color:#ef4444"></i>
            Kuota pendaftaran penuh.
          </div>
        <?php else: ?>
          <form method="POST" onsubmit="return confirm('Daftar ke kegiatan ini?')">
            <input type="hidden" name="action" value="daftar">
            <button type="submit" class="btn btn-primary w-100">
              <i class="fas fa-paper-plane me-1"></i>Daftar Sekarang
            </button>
          </form>
          <div class="text-muted mt-2 text-center" style="font-size:11px">Pendaftaran akan menunggu konfirmasi admin.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
