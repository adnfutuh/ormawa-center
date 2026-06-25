<?php
require_once '../../koneksi/koneksi.php';
requireRole('anggota');

$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

$sql = "
SELECT
    m.nim,
    m.nama,
    m.foto,
    ao.jabatan,
    ao.periode,
    ao.status,
    o.nama AS organisasi,
    o.logo
FROM anggota_organisasi ao
JOIN mahasiswa m ON m.id = ao.mahasiswa_id
JOIN organisasi o ON o.id = ao.organisasi_id
WHERE ao.id = ?
LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Data tidak ditemukan");
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Kartu Anggota</title>

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',sans-serif;
}

body{
    background:#e2e8f0;
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    flex-direction:column;
}

.member-card{
    width:520px;
    height:300px;
    border-radius:28px;
    overflow:hidden;
    position:relative;

    background:linear-gradient(
        135deg,
        #0F172A 0%,
        #1D4ED8 55%,
        #7C3AED 100%
    );

    color:white;
    box-shadow:0 25px 60px rgba(0,0,0,.25);
}

.member-card::before{
    content:'';
    position:absolute;
    width:260px;
    height:260px;
    border-radius:50%;
    background:rgba(255,255,255,.08);
    top:-100px;
    right:-80px;
}

.member-card::after{
    content:'';
    position:absolute;
    width:180px;
    height:180px;
    border-radius:50%;
    background:rgba(255,255,255,.05);
    bottom:-80px;
    left:-80px;
}

.content{
    position:relative;
    z-index:2;
    padding:24px;
    height:100%;
}

.top{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
}

.org-info small{
    opacity:.8;
    letter-spacing:1px;
}

.org-name{
    font-size:18px;
    font-weight:700;
}

.logo{
    width:60px;
    height:60px;
    border-radius:16px;
    background:rgba(255,255,255,.15);
    backdrop-filter:blur(10px);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:24px;
}

.middle{
    display:flex;
    gap:18px;
    margin-top:30px;
    align-items:center;
}

.avatar{
    width:95px;
    height:95px;
    border-radius:50%;
    overflow:hidden;
    border:4px solid rgba(255,255,255,.25);
}

.avatar img{
    width:100%;
    height:100%;
    object-fit:cover;
}

.avatar-placeholder{
    width:100%;
    height:100%;
    background:white;
    color:#2563EB;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:40px;
}

.member-name{
    font-size:24px;
    font-weight:700;
}

.member-detail{
    font-size:13px;
    opacity:.9;
    margin-top:4px;
}

.bottom{
    position:absolute;
    left:24px;
    right:24px;
    bottom:24px;

    display:flex;
    justify-content:space-between;
    align-items:flex-end;
}

.status{
    background:rgba(255,255,255,.15);
    padding:6px 14px;
    border-radius:999px;
    font-size:12px;
    display:inline-block;
    margin-top:8px;
}

.card-id{
    margin-top:8px;
    font-size:11px;
    letter-spacing:2px;
    opacity:.8;
}

.qr{
    width:72px;
    height:72px;
    background:#fff;
    padding:6px;
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    box-shadow:0 4px 12px rgba(0,0,0,.15);
}

.qr img{
    width:100%;
    height:100%;
    object-fit:contain;
}

.btn-print{
    margin-top:20px;
    background:#2563EB;
    border:none;
    color:white;
    padding:12px 24px;
    border-radius:12px;
    cursor:pointer;
    font-weight:600;
}

@media print{

    body{
        background:white;
    }

    .btn-print{
        display:none;
    }

    .member-card{
        box-shadow:none;
    }

}

</style>
</head>

<body>

<div class="member-card">

    <div class="content">

        <div class="top">

            <div class="org-info">
                <small>ORMAWA CENTER</small>

                <div class="org-name">
                    <?= htmlspecialchars($data['organisasi']) ?>
                </div>
            </div>

            <?php if(!empty($data['logo'])): ?>

                <div class="logo">
                    <img
                        src="../../uploads/logo/<?= $data['logo'] ?>"
                        style="width:100%;height:100%;object-fit:contain;border-radius:16px">
                </div>

            <?php else: ?>

                <div class="logo">
                    <i class="fas fa-users"></i>
                </div>

            <?php endif; ?>

        </div>

        <div class="middle">

            <div class="avatar">

                <?php if(!empty($data['foto'])): ?>

                    <img src="../../uploads/foto/<?= $data['foto'] ?>">

                <?php else: ?>

                    <div class="avatar-placeholder">
                        <i class="fas fa-user"></i>
                    </div>

                <?php endif; ?>

            </div>

            <div>

                <div class="member-name">
                    <?= htmlspecialchars($data['nama']) ?>
                </div>

                <div class="member-detail">
                    NIM : <?= htmlspecialchars($data['nim']) ?>
                </div>

                <div class="member-detail">
                    Jabatan : <?= htmlspecialchars($data['jabatan']) ?>
                </div>

                <div class="member-detail">
                    Periode : <?= htmlspecialchars($data['periode']) ?>
                </div>

            </div>

        </div>

        <div class="bottom">

            <div>

                <div class="status">
                    <?= strtoupper($data['status']) ?>
                </div>

                <div class="card-id">
                    MEMBER #<?= str_pad($id,6,'0',STR_PAD_LEFT) ?>
                </div>

            </div>

            <div class="qr">

                <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=<?= urlencode($data['nim']) ?>">

            </div>

        </div>

    </div>

</div>

<button onclick="window.print()" class="btn-print">
    <i class="fas fa-print"></i>
    Cetak Kartu
</button>

</body>
</html>