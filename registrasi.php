<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registrasi - ORMAWA CENTER</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>

:root{
    --primary:#2563EB;
    --primary-dark:#1D4ED8;
    --accent:#60A5FA;
    --dark:#0F172A;
    --border:#E2E8F0;
    --bg:#F8FAFC;
}

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Poppins',sans-serif;
    background:var(--bg);
    min-height:100vh;
    display:flex;
}

.left-side{
    flex:1;
    background:linear-gradient(
        135deg,
        #0F172A 0%,
        #1E293B 50%,
        #2563EB 100%
    );
    color:white;
    padding:60px;
    display:flex;
    flex-direction:column;
    justify-content:center;
}

.left-side h1{
    font-size:48px;
    font-weight:800;
    line-height:1.2;
    margin-bottom:20px;
}

.left-side p{
    font-size:15px;
    opacity:.8;
    max-width:450px;
}

.feature{
    margin-top:40px;
}

.feature-item{
    display:flex;
    align-items:center;
    gap:12px;
    margin-bottom:18px;
}

.feature-item i{
    width:40px;
    height:40px;
    background:rgba(255,255,255,.1);
    border-radius:10px;
    display:flex;
    align-items:center;
    justify-content:center;
}

.right-side{
    width:600px;
    background:white;
    overflow-y:auto;
    padding:40px;
}

.form-title{
    font-size:30px;
    font-weight:700;
    color:var(--dark);
}

.form-subtitle{
    color:#64748B;
    margin-bottom:30px;
}

.form-label{
    font-weight:600;
    margin-bottom:8px;
}

.form-control,
.form-select{
    height:52px;
    border-radius:12px;
    border:1.5px solid var(--border);
}

.form-control:focus,
.form-select:focus{
    border-color:var(--primary);
    box-shadow:0 0 0 4px rgba(37,99,235,.1);
}

textarea.form-control{
    height:100px;
    padding-top:15px;
}

.gender-box{
    display:flex;
    gap:15px;
}

.gender-item{
    flex:1;
    border:1.5px solid var(--border);
    border-radius:12px;
    padding:14px;
}

.btn-register{
    width:100%;
    height:54px;
    border:none;
    border-radius:12px;
    background:var(--primary);
    color:white;
    font-weight:700;
    margin-top:10px;
    transition:.3s;
}

.btn-register:hover{
    background:var(--primary-dark);
}

.login-link{
    text-align:center;
    margin-top:20px;
}

.login-link a{
    text-decoration:none;
    font-weight:600;
}

@media(max-width:992px){

    .left-side{
        display:none;
    }

    .right-side{
        width:100%;
    }

}

</style>
</head>
<body>

<!-- LEFT -->

<div class="left-side">

    <h1>
        Bergabung Dengan<br>
        ORMAWA CENTER
    </h1>

    <p>
        Platform digital untuk mengelola organisasi mahasiswa,
        kegiatan kampus, anggota organisasi dan berbagai aktivitas kemahasiswaan.
    </p>

    <div class="feature">

        <div class="feature-item">
            <i class="fas fa-users"></i>
            <span>Manajemen Anggota Organisasi</span>
        </div>

        <div class="feature-item">
            <i class="fas fa-calendar-alt"></i>
            <span>Pendaftaran Kegiatan Online</span>
        </div>

        <div class="feature-item">
            <i class="fas fa-id-card"></i>
            <span>Kartu Anggota Digital</span>
        </div>

        <div class="feature-item">
            <i class="fas fa-bullhorn"></i>
            <span>Informasi & Pengumuman Organisasi</span>
        </div>

    </div>

</div>

<!-- RIGHT -->

<div class="right-side">

    <h2 class="form-title">Registrasi Anggota</h2>

    <p class="form-subtitle">
        Lengkapi data diri untuk bergabung dengan organisasi kampus.
    </p>

    <form action="koneksi/add_registrasi.php" method="POST">

        <div class="row">

            <div class="col-md-6 mb-3">
                <label class="form-label">NIM</label>
                <input type="text"
                       name="nim"
                       class="form-control"
                       required>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text"
                       name="nama"
                       class="form-control"
                       required>
            </div>

        </div>

        <div class="mb-3">

            <label class="form-label">Jenis Kelamin</label>

            <div class="gender-box">

                <label class="gender-item">
                    <input type="radio"
                           name="jeniskel"
                           value="Laki-laki"
                           required>
                    Laki-Laki
                </label>

                <label class="gender-item">
                    <input type="radio"
                           name="jeniskel"
                           value="Perempuan">
                    Perempuan
                </label>

            </div>

        </div>

        <div class="row">

           <div class="col-md-6 mb-3">
    <label class="form-label">Kelas</label>
    <input type="text"
           name="kelas"
           class="form-control"
           required>
</div>

<div class="col-md-6 mb-3">
    <label class="form-label">Program Studi</label>
    <select name="prodi" class="form-select" required>
        <option value="">Pilih Program Studi</option>
        <option value="Teknik Informatika">Teknik Informatika</option>
        <option value="Sistem Informasi">Sistem Informasi</option>
        <option value="Manajemen Informatika">Manajemen Informatika</option>
        <option value="Teknik Komputer">Teknik Komputer</option>
    </select>
</div>

        </div>

        <div class="mb-3">
            <label class="form-label">Nomor Telepon</label>
            <input type="text"
                   name="notelp"
                   class="form-control"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">Alamat</label>
            <textarea
                name="alamat"
                class="form-control"
                required></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email"
                   name="email"
                   class="form-control"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password"
                   name="password"
                   class="form-control"
                   required>
        </div>

        <button type="submit" class="btn-register">
            <i class="fas fa-user-plus me-2"></i>
            Daftar Sekarang
        </button>

    </form>

    <div class="login-link">
        Sudah punya akun?
        <a href="login.php">
            Login di sini
        </a>
    </div>

</div>

</body>
</html>

