<?php
// koneksi/logout.php
include 'koneksi.php';
logAktivitas($conn, 'Logout', 'User ' . ($_SESSION['nama'] ?? '') . ' logout');
session_destroy();
redirect('/ormawa_center/login.php');