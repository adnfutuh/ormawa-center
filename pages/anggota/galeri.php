<?php
// pages/anggota/galeri.php
require_once '../../koneksi/koneksi.php';
requireRole('anggota');
$pageTitle = 'Galeri';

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

// Get member's orgs for filter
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
    $where .= " AND g.organisasi_id = $filter_org";
}

$result = $conn->query("
    SELECT g.*, o.nama AS org_nama, o.singkatan, k.judul AS keg_judul
    FROM galeri g
    JOIN organisasi o ON o.id = g.organisasi_id
    JOIN anggota_organisasi ao ON ao.organisasi_id = g.organisasi_id
    LEFT JOIN kegiatan k ON k.id = g.kegiatan_id
    $where
    GROUP BY g.id
    ORDER BY g.created_at DESC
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
      <h6 class="fw-700 mb-0">Galeri Foto</h6>
    </div>

    <!-- Filter -->
    <?php if (!empty($org_list)): ?>
    <div class="p-3 border-bottom">
      <div class="d-flex gap-2 flex-wrap">
        <a href="galeri.php" class="btn btn-sm <?= !$filter_org ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua</a>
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
      <i class="fas fa-images mb-2 d-block" style="font-size:3rem;opacity:.2"></i>
      <h6>Belum ada foto di galeri.</h6>
    </div>
    <?php else: ?>
    <div class="p-3">
      <div class="row g-3">
        <?php while ($foto = $result->fetch_assoc()): ?>
        <div class="col-6 col-md-4 col-xl-3">
          <div class="card border-0 shadow-sm h-100" style="border-radius:12px;overflow:hidden;cursor:pointer"
               data-bs-toggle="modal" data-bs-target="#modalFoto"
               data-src="/ormawa_center/uploads/galeri/<?= htmlspecialchars($foto['foto']) ?>"
               data-judul="<?= htmlspecialchars($foto['judul']) ?>"
               data-ket="<?= htmlspecialchars($foto['keterangan'] ?? '') ?>"
               data-org="<?= htmlspecialchars($foto['singkatan'] ?: $foto['org_nama']) ?>"
               data-keg="<?= htmlspecialchars($foto['keg_judul'] ?? '') ?>">
            <?php
            $foto_path = '../../uploads/galeri/'.$foto['foto'];
            $foto_url  = '/ormawa_center/uploads/galeri/'.htmlspecialchars($foto['foto']);
            $has_file  = file_exists($foto_path);
            ?>
            <?php if ($has_file): ?>
            <img src="<?= $foto_url ?>" alt="<?= htmlspecialchars($foto['judul']) ?>"
                 style="width:100%;height:160px;object-fit:cover">
            <?php else: ?>
            <div style="height:160px;background:linear-gradient(135deg,#e2e8f0,#cbd5e1);display:flex;align-items:center;justify-content:center">
              <i class="fas fa-image" style="font-size:2rem;color:#94a3b8"></i>
            </div>
            <?php endif; ?>
            <div class="p-2">
              <div class="fw-600 text-truncate" style="font-size:13px"><?= htmlspecialchars($foto['judul']) ?></div>
              <div class="text-muted" style="font-size:11px"><?= htmlspecialchars($foto['singkatan'] ?: $foto['org_nama']) ?></div>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Lightbox Modal -->
  <div class="modal fade" id="modalFoto" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0" style="border-radius:16px;overflow:hidden">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-700" id="modalFotoJudul"></h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-0">
          <img id="modalFotoImg" src="" alt="" style="width:100%;max-height:500px;object-fit:contain;background:#000">
        </div>
        <div class="modal-footer border-0 d-block pt-2 pb-3 px-3">
          <div class="text-muted" style="font-size:12px">
            <span id="modalFotoOrg" class="badge bg-light text-dark border me-2"></span>
            <span id="modalFotoKeg"></span>
          </div>
          <div id="modalFotoKet" class="mt-1" style="font-size:13px"></div>
        </div>
      </div>
    </div>
  </div>

</div></div></div>
<?php include '../../includes/scripts.php'; ?>
<script>
document.getElementById('modalFoto').addEventListener('show.bs.modal', function(e) {
    const btn = e.relatedTarget;
    document.getElementById('modalFotoImg').src    = btn.dataset.src;
    document.getElementById('modalFotoJudul').textContent = btn.dataset.judul;
    document.getElementById('modalFotoOrg').textContent   = btn.dataset.org;
    const keg = btn.dataset.keg;
    document.getElementById('modalFotoKeg').textContent   = keg ? '· Kegiatan: ' + keg : '';
    const ket = btn.dataset.ket;
    document.getElementById('modalFotoKet').textContent   = ket || '';
});
</script>
