<?php
// pages/anggota/organisasi_saya.php
require_once '../../koneksi/koneksi.php';
requireRole('anggota');
$pageTitle = 'Organisasi Saya';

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

// Fetch all organizations the member belongs to
$result = $conn->query("
    SELECT ao.*, o.nama AS org_nama, o.singkatan, o.kategori, o.logo, o.deskripsi, o.email AS org_email, o.instagram
    FROM anggota_organisasi ao
    JOIN organisasi o ON o.id = ao.organisasi_id
    WHERE ao.mahasiswa_id = $mhs_id
    ORDER BY ao.status ASC, ao.tgl_bergabung DESC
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
      <h6 class="fw-700 mb-0">Organisasi Saya</h6>
    </div>

    <?php if ($result->num_rows === 0): ?>
    <div class="p-5 text-center text-muted">
      <i class="fas fa-building mb-3 d-block" style="font-size:3rem;opacity:.2"></i>
      <h6>Kamu belum terdaftar di organisasi manapun.</h6>
      <p style="font-size:13px">Hubungi admin organisasi untuk bergabung.</p>
    </div>
    <?php else: ?>
    <div class="row g-3 p-3">
      <?php while ($org = $result->fetch_assoc()): ?>
      <div class="col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius:14px;overflow:hidden">
          <!-- Top color band -->
          <div style="height:6px;background:linear-gradient(90deg,#2563EB,#7C3AED)"></div>
          <div class="card-body p-3">
            <div class="d-flex align-items-start gap-3 mb-3">
              <div style="width:52px;height:52px;flex-shrink:0">
                <?php if ($org['logo'] && file_exists('../../uploads/logo/'.$org['logo'])): ?>
                <img src="/ormawa_center/uploads/logo/<?= htmlspecialchars($org['logo']) ?>"
                     alt="Logo" style="width:52px;height:52px;object-fit:contain;border-radius:8px;border:1px solid #e2e8f0">
                <?php else: ?>
                <div style="width:52px;height:52px;background:#EFF6FF;border-radius:8px;display:flex;align-items:center;justify-content:center">
                  <i class="fas fa-building text-primary" style="font-size:22px"></i>
                </div>
                <?php endif; ?>
              </div>
              <div class="flex-grow-1">
                <div class="fw-700" style="font-size:14px;line-height:1.3"><?= htmlspecialchars($org['org_nama']) ?></div>
                <div class="text-muted" style="font-size:12px"><?= htmlspecialchars($org['singkatan'] ?? '') ?> &nbsp;·&nbsp; <?= htmlspecialchars($org['kategori']) ?></div>
              </div>
            </div>

            <div style="font-size:12px" class="mb-3">
              <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Jabatan</span>
                <span class="fw-600"><?= htmlspecialchars($org['jabatan'] ?? 'Anggota') ?></span>
              </div>
              <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Periode</span>
                <span class="fw-600"><?= htmlspecialchars($org['periode'] ?? '-') ?></span>
              </div>
              <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Bergabung</span>
                <span class="fw-600"><?= $org['tgl_bergabung'] ? formatTanggal($org['tgl_bergabung']) : '-' ?></span>
              </div>
              <div class="d-flex justify-content-between">
                <span class="text-muted">Status</span>
                <?php
                $badge_map = [
                    'aktif'    => 'success',
                    'nonaktif' => 'secondary',
                    'alumni'   => 'info',
                ];
                $bc = $badge_map[$org['status']] ?? 'secondary';
                ?>
                <span class="badge bg-<?= $bc ?>"><?= ucfirst($org['status']) ?></span>
              </div>
            </div>

            <?php if ($org['org_email'] || $org['instagram']): ?>
            <div class="d-flex gap-2 pt-2 border-top" style="font-size:12px">
              <?php if ($org['org_email']): ?>
              <a href="mailto:<?= htmlspecialchars($org['org_email']) ?>" class="text-muted text-decoration-none">
                <i class="fas fa-envelope me-1"></i><?= htmlspecialchars($org['org_email']) ?>
              </a>
              <?php endif; ?>
              <?php if ($org['instagram']): ?>
              <span class="text-muted ms-auto"><i class="fab fa-instagram me-1"></i><?= htmlspecialchars($org['instagram']) ?></span>
              <?php endif; ?>
            </div>
            <?php endif; ?>
            <div class="mt-3">
    <a href="kartu_anggota.php?id=<?= $org['id'] ?>"
       target="_blank"
       class="btn btn-primary btn-sm w-100">
        <i class="fas fa-id-card me-1"></i>
        Cetak Kartu Anggota
    </a>
</div>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
    <?php endif; ?><div class="mt-3">
  
</div>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
