<?php
// login.php
require_once 'koneksi/koneksi.php';
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'super_admin': redirect('/ormawa_center/pages/super_admin/dashboard.php'); break;
        case 'admin':       redirect('/ormawa_center/pages/admin_org/dashboard.php');  break;
        default:            redirect('/ormawa_center/pages/anggota/dashboard.php');    break;
    }
}
$error = $_SESSION['login_error'] ?? null;
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — ORMAWA CENTER</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary:#2563EB; --primary-dark:#1D4ED8; --accent:#60A5FA;
      --dark:#0F172A; --border:#E2E8F0; --bg:#F8FAFC;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Poppins', sans-serif;
      min-height: 100vh;
      display: flex;
      background: var(--bg);
    }
    .login-left {
      flex: 1;
      background: linear-gradient(135deg, var(--dark) 0%, #1a2744 60%, var(--dark) 100%);
      display: flex; flex-direction: column;
      justify-content: center; padding: 60px;
      position: relative; overflow: hidden;
    }
    .login-left::before {
      content: '';
      position: absolute; inset: 0;
      background: radial-gradient(ellipse 80% 60% at 60% 40%, rgba(37,99,235,.2) 0%, transparent 70%);
    }
    .login-left .grid-bg {
      position: absolute; inset: 0;
      background-image: linear-gradient(rgba(255,255,255,.03) 1px, transparent 1px),
                        linear-gradient(90deg, rgba(255,255,255,.03) 1px, transparent 1px);
      background-size: 40px 40px;
    }
    .login-left-content { position: relative; z-index: 1; }
    .login-left .brand {
      display: flex; align-items: center; gap: 12px; margin-bottom: 48px;
    }
    .login-left .brand-icon {
      width: 44px; height: 44px; background: var(--primary);
      border-radius: 10px; display: flex; align-items: center; justify-content: center;
      color: #fff; font-size: 20px;
    }
    .login-left .brand-name {
      font-size: 18px; font-weight: 800; color: #fff;
    }
    .login-left h1 {
      font-size: 40px; font-weight: 900; color: #fff; line-height: 1.1; margin-bottom: 16px;
    }
    .login-left h1 span { color: var(--accent); }
    .login-left p {
      font-size: 15px; color: rgba(255,255,255,.55); max-width: 360px; line-height: 1.7;
    }
    .features-list { margin-top: 36px; display: flex; flex-direction: column; gap: 14px; }
    .feature-item {
      display: flex; align-items: center; gap: 12px;
      font-size: 13.5px; color: rgba(255,255,255,.7);
    }
    .feature-item .fi-icon {
      width: 32px; height: 32px; border-radius: 8px;
      background: rgba(37,99,235,.25); border: 1px solid rgba(96,165,250,.2);
      display: flex; align-items: center; justify-content: center;
      color: var(--accent); font-size: 14px; flex-shrink: 0;
    }

    .login-right {
      width: 480px;
      flex-shrink: 0;
      background: #fff;
      display: flex; flex-direction: column; justify-content: center;
      padding: 60px 48px;
    }
    .login-right .back-link {
      font-size: 13px; color: #64748B; margin-bottom: 36px;
      display: inline-flex; align-items: center; gap: 6px;
      transition: color .2s;
    }
    .login-right .back-link:hover { color: var(--primary); }
    .login-right h2 {
      font-size: 26px; font-weight: 800; color: var(--dark); margin-bottom: 6px;
    }
    .login-right .subtitle {
      font-size: 14px; color: #64748B; margin-bottom: 32px;
    }
    .form-group { margin-bottom: 18px; }
    .form-label {
      font-size: 13px; font-weight: 600; color: var(--dark); margin-bottom: 7px; display: block;
    }
    .input-wrap { position: relative; }
    .input-wrap .input-icon {
      position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
      color: #94A3B8; font-size: 15px;
    }
    .input-wrap input {
      width: 100%;
      font-family: 'Poppins', sans-serif;
      font-size: 14px;
      padding: 12px 14px 12px 42px;
      border: 1.5px solid var(--border);
      border-radius: 10px;
      color: var(--dark);
      outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    .input-wrap input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(37,99,235,.1);
    }
    .input-wrap .toggle-pw {
      position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
      color: #94A3B8; cursor: pointer; font-size: 14px; background: none; border: none;
      transition: color .2s;
    }
    .input-wrap .toggle-pw:hover { color: var(--primary); }
    .btn-submit {
      width: 100%;
      background: var(--primary); color: #fff;
      font-family: 'Poppins', sans-serif; font-size: 15px; font-weight: 700;
      padding: 13px; border-radius: 10px; border: none; cursor: pointer;
      box-shadow: 0 4px 16px rgba(37,99,235,.4);
      transition: all .2s; margin-top: 6px;
      display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .btn-submit:hover { background: var(--primary-dark); transform: translateY(-1px); box-shadow: 0 6px 24px rgba(37,99,235,.45); }
    .divider { display: flex; align-items: center; gap: 12px; margin: 22px 0; }
    .divider hr { flex: 1; border-color: var(--border); }
    .divider span { font-size: 12px; color: #94A3B8; }
    .demo-accounts { margin-top: 4px; }
    .demo-accounts p { font-size: 12px; font-weight: 600; color: #94A3B8; margin-bottom: 10px; text-transform: uppercase; letter-spacing: .05em; }
    .demo-btn {
      display: flex; align-items: center; gap: 10px;
      padding: 10px 14px; border: 1.5px solid var(--border);
      border-radius: 10px; cursor: pointer; width: 100%;
      background: none; transition: all .2s; margin-bottom: 8px;
      font-family: 'Poppins', sans-serif;
    }
    .demo-btn:hover { border-color: var(--primary); background: #EFF6FF; }
    .demo-btn .demo-icon {
      width: 32px; height: 32px; border-radius: 8px;
      display: flex; align-items: center; justify-content: center;
      font-size: 14px; flex-shrink: 0;
    }
    .demo-btn .demo-label { font-size: 13px; font-weight: 600; color: var(--dark); }
    .demo-btn .demo-email { font-size: 11.5px; color: #94A3B8; }
    .alert-error {
      background: #FEF2F2; border: 1px solid #FECACA;
      color: #DC2626; border-radius: 10px; padding: 12px 16px;
      font-size: 13px; font-weight: 500; margin-bottom: 18px;
      display: flex; align-items: center; gap: 8px;
    }

    @media (max-width: 991.98px) {
      .login-left { display: none; }
      .login-right { width: 100%; padding: 40px 24px; }
    }
  </style>
</head>
<body>

<!-- LEFT PANEL -->
<div class="login-left d-none d-lg-flex">
  <div class="grid-bg"></div>
  <div class="login-left-content">
    <div class="brand">
      <div class="brand-icon"><i class="fas fa-graduation-cap"></i></div>
      <div class="brand-name">ORMAWA CENTER</div>
    </div>
    <h1>Portal<br><span>Organisasi</span><br>Mahasiswa</h1>
    <p>Satu platform terpadu untuk mengelola dan memantau semua aktivitas organisasi mahasiswa kampus.</p>
    <div class="features-list">
      <div class="feature-item">
        <div class="fi-icon"><i class="fas fa-building"></i></div>
        Manajemen 6+ Organisasi Kampus
      </div>
      <div class="feature-item">
        <div class="fi-icon"><i class="fas fa-calendar-alt"></i></div>
        Pengelolaan Kegiatan & Pendaftaran
      </div>
      <div class="feature-item">
        <div class="fi-icon"><i class="fas fa-chart-bar"></i></div>
        Laporan & Statistik Real-time
      </div>
      <div class="feature-item">
        <div class="fi-icon"><i class="fas fa-shield-alt"></i></div>
        Sistem Multi-Role yang Aman
      </div>
    </div>
  </div>
</div>

<!-- RIGHT PANEL / FORM -->
<div class="login-right">
  <a href="index.php" class="back-link">
    <i class="fas fa-arrow-left"></i> Kembali ke Beranda
  </a>

  <h2>Selamat Datang 👋</h2>
  <p class="subtitle">Masuk ke portal ORMAWA CENTER menggunakan akun Anda.</p>

  <?php if ($error): ?>
  <div class="alert-error">
    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
  </div>
  <?php endif; ?>

  <form action="koneksi/ceklogin.php" method="POST">
    <div class="form-group">
      <label class="form-label">Email</label>
      <div class="input-wrap">
        <i class="fas fa-envelope input-icon"></i>
        <input type="email" name="email" placeholder="email@kampus.ac.id" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Password</label>
      <div class="input-wrap">
        <i class="fas fa-lock input-icon"></i>
        <input type="password" name="password" id="pwInput" placeholder="Masukkan password" required>
        <button type="button" class="toggle-pw" onclick="togglePw()">
          <i class="fas fa-eye" id="eyeIcon"></i>
        </button>
      </div>
    </div>
    <button type="submit" class="btn-submit">
      <i class="fas fa-sign-in-alt"></i> Masuk ke Portal
    </button>
  </form>
<div class="text-center mt-3">
  <p class="mb-0">
    Belum punya akun?
    <a href="./registrasi.php" class="text-primary fw-semibold">
      Daftar Sekarang
    </a>
  </p>
</div>
  <div class="divider">
    <hr><span>Demo Akun</span><hr>
  </div>

  <div class="demo-accounts">
    <p>Klik untuk mengisi form otomatis:</p>
    <button class="demo-btn" onclick="fillDemo('superadmin@ormawa.ac.id','password')">
      <div class="demo-icon" style="background:#FEF3C7;color:#D97706"><i class="fas fa-crown"></i></div>
      <div>
        <div class="demo-label">Super Admin</div>
        <div class="demo-email">superadmin@ormawa.ac.id</div>
      </div>
    </button>
    <button class="demo-btn" onclick="fillDemo('admin.himaif@ormawa.ac.id','password')">
      <div class="demo-icon" style="background:#DBEAFE;color:#2563EB"><i class="fas fa-user-tie"></i></div>
      <div>
        <div class="demo-label">Admin Organisasi</div>
        <div class="demo-email">admin.himaif@ormawa.ac.id</div>
      </div>
    </button>
    <button class="demo-btn" onclick="fillDemo('andreyestha@mhs.ac.id','password')">
      <div class="demo-icon" style="background:#DCFCE7;color:#16A34A"><i class="fas fa-user-graduate"></i></div>
      <div>
        <div class="demo-label">Anggota</div>
        <div class="demo-email">andreyestha@mhs.ac.id</div>
      </div>
    </button>
  </div>
</div>

<script>
function togglePw() {
  const inp = document.getElementById('pwInput');
  const ico = document.getElementById('eyeIcon');
  if (inp.type === 'password') {
    inp.type = 'text';
    ico.classList.replace('fa-eye', 'fa-eye-slash');
  } else {
    inp.type = 'password';
    ico.classList.replace('fa-eye-slash', 'fa-eye');
  }
}
function fillDemo(email, pw) {
  document.querySelector('input[name="email"]').value = email;
  document.getElementById('pwInput').value = pw;
}
</script>
</body>
</html>