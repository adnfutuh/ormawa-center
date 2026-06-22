<?php
// koneksi/ceklogin.php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/ormawa_center/login.php');
}

$email    = esc($conn, $_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    $_SESSION['login_error'] = 'Email dan password wajib diisi.';
    redirect('/ormawa_center/login.php');
}

$sql    = "SELECT * FROM users WHERE email = '$email' AND status = 'aktif' LIMIT 1";
$result = $conn->query($sql);

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['foto']    = $user['foto'];

        // Jika admin, ambil organisasi_id
        if ($user['role'] === 'admin') {
            $uid = (int)$user['id'];
            $ao  = $conn->query("SELECT organisasi_id FROM admin_organisasi WHERE user_id = $uid LIMIT 1");
            if ($ao && $ao->num_rows) {
                $_SESSION['organisasi_id'] = $ao->fetch_assoc()['organisasi_id'];
            }
        }

        // Jika anggota, ambil mahasiswa_id
        if ($user['role'] === 'anggota') {
            $uid = (int)$user['id'];
            $mhs = $conn->query("SELECT id FROM mahasiswa WHERE user_id = $uid LIMIT 1");
            if ($mhs && $mhs->num_rows) {
                $_SESSION['mahasiswa_id'] = $mhs->fetch_assoc()['id'];
            }
        }

        logAktivitas($conn, 'Login', 'User ' . $user['nama'] . ' login sebagai ' . $user['role']);

        switch ($user['role']) {
            case 'super_admin': redirect('/ormawa_center/pages/super_admin/dashboard.php'); break;
            case 'admin':       redirect('/ormawa_center/pages/admin_org/dashboard.php');  break;
            default:            redirect('/ormawa_center/pages/anggota/dashboard.php');    break;
        }
    }
}

$_SESSION['login_error'] = 'Email atau password salah, atau akun tidak aktif.';
redirect('/ormawa_center/login.php');