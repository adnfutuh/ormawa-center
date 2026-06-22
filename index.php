<?php
// index.php — Landing Page ORMAWA CENTER
require_once 'koneksi/koneksi.php';

// Statistik
$stat_org    = $conn->query("SELECT COUNT(*) AS c FROM organisasi WHERE status='aktif'")->fetch_assoc()['c'];
$stat_anggota= $conn->query("SELECT COUNT(*) AS c FROM mahasiswa")->fetch_assoc()['c'];
$stat_keg    = $conn->query("SELECT COUNT(*) AS c FROM kegiatan")->fetch_assoc()['c'];
$stat_pres   = $conn->query("SELECT COUNT(*) AS c FROM prestasi")->fetch_assoc()['c'];

// Organisasi
$organisasi  = $conn->query("SELECT * FROM organisasi WHERE status='aktif' ORDER BY id LIMIT 6");

// Kegiatan terbaru
$kegiatan    = $conn->query("
  SELECT k.*, o.nama AS org_nama, o.singkatan
  FROM kegiatan k
  JOIN organisasi o ON o.id = k.organisasi_id
  WHERE k.status = 'upcoming'
  ORDER BY k.tanggal ASC
  LIMIT 3
");

// Jika sudah login, redirect
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'super_admin': redirect('/ormawa_center/pages/super_admin/dashboard.php'); break;
        case 'admin':       redirect('/ormawa_center/pages/admin_org/dashboard.php');  break;
        default:            redirect('/ormawa_center/pages/anggota/dashboard.php');    break;
    }
}

$orgIcons = ['HIMA' => 'fa-laptop-code', 'BEM' => 'fa-landmark', 'UKM' => 'fa-star', 'Lainnya' => 'fa-building'];
$orgColors = ['#EFF6FF', '#ECFDF5', '#FEF3C7', '#FDF4FF', '#FFF1F2', '#F0FDFA'];
$orgTextColors = ['#2563EB', '#16A34A', '#D97706', '#9333EA', '#E11D48', '#0D9488'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ORMAWA CENTER — Sistem Informasi Organisasi Mahasiswa</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #2563EB; --primary-dark: #1D4ED8; --accent: #60A5FA;
      --dark: #0F172A; --dark2: #1E293B; --muted: #64748B;
      --bg: #F8FAFC; --border: #E2E8F0; --white: #FFFFFF;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Poppins', sans-serif; background: var(--white); color: var(--dark); }
    a { text-decoration: none; color: inherit; }
    img { max-width: 100%; }

    /* NAVBAR */
    .navbar-oc {
      background: rgba(255,255,255,.92);
      backdrop-filter: blur(20px);
      border-bottom: 1px solid var(--border);
      padding: 14px 0;
      position: sticky; top: 0; z-index: 1000;
    }
    .navbar-oc .brand {
      display: flex; align-items: center; gap: 10px;
      font-weight: 800; font-size: 18px; color: var(--dark);
    }
    .navbar-oc .brand-icon {
      width: 36px; height: 36px;
      background: var(--primary);
      border-radius: 8px;
      display: flex; align-items: center; justify-content: center;
      color: #fff; font-size: 16px;
    }
    .navbar-oc .nav-links {
      display: flex; align-items: center; gap: 4px; list-style: none;
    }
    .navbar-oc .nav-links a {
      font-size: 14px; font-weight: 500; color: var(--muted);
      padding: 8px 14px; border-radius: 8px;
      transition: all .2s;
    }
    .navbar-oc .nav-links a:hover { color: var(--dark); background: var(--bg); }
    .btn-login {
      background: var(--primary); color: #fff !important;
      padding: 9px 22px !important; border-radius: 8px !important;
      font-weight: 600 !important; font-size: 13px !important;
      box-shadow: 0 2px 10px rgba(37,99,235,.3);
      transition: all .2s !important;
    }
    .btn-login:hover { background: var(--primary-dark) !important; transform: translateY(-1px); }

    /* HERO */
    .hero {
      background: linear-gradient(135deg, var(--dark) 0%, var(--dark2) 60%, #1a2744 100%);
      padding: 100px 0 80px;
      position: relative;
      overflow: hidden;
    }
    .hero::before {
      content: '';
      position: absolute; inset: 0;
      background: radial-gradient(ellipse 80% 60% at 70% 50%, rgba(37,99,235,.18) 0%, transparent 70%);
    }
    .hero-grid {
      position: absolute; inset: 0;
      background-image: linear-gradient(rgba(255,255,255,.03) 1px, transparent 1px),
                        linear-gradient(90deg, rgba(255,255,255,.03) 1px, transparent 1px);
      background-size: 40px 40px;
    }
    .hero-badge {
      display: inline-flex; align-items: center; gap: 8px;
      background: rgba(37,99,235,.2);
      border: 1px solid rgba(96,165,250,.3);
      color: var(--accent);
      padding: 6px 16px;
      border-radius: 99px;
      font-size: 12px; font-weight: 600;
      margin-bottom: 24px;
    }
    .hero h1 {
      font-size: clamp(36px, 5vw, 62px);
      font-weight: 900;
      color: #fff;
      line-height: 1.1;
      margin-bottom: 20px;
    }
    .hero h1 span { color: var(--accent); }
    .hero p.sub {
      font-size: 18px; color: rgba(255,255,255,.65);
      max-width: 540px; line-height: 1.7; margin-bottom: 36px;
    }
    .hero-btns { display: flex; gap: 12px; flex-wrap: wrap; }
    .hero-btn-primary {
      background: var(--primary);
      color: #fff; font-weight: 700; font-size: 14px;
      padding: 13px 28px; border-radius: 10px; border: none; cursor: pointer;
      display: inline-flex; align-items: center; gap: 8px;
      box-shadow: 0 4px 20px rgba(37,99,235,.5);
      transition: all .2s;
    }
    .hero-btn-primary:hover { background: var(--primary-dark); transform: translateY(-2px); }
    .hero-btn-outline {
      background: rgba(255,255,255,.08);
      border: 1.5px solid rgba(255,255,255,.25);
      color: #fff; font-weight: 600; font-size: 14px;
      padding: 13px 28px; border-radius: 10px; cursor: pointer;
      display: inline-flex; align-items: center; gap: 8px;
      transition: all .2s;
    }
    .hero-btn-outline:hover { background: rgba(255,255,255,.15); }
    .hero-visual {
      position: relative;
    }
    .hero-card {
      background: rgba(255,255,255,.07);
      border: 1px solid rgba(255,255,255,.12);
      backdrop-filter: blur(20px);
      border-radius: 20px;
      padding: 24px;
      color: #fff;
    }
    .hero-card .stat-row {
      display: grid; grid-template-columns: 1fr 1fr;
      gap: 12px; margin-top: 16px;
    }
    .hero-card .stat-item {
      background: rgba(255,255,255,.05);
      border: 1px solid rgba(255,255,255,.08);
      border-radius: 12px;
      padding: 16px;
      text-align: center;
    }
    .hero-card .stat-item .val {
      font-size: 26px; font-weight: 800; color: var(--accent);
    }
    .hero-card .stat-item .lbl {
      font-size: 11px; color: rgba(255,255,255,.5); margin-top: 2px;
    }

    /* STATS SECTION */
    .stats-section {
      background: var(--white);
      padding: 60px 0;
      border-bottom: 1px solid var(--border);
    }
    .stat-card-lp {
      text-align: center; padding: 30px 20px;
    }
    .stat-card-lp .num {
      font-size: 42px; font-weight: 900; color: var(--primary);
      line-height: 1;
    }
    .stat-card-lp .label {
      font-size: 14px; color: var(--muted); font-weight: 500; margin-top: 6px;
    }
    .stat-divider {
      width: 1px; height: 60px; background: var(--border);
      align-self: center;
    }

    /* SECTIONS */
    section { padding: 80px 0; }
    .section-badge {
      display: inline-block;
      background: var(--primary); color: #fff;
      font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
      padding: 5px 14px; border-radius: 99px; margin-bottom: 14px;
    }
    .section-title {
      font-size: clamp(26px, 3.5vw, 38px);
      font-weight: 800; color: var(--dark); line-height: 1.2; margin-bottom: 14px;
    }
    .section-sub {
      font-size: 16px; color: var(--muted); max-width: 520px; line-height: 1.7;
    }

    /* ORG CARDS */
    .org-card-lp {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 28px 24px;
      transition: all .25s;
      height: 100%;
    }
    .org-card-lp:hover {
      transform: translateY(-5px);
      box-shadow: 0 20px 60px rgba(15,23,42,.12);
      border-color: var(--primary);
    }
    .org-card-lp .org-icon {
      width: 56px; height: 56px;
      border-radius: 14px;
      display: flex; align-items: center; justify-content: center;
      font-size: 24px; margin-bottom: 16px;
    }
    .org-card-lp .org-name {
      font-size: 15px; font-weight: 700; margin-bottom: 6px;
    }
    .org-card-lp .org-cat {
      font-size: 11px; font-weight: 600;
      padding: 3px 10px; border-radius: 99px;
      background: var(--bg); color: var(--muted);
      display: inline-block; margin-bottom: 10px;
    }
    .org-card-lp .org-desc {
      font-size: 13px; color: var(--muted); line-height: 1.6;
      display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
    }
    .org-card-lp .org-footer {
      margin-top: 16px; padding-top: 14px;
      border-top: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
    }
    .org-card-lp .org-footer .anggota {
      font-size: 12px; color: var(--muted);
    }

    /* KEG CARDS */
    .keg-card-lp {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 20px;
      overflow: hidden;
      transition: all .25s;
      height: 100%;
    }
    .keg-card-lp:hover {
      transform: translateY(-4px);
      box-shadow: 0 16px 50px rgba(15,23,42,.1);
    }
    .keg-card-lp .keg-header {
      height: 140px;
      background: linear-gradient(135deg, var(--primary), var(--accent));
      display: flex; align-items: center; justify-content: center;
      font-size: 52px; color: rgba(255,255,255,.4);
      position: relative;
    }
    .keg-card-lp .keg-body { padding: 20px; }
    .keg-card-lp .keg-org {
      font-size: 11px; font-weight: 700;
      color: var(--primary); text-transform: uppercase; letter-spacing: .04em;
      margin-bottom: 6px;
    }
    .keg-card-lp .keg-title {
      font-size: 15px; font-weight: 700; margin-bottom: 10px; color: var(--dark);
    }
    .keg-card-lp .keg-meta {
      font-size: 12.5px; color: var(--muted);
      display: flex; align-items: center; gap: 6px; margin-bottom: 5px;
    }

    /* FOOTER */
    footer {
      background: var(--dark);
      color: rgba(255,255,255,.7);
      padding: 64px 0 32px;
    }
    footer .footer-brand {
      display: flex; align-items: center; gap: 10px; margin-bottom: 14px;
    }
    footer .footer-brand .icon {
      width: 40px; height: 40px; background: var(--primary);
      border-radius: 10px; display: flex; align-items: center; justify-content: center;
      color: #fff; font-size: 18px;
    }
    footer .footer-brand .name {
      font-size: 17px; font-weight: 800; color: #fff;
    }
    footer h6 {
      color: #fff; font-weight: 700; font-size: 13px;
      margin-bottom: 16px; letter-spacing: .02em;
    }
    footer ul { list-style: none; padding: 0; }
    footer ul li { margin-bottom: 9px; }
    footer ul li a { font-size: 13px; color: rgba(255,255,255,.55); transition: color .2s; }
    footer ul li a:hover { color: #fff; }
    footer .footer-bottom {
      border-top: 1px solid rgba(255,255,255,.08);
      padding-top: 24px; margin-top: 48px;
      display: flex; align-items: center; justify-content: space-between;
      flex-wrap: wrap; gap: 12px;
    }
    footer .footer-bottom p { font-size: 13px; margin: 0; }
  </style>
</head>
<body>

<!-- ── NAVBAR ── -->
<nav class="navbar-oc">
  <div class="container">
    <div class="d-flex align-items-center justify-content-between">
      <a href="index.php" class="brand">
        <div class="brand-icon"><i class="fas fa-graduation-cap"></i></div>
        ORMAWA CENTER
      </a>

      <!-- Desktop nav -->
      <ul class="nav-links d-none d-md-flex">
        <li><a href="#beranda">Beranda</a></li>
        <li><a href="#organisasi">Organisasi</a></li>
        <li><a href="#kegiatan">Kegiatan</a></li>
        <li><a href="#tentang">Tentang</a></li>
        <li><a href="login.php" class="btn-login">
          <i class="fas fa-sign-in-alt me-1"></i> Login
        </a></li>
      </ul>

      <!-- Mobile toggle -->
      <button class="btn btn-sm border-0 d-md-none" data-bs-toggle="collapse" data-bs-target="#mobileNav">
        <i class="fas fa-bars" style="font-size:18px"></i>
      </button>
    </div>

    <!-- Mobile nav -->
    <div class="collapse d-md-none mt-3" id="mobileNav">
      <ul class="nav flex-column gap-1 pb-2">
        <li><a href="#beranda" class="nav-link py-2 px-3 rounded">Beranda</a></li>
        <li><a href="#organisasi" class="nav-link py-2 px-3 rounded">Organisasi</a></li>
        <li><a href="#kegiatan" class="nav-link py-2 px-3 rounded">Kegiatan</a></li>
        <li><a href="#tentang" class="nav-link py-2 px-3 rounded">Tentang</a></li>
        <li><a href="login.php" class="btn btn-primary w-100 mt-2">Login</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- ── HERO ── -->
<section class="hero" id="beranda">
  <div class="hero-grid"></div>
  <div class="container position-relative">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
        <div class="hero-badge">
          <i class="fas fa-circle-dot" style="font-size:8px"></i>
          Portal Resmi Organisasi Mahasiswa Kampus
        </div>
        <h1>ORMAWA<br><span>CENTER</span></h1>
        <p class="sub">Pusat Informasi dan Manajemen Organisasi Mahasiswa Kampus. Satu portal untuk semua organisasi, kegiatan, dan pengumuman.</p>
        <div class="hero-btns">
          <a href="#organisasi" class="hero-btn-primary">
            <i class="fas fa-building"></i> Jelajahi Organisasi
          </a>
          <a href="login.php" class="hero-btn-outline">
            <i class="fas fa-sign-in-alt"></i> Login Portal
          </a>
        </div>
      </div>
      <div class="col-lg-5 d-none d-lg-block">
        <div class="hero-card">
          <div class="d-flex align-items-center gap-3 mb-2">
            <div style="width:42px;height:42px;background:var(--primary);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff">
              <i class="fas fa-chart-line"></i>
            </div>
            <div>
              <div style="font-size:13px;font-weight:700;color:#fff">Statistik Kampus</div>
              <div style="font-size:11px;color:rgba(255,255,255,.45)">Update real-time</div>
            </div>
          </div>
          <div class="stat-row">
            <div class="stat-item">
              <div class="val"><?= $stat_org ?></div>
              <div class="lbl">Organisasi</div>
            </div>
            <div class="stat-item">
              <div class="val"><?= $stat_anggota ?></div>
              <div class="lbl">Anggota</div>
            </div>
            <div class="stat-item">
              <div class="val"><?= $stat_keg ?></div>
              <div class="lbl">Kegiatan</div>
            </div>
            <div class="stat-item">
              <div class="val"><?= $stat_pres ?></div>
              <div class="lbl">Prestasi</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── STATISTIK ── -->
<section class="stats-section">
  <div class="container">
    <div class="row g-0 align-items-center">
      <?php
      $stats = [
        ['num' => $stat_org,     'label' => 'Total Organisasi', 'icon' => 'fa-building'],
        ['num' => $stat_anggota, 'label' => 'Total Anggota',    'icon' => 'fa-users'],
        ['num' => $stat_keg,     'label' => 'Total Kegiatan',   'icon' => 'fa-calendar-alt'],
        ['num' => $stat_pres,    'label' => 'Total Prestasi',   'icon' => 'fa-trophy'],
      ];
      foreach ($stats as $i => $s): ?>
      <div class="col-6 col-md-3">
        <div class="stat-card-lp">
          <div class="num counter" data-target="<?= $s['num'] ?>"><?= $s['num'] ?></div>
          <div class="label"><i class="fas <?= $s['icon'] ?> me-1" style="color:var(--primary)"></i><?= $s['label'] ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── ORGANISASI ── -->
<section style="background:var(--bg)" id="organisasi">
  <div class="container">
    <div class="text-center mb-56">
      <span class="section-badge">Organisasi</span>
      <h2 class="section-title">Temukan Organisasimu</h2>
      <p class="section-sub mx-auto">Bergabunglah dengan organisasi yang sesuai dengan minat dan bakatmu untuk mengembangkan potensi terbaik.</p>
    </div>
    <div class="row g-4 mt-2">
      <?php
      $orgIdx = 0;
      while ($org = $organisasi->fetch_assoc()):
        $iconClass = $orgIcons[$org['kategori']] ?? 'fa-building';
        $bgColor   = $orgColors[$orgIdx % 6];
        $txtColor  = $orgTextColors[$orgIdx % 6];
        $orgIdx++;
        // Hitung anggota
        $orgId  = (int)$org['id'];
        $angg   = $conn->query("SELECT COUNT(*) AS c FROM anggota_organisasi WHERE organisasi_id=$orgId AND status='aktif'")->fetch_assoc()['c'];
      ?>
      <div class="col-sm-6 col-lg-4">
        <div class="org-card-lp">
          <div class="org-icon" style="background:<?= $bgColor ?>;color:<?= $txtColor ?>">
            <i class="fas <?= $iconClass ?>"></i>
          </div>
          <div class="org-name"><?= htmlspecialchars($org['nama']) ?></div>
          <span class="org-cat"><?= htmlspecialchars($org['kategori']) ?></span>
          <p class="org-desc"><?= htmlspecialchars($org['deskripsi'] ?? '') ?></p>
          <div class="org-footer">
            <span class="anggota"><i class="fas fa-users me-1"></i><?= $angg ?> Anggota Aktif</span>
            <span style="font-size:11px;font-weight:600;color:var(--primary)"><?= htmlspecialchars($org['singkatan'] ?? '') ?></span>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  </div>
</section>

<!-- ── KEGIATAN ── -->
<section id="kegiatan">
  <div class="container">
    <div class="row align-items-end mb-4">
      <div class="col">
        <span class="section-badge">Kegiatan</span>
        <h2 class="section-title mb-0">Kegiatan Terbaru</h2>
      </div>
      <div class="col-auto">
        <a href="login.php" class="btn btn-outline-primary btn-sm">
          Lihat Semua <i class="fas fa-arrow-right ms-1"></i>
        </a>
      </div>
    </div>
    <div class="row g-4">
      <?php while ($keg = $kegiatan->fetch_assoc()): ?>
      <div class="col-md-4">
        <div class="keg-card-lp">
          <div class="keg-header">
            <i class="fas fa-calendar-star"></i>
          </div>
          <div class="keg-body">
            <div class="keg-org"><?= htmlspecialchars($keg['singkatan'] ?? $keg['org_nama']) ?></div>
            <div class="keg-title"><?= htmlspecialchars($keg['judul']) ?></div>
            <div class="keg-meta"><i class="fas fa-calendar-alt" style="color:var(--primary)"></i><?= formatTanggal($keg['tanggal']) ?></div>
            <div class="keg-meta"><i class="fas fa-map-marker-alt" style="color:var(--primary)"></i><?= htmlspecialchars($keg['lokasi'] ?? '-') ?></div>
            <?php if ($keg['kuota']): ?>
            <div class="keg-meta"><i class="fas fa-users" style="color:var(--primary)"></i>Kuota: <?= $keg['kuota'] ?> orang</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  </div>
</section>

<!-- ── TENTANG ── -->
<section style="background:var(--dark)" id="tentang">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="section-badge">Tentang</span>
        <h2 class="section-title" style="color:#fff">Platform Terpadu<br>Ormawa Kampus</h2>
        <p style="color:rgba(255,255,255,.6);font-size:15px;line-height:1.8;margin-bottom:28px">
          ORMAWA CENTER adalah sistem informasi terpusat yang dirancang untuk memudahkan pengelolaan organisasi mahasiswa kampus. Dari HIMA, BEM, hingga UKM, semua terintegrasi dalam satu platform.
        </p>
        <div class="row g-3">
          <?php $features = [
            ['fas fa-shield-alt','Aman & Terpercaya','Data tersimpan aman dengan sistem autentikasi berlapis'],
            ['fas fa-mobile-alt','Responsif','Akses dari perangkat apapun kapan saja'],
            ['fas fa-chart-line','Laporan Real-time','Pantau perkembangan organisasi secara langsung'],
            ['fas fa-users','Multi Role','Akses berbeda untuk admin, pengurus, dan anggota'],
          ];
          foreach ($features as $f): ?>
          <div class="col-6">
            <div style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08);border-radius:14px;padding:18px">
              <i class="fas <?= $f[0] ?>" style="color:var(--accent);font-size:20px;margin-bottom:10px;display:block"></i>
              <div style="font-size:13px;font-weight:700;color:#fff;margin-bottom:4px"><?= $f[1] ?></div>
              <div style="font-size:12px;color:rgba(255,255,255,.45);line-height:1.5"><?= $f[2] ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-lg-6 d-none d-lg-block">
        <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:24px;padding:32px">
          <div style="font-size:13px;font-weight:600;color:rgba(255,255,255,.5);margin-bottom:20px;text-transform:uppercase;letter-spacing:.06em">Akses Role Sistem</div>
          <?php $roles = [
            ['fas fa-crown','#F59E0B','Super Admin','Kelola seluruh sistem, organisasi, dan pengguna'],
            ['fas fa-user-tie','#60A5FA','Admin Organisasi','Kelola anggota, kegiatan, dan pengumuman organisasi'],
            ['fas fa-user-graduate','#34D399','Anggota','Lihat kegiatan, daftar, dan kelola profil pribadi'],
          ];
          foreach ($roles as $r): ?>
          <div style="display:flex;align-items:flex-start;gap:14px;padding:14px;border-radius:12px;margin-bottom:10px;background:rgba(255,255,255,.04)">
            <div style="width:40px;height:40px;border-radius:10px;background:rgba(<?= implode(',', sscanf(ltrim($r[1],'#'), '%02x%02x%02x') ?? []) ?>,.15);display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i class="fas <?= $r[0] ?>" style="color:<?= $r[1] ?>;font-size:16px"></i>
            </div>
            <div>
              <div style="font-size:13px;font-weight:700;color:#fff"><?= $r[2] ?></div>
              <div style="font-size:12px;color:rgba(255,255,255,.45);margin-top:3px"><?= $r[3] ?></div>
            </div>
          </div>
          <?php endforeach; ?>
          <a href="login.php" style="display:flex;align-items:center;justify-content:center;gap:8px;background:var(--primary);color:#fff;font-weight:700;font-size:14px;padding:13px;border-radius:12px;margin-top:16px;transition:all .2s"
             onmouseover="this.style.background='#1D4ED8'" onmouseout="this.style.background='#2563EB'">
            <i class="fas fa-sign-in-alt"></i> Masuk ke Portal
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── FOOTER ── -->
<footer>
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="footer-brand">
          <div class="icon"><i class="fas fa-graduation-cap"></i></div>
          <div class="name">ORMAWA CENTER</div>
        </div>
        <p style="font-size:13px;line-height:1.8;max-width:300px">
          Sistem Informasi Organisasi Mahasiswa Kampus — platform terpadu untuk pengelolaan ormawa yang modern dan profesional.
        </p>
        <div class="d-flex gap-2 mt-3">
          <?php foreach (['instagram','twitter','youtube','envelope'] as $s): ?>
          <a href="#" style="width:34px;height:34px;background:rgba(255,255,255,.08);border-radius:8px;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.5);font-size:14px;transition:all .2s"
             onmouseover="this.style.background='rgba(255,255,255,.15)';this.style.color='#fff'"
             onmouseout="this.style.background='rgba(255,255,255,.08)';this.style.color='rgba(255,255,255,.5)'">
            <i class="fab fa-<?= $s ?>"></i>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Navigasi</h6>
        <ul>
          <li><a href="#beranda">Beranda</a></li>
          <li><a href="#organisasi">Organisasi</a></li>
          <li><a href="#kegiatan">Kegiatan</a></li>
          <li><a href="#tentang">Tentang</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Organisasi</h6>
        <ul>
          <li><a href="#">HIMA Informatika</a></li>
          <li><a href="#">HIMA Sistem Informasi</a></li>
          <li><a href="#">BEM Fakultas</a></li>
          <li><a href="#">UKM Musik</a></li>
          <li><a href="#">UKM Futsal</a></li>
          <li><a href="#">UKM E-Sport</a></li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h6>Kontak</h6>
        <ul>
          <li><a href="#"><i class="fas fa-envelope me-2"></i>ormawa@kampus.ac.id</a></li>
          <li><a href="#"><i class="fas fa-phone me-2"></i>+62 21 1234 5678</a></li>
          <li><a href="#"><i class="fas fa-map-marker-alt me-2"></i>Kampus UBSI Lt. 3 Ruang 305</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> ORMAWA CENTER. Hak cipta dilindungi.</p>
      <p>Dikembangkan untuk Tugas Akhir Sistem Informasi</p>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const target = document.querySelector(a.getAttribute('href'));
    if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  });
});
</script>
</body>
</html>
