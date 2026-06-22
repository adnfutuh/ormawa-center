<?php
require('../vendor/fpdf.php');
require('../koneksi/koneksi.php');

// Ambil data anggota dari session
$id = $_SESSION['id'];
$query = "SELECT * FROM anggota WHERE id = $id";
$result = mysqli_query($conn, $query);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    die("Data tidak ditemukan.");
}

// Buat PDF baru
$pdf = new FPDF('L', 'mm', array(85, 80)); // Ukuran kartu ID (landscape)
$pdf->AddPage();

// Border kartu
$pdf->SetDrawColor(0, 0, 0);
$pdf->Rect(2, 2, 81, 50, 'D');

// Logo
$pdf->Image('../img/logo.png', 3, 3, 10);

// Judul
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetXY(20, 5);
$pdf->Cell(60, 6, 'KARTU ANGGOTA ORMAWA', 0, 1, 'L');

// Garis bawah
$pdf->Line(5, 13, 80, 13);

// Isi data
$pdf->SetFont('Arial', '', 10);
$pdf->SetXY(10, 15);
$pdf->Cell(25, 5, 'NIM', 0, 0);
$pdf->Cell(2, 5, ':', 0, 0);
$pdf->Cell(50, 5, $data['nim'], 0, 1);

$pdf->Cell(25, 5, 'Nama', 0, 0);
$pdf->Cell(2, 5, ':', 0, 0);
$pdf->Cell(50, 5, $data['nama'], 0, 1);

$pdf->Cell(25, 5, 'Jenis Kelamin', 0, 0);
$pdf->Cell(2, 5, ':', 0, 0);
$pdf->Cell(50, 5, $data['gender'], 0, 1);

$pdf->Cell(25, 5, 'Kelas', 0, 0);
$pdf->Cell(2, 5, ':', 0, 0);
$pdf->Cell(50, 5, $data['kelas'], 0, 1);

$pdf->Cell(25, 5, 'Program Studi', 0, 0);
$pdf->Cell(2, 5, ':', 0, 0);
$pdf->Cell(50, 5, $data['prodi'], 0, 1);

// Tanggal cetak
$pdf->SetFont('Arial', 'I', 8);
$pdf->SetY(45);
$pdf->Cell(0, 5, 'Dicetak: ' . date('d-m-Y'), 0, 0, 'R');

// Output
$pdf->Output('I', 'kartu-anggota.pdf');