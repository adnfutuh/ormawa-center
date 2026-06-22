<?php
// koneksi/koneksi.php
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'ormawa_center');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset(DB_CHARSET);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Koneksi database gagal: ' . $conn->connect_error]));
}

// ── Helper: escape
function esc($conn, $val) {
    return $conn->real_escape_string(trim($val));
}

// ── Helper: redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// ── Helper: cek login
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        redirect('/ormawa_center/login.php');
    }
}

// ── Helper: cek role
function requireRole($roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], (array)$roles)) {
        redirect('/ormawa_center/403.php');
    }
}

// ── Helper: log aktivitas
function logAktivitas($conn, $aksi, $keterangan = '') {
    $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 'NULL';
    $ip = esc($conn, $_SERVER['REMOTE_ADDR'] ?? '');
    $aksi = esc($conn, $aksi);
    $keterangan = esc($conn, $keterangan);
    $conn->query("INSERT INTO aktivitas_log (user_id, aksi, keterangan, ip_address) 
                  VALUES ($user_id, '$aksi', '$keterangan', '$ip')");
}

// ── Helper: format tanggal Indonesia
function formatTanggal($date) {
    if (!$date) return '-';
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $d = explode('-', $date);
    return (int)$d[2] . ' ' . $bulan[(int)$d[1]] . ' ' . $d[0];
}

// ── Helper: badge status kegiatan
function badgeStatusKegiatan($status) {
    $map = [
        'upcoming'    => ['bg' => 'primary',   'label' => 'Akan Datang'],
        'ongoing'     => ['bg' => 'success',   'label' => 'Berlangsung'],
        'selesai'     => ['bg' => 'secondary', 'label' => 'Selesai'],
        'dibatalkan'  => ['bg' => 'danger',    'label' => 'Dibatalkan'],
    ];
    $s = $map[$status] ?? ['bg' => 'secondary', 'label' => ucfirst($status)];
    return "<span class=\"badge bg-{$s['bg']}\">{$s['label']}</span>";
}

// ── Helper: avatar placeholder
function avatarUrl($foto, $nama = 'U') {
    if ($foto && file_exists(__DIR__ . '/../uploads/foto/' . $foto)) {
        return '/ormawa_center/uploads/foto/' . $foto;
    }
    $initial = strtoupper(substr($nama, 0, 1));
    return 'https://ui-avatars.com/api/?name=' . urlencode($nama) . '&background=2563EB&color=fff&size=128';
}