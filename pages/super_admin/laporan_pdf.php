<?php
// pages/super_admin/laporan_pdf.php
require_once '../../koneksi/koneksi.php';
requireRole('super_admin');

// Use FPDF from vendor
require_once '../../vendor/fpdf/fpdf.php';

$s_org  = $conn->query("SELECT COUNT(*) AS c FROM organisasi WHERE status='aktif'")->fetch_assoc()['c'];
$s_mhs  = $conn->query("SELECT COUNT(*) AS c FROM mahasiswa")->fetch_assoc()['c'];
$s_keg  = $conn->query("SELECT COUNT(*) AS c FROM kegiatan")->fetch_assoc()['c'];
$s_pres = $conn->query("SELECT COUNT(*) AS c FROM prestasi")->fetch_assoc()['c'];

$orgs = $conn->query("
    SELECT o.nama, o.singkatan, o.kategori,
           COUNT(DISTINCT ao.mahasiswa_id) AS anggota,
           COUNT(DISTINCT k.id) AS kegiatan,
           COUNT(DISTINCT p.id) AS prestasi
    FROM organisasi o
    LEFT JOIN anggota_organisasi ao ON ao.organisasi_id=o.id AND ao.status='aktif'
    LEFT JOIN kegiatan k ON k.organisasi_id=o.id
    LEFT JOIN prestasi p ON p.organisasi_id=o.id
    GROUP BY o.id ORDER BY anggota DESC
");

class OrmawaReport extends FPDF {
    function Header() {
        $this->SetFont('Arial','B',16);
        $this->SetFillColor(37,99,235);
        $this->SetTextColor(255,255,255);
        $this->Rect(0,0,210,30,'F');
        $this->SetY(8);
        $this->Cell(0,8,'ORMAWA CENTER',0,1,'C');
        $this->SetFont('Arial','',10);
        $this->Cell(0,6,'Laporan Rekap Organisasi Mahasiswa',0,1,'C');
        $this->SetTextColor(0,0,0);
        $this->Ln(5);
    }
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->SetTextColor(150,150,150);
        $this->Cell(0,10,'Dicetak: '.date('d/m/Y H:i').' | Halaman '.$this->PageNo().'/{nb}',0,0,'C');
    }
    function SectionTitle($title) {
        $this->SetFont('Arial','B',11);
        $this->SetFillColor(241,245,249);
        $this->SetTextColor(15,23,42);
        $this->Cell(0,8,' '.$title,0,1,'L',true);
        $this->Ln(2);
    }
    function StatCard($label, $value) {
        $this->SetFont('Arial','B',18);
        $this->SetTextColor(37,99,235);
        $this->Cell(44,10,$value,1,0,'C');
        $this->SetFont('Arial','',9);
        $this->SetTextColor(100,116,139);
        $this->Cell(1,10,'',0,0);
        $this->SetFont('Arial','',9);
        $this->SetTextColor(15,23,42);
    }
}

$pdf = new OrmawaReport('P','mm','A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 20);

// Summary
$pdf->SectionTitle('Ringkasan Data');
$pdf->SetFont('Arial','B',10);
$pdf->SetFillColor(37,99,235);
$pdf->SetTextColor(255,255,255);

$headers = ['Total Organisasi','Total Mahasiswa','Total Kegiatan','Total Prestasi'];
$values  = [$s_org, $s_mhs, $s_keg, $s_pres];
foreach ($headers as $i => $h) {
    $pdf->SetFillColor(37,99,235);
    $pdf->SetTextColor(255,255,255);
    $pdf->SetFont('Arial','B',14);
    $pdf->Cell(44,10,$values[$i],1,0,'C',true);
    if ($i < 3) $pdf->Cell(2,10,'',0,0);
}
$pdf->Ln(11);
$pdf->SetFont('Arial','',9);
$pdf->SetTextColor(100,116,139);
foreach ($headers as $i => $h) {
    $pdf->Cell(44,6,$h,0,0,'C');
    if ($i < 3) $pdf->Cell(2,6,'',0,0);
}
$pdf->Ln(10);

// Table
$pdf->SectionTitle('Rekap Per Organisasi');
$pdf->SetFont('Arial','B',9);
$pdf->SetFillColor(15,23,42);
$pdf->SetTextColor(255,255,255);
$pdf->Cell(8,8,'No',1,0,'C',true);
$pdf->Cell(60,8,'Nama Organisasi',1,0,'C',true);
$pdf->Cell(22,8,'Singkatan',1,0,'C',true);
$pdf->Cell(25,8,'Kategori',1,0,'C',true);
$pdf->Cell(25,8,'Anggota',1,0,'C',true);
$pdf->Cell(25,8,'Kegiatan',1,0,'C',true);
$pdf->Cell(25,8,'Prestasi',1,1,'C',true);

$pdf->SetFont('Arial','',9);
$pdf->SetTextColor(15,23,42);
$no = 1;
while ($row = $orgs->fetch_assoc()) {
    $fill = ($no % 2 == 0);
    $pdf->SetFillColor(248,250,252);
    $pdf->Cell(8,7,$no,1,0,'C',$fill);
    $pdf->Cell(60,7,$row['nama'],1,0,'L',$fill);
    $pdf->Cell(22,7,$row['singkatan'],1,0,'C',$fill);
    $pdf->Cell(25,7,$row['kategori'],1,0,'C',$fill);
    $pdf->Cell(25,7,$row['anggota'],1,0,'C',$fill);
    $pdf->Cell(25,7,$row['kegiatan'],1,0,'C',$fill);
    $pdf->Cell(25,7,$row['prestasi'],1,1,'C',$fill);
    $no++;
}

$pdf->Ln(5);
$pdf->SetFont('Arial','I',9);
$pdf->SetTextColor(100,116,139);
$pdf->Cell(0,6,'Laporan dibuat secara otomatis oleh sistem ORMAWA CENTER pada '.date('d F Y'),0,1,'C');

$pdf->Output('I','Laporan_Ormawa_'.date('Ymd').'.pdf');
