<?php
// pages/admin_org/laporan_pdf.php
require_once '../../koneksi/koneksi.php';
requireRole('admin');

require_once '../../vendor/fpdf.php';

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT ao.*, o.nama AS org_nama, o.singkatan, o.kategori, o.email, o.instagram, o.logo, o.deskripsi, o.status
                        FROM admin_organisasi ao LEFT JOIN organisasi o ON o.id=ao.organisasi_id
                        WHERE ao.user_id=? LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$ao = $stmt->get_result()->fetch_assoc();
$stmt->close();
$org_id = (int)($ao['organisasi_id'] ?? 0);
if (!$org_id) { redirect('/ormawa_center/pages/admin_org/dashboard.php'); }

function statCount($conn, $sql, $org_id) {
    $st = $conn->prepare($sql);
    $st->bind_param('i', $org_id);
    $st->execute();
    $c = (int)($st->get_result()->fetch_assoc()['c'] ?? 0);
    $st->close();
    return $c;
}
$total_anggota     = statCount($conn, "SELECT COUNT(*) c FROM anggota_organisasi WHERE organisasi_id=?", $org_id);
$anggota_aktif     = statCount($conn, "SELECT COUNT(*) c FROM anggota_organisasi WHERE organisasi_id=? AND status='aktif'", $org_id);
$anggota_nonaktif  = statCount($conn, "SELECT COUNT(*) c FROM anggota_organisasi WHERE organisasi_id=? AND status='nonaktif'", $org_id);
$anggota_alumni    = statCount($conn, "SELECT COUNT(*) c FROM anggota_organisasi WHERE organisasi_id=? AND status='alumni'", $org_id);
$total_kegiatan    = statCount($conn, "SELECT COUNT(*) c FROM kegiatan WHERE organisasi_id=?", $org_id);
$keg_upcoming      = statCount($conn, "SELECT COUNT(*) c FROM kegiatan WHERE organisasi_id=? AND status='upcoming'", $org_id);
$keg_ongoing       = statCount($conn, "SELECT COUNT(*) c FROM kegiatan WHERE organisasi_id=? AND status='ongoing'", $org_id);
$keg_selesai       = statCount($conn, "SELECT COUNT(*) c FROM kegiatan WHERE organisasi_id=? AND status='selesai'", $org_id);
$total_pengumuman  = statCount($conn, "SELECT COUNT(*) c FROM pengumuman WHERE organisasi_id=?", $org_id);
$peng_pinned       = statCount($conn, "SELECT COUNT(*) c FROM pengumuman WHERE organisasi_id=? AND is_pinned=1", $org_id);
$total_prestasi    = statCount($conn, "SELECT COUNT(*) c FROM prestasi WHERE organisasi_id=?", $org_id);
$total_galeri      = statCount($conn, "SELECT COUNT(*) c FROM galeri WHERE organisasi_id=?", $org_id);

// Prestasi per tingkat
$presTingkat = ['Kampus'=>0,'Kota'=>0,'Provinsi'=>0,'Nasional'=>0,'Internasional'=>0];
$st = $conn->prepare("SELECT tingkat, COUNT(*) c FROM prestasi WHERE organisasi_id=? GROUP BY tingkat");
$st->bind_param('i', $org_id); $st->execute();
$res = $st->get_result();
while ($r = $res->fetch_assoc()) $presTingkat[$r['tingkat']] = (int)$r['c'];
$st->close();

// Kegiatan terbaru (10)
$st = $conn->prepare("SELECT judul, tanggal, lokasi, status FROM kegiatan WHERE organisasi_id=? ORDER BY tanggal DESC LIMIT 10");
$st->bind_param('i', $org_id); $st->execute();
$kegList = $st->get_result();

class OrgReport extends FPDF {
    public $orgName = '';
    public $orgKategori = '';
    function Header() {
        $this->SetFont('Arial','B',16);
        $this->SetFillColor(37,99,235);
        $this->SetTextColor(255,255,255);
        $this->Rect(0,0,210,30,'F');
        $this->SetY(8);
        $this->Cell(0,8,'ORMAWA CENTER',0,1,'C');
        $this->SetFont('Arial','',10);
        $this->Cell(0,6,'Laporan Organisasi: '.$this->cleanText($this->orgName),0,1,'C');
        $this->SetTextColor(0,0,0);
        $this->Ln(6);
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
        $this->Cell(0,8,'  '.$title,0,1,'L',true);
        $this->Ln(2);
    }
    function StatRow($items) {
        // items: array of [label, value]
        $cellW = 180 / count($items);
        // Values
        $this->SetFont('Arial','B',14);
        $this->SetFillColor(37,99,235);
        $this->SetTextColor(255,255,255);
        foreach ($items as $i => $it) {
            $this->Cell($cellW-2, 11, (string)$it[1], 1, 0, 'C', true);
            if ($i < count($items)-1) $this->Cell(2,11,'',0,0);
        }
        $this->Ln(11);
        // Labels
        $this->SetFont('Arial','',8);
        $this->SetTextColor(100,116,139);
        foreach ($items as $i => $it) {
            $this->Cell($cellW-2, 6, $this->cleanText($it[0]), 0, 0, 'C');
            if ($i < count($items)-1) $this->Cell(2,6,'',0,0);
        }
        $this->Ln(10);
    }
    function cleanText($t) {
        return iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', (string)$t);
    }
}

$pdf = new OrgReport('P','mm','A4');
$pdf->orgName = $ao['org_nama'] ?? '-';
$pdf->orgKategori = $ao['kategori'] ?? '';
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 20);

// Informasi Organisasi
$pdf->SectionTitle('Informasi Organisasi');
$pdf->SetFont('Arial','',10);
$pdf->SetTextColor(15,23,42);

$rows = [
    ['Nama Organisasi', $ao['org_nama']],
    ['Singkatan',       $ao['singkatan'] ?: '-'],
    ['Kategori',        $ao['kategori']],
    ['Status',          ucfirst($ao['status'])],
    ['Email',           $ao['email'] ?: '-'],
    ['Instagram',       $ao['instagram'] ?: '-'],
];
foreach ($rows as $r) {
    $pdf->SetFont('Arial','B',10);
    $pdf->Cell(45,7, $pdf->cleanText($r[0]).':', 0, 0);
    $pdf->SetFont('Arial','',10);
    $pdf->Cell(0,7, $pdf->cleanText($r[1]), 0, 1);
}
$pdf->Ln(4);

// Statistik Anggota
$pdf->SectionTitle('Statistik Anggota');
$pdf->StatRow([
    ['Total Anggota', $total_anggota],
    ['Aktif',         $anggota_aktif],
    ['Non-Aktif',     $anggota_nonaktif],
    ['Alumni',        $anggota_alumni],
]);

// Statistik Kegiatan
$pdf->SectionTitle('Statistik Kegiatan');
$pdf->StatRow([
    ['Total Kegiatan', $total_kegiatan],
    ['Akan Datang',    $keg_upcoming],
    ['Berlangsung',    $keg_ongoing],
    ['Selesai',        $keg_selesai],
]);

// Statistik Prestasi
$pdf->SectionTitle('Statistik Prestasi');
$pdf->StatRow([
    ['Total Prestasi', $total_prestasi],
    ['Kampus',         $presTingkat['Kampus']],
    ['Provinsi',       $presTingkat['Provinsi']],
    ['Nasional',       $presTingkat['Nasional']],
    ['Internasional',  $presTingkat['Internasional']],
]);

// Statistik Pengumuman & Galeri
$pdf->SectionTitle('Statistik Pengumuman & Galeri');
$pdf->StatRow([
    ['Total Pengumuman', $total_pengumuman],
    ['Pinned',           $peng_pinned],
    ['Total Foto Galeri',$total_galeri],
]);

// Daftar kegiatan terbaru
if ($kegList->num_rows > 0) {
    $pdf->SectionTitle('Daftar Kegiatan Terbaru');
    $pdf->SetFont('Arial','B',9);
    $pdf->SetFillColor(15,23,42);
    $pdf->SetTextColor(255,255,255);
    $pdf->Cell(8,8,'No',1,0,'C',true);
    $pdf->Cell(80,8,'Judul',1,0,'C',true);
    $pdf->Cell(28,8,'Tanggal',1,0,'C',true);
    $pdf->Cell(48,8,'Lokasi',1,0,'C',true);
    $pdf->Cell(26,8,'Status',1,1,'C',true);

    $pdf->SetFont('Arial','',9);
    $pdf->SetTextColor(15,23,42);
    $no = 1;
    while ($k = $kegList->fetch_assoc()) {
        $fill = ($no % 2 == 0);
        $pdf->SetFillColor(248,250,252);
        $pdf->Cell(8,7,$no,1,0,'C',$fill);
        $pdf->Cell(80,7, $pdf->cleanText(mb_strimwidth($k['judul'],0,45,'...')),1,0,'L',$fill);
        $pdf->Cell(28,7, date('d/m/Y', strtotime($k['tanggal'])),1,0,'C',$fill);
        $pdf->Cell(48,7, $pdf->cleanText(mb_strimwidth($k['lokasi'] ?? '-',0,28,'...')),1,0,'L',$fill);
        $pdf->Cell(26,7, ucfirst($k['status']),1,1,'C',$fill);
        $no++;
    }
}

$pdf->Ln(6);
$pdf->SetFont('Arial','I',9);
$pdf->SetTextColor(100,116,139);
$pdf->Cell(0,6, 'Laporan dibuat otomatis oleh sistem ORMAWA CENTER pada '.date('d F Y'), 0, 1, 'C');

$safe = preg_replace('/[^A-Za-z0-9_-]+/','_', $ao['org_nama'] ?? 'org');
$pdf->Output('I', 'Laporan_'.$safe.'_'.date('Ymd').'.pdf');

