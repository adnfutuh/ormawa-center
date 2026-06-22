<?php
$id = $_SESSION['id']; // ← ID dari tabel anggota
$sql = "SELECT * FROM anggota WHERE id = $id";
$result = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($result);
?>

<h2>Selamat Datang, <?= htmlspecialchars($data['nama']); ?>!</h2>
<p>Anda berhasil login ke sistem Ormawa.</p>