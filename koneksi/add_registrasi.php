<?php
include('koneksi.php');

$nim       = $_POST['nim'];
$nama      = $_POST['nama'];
$jeniskel  = $_POST['jeniskel'];
$kelas     = $_POST['kelas'];
$prodi     = $_POST['prodi'];
$notelp    = $_POST['notelp'];
$alamat    = $_POST['alamat'];
$email     = $_POST['email'];

$password = password_hash($_POST['password'], PASSWORD_DEFAULT);

// ======================
// CEK EMAIL
// ======================
$cek = $conn->prepare("SELECT id FROM users WHERE email = ?");
$cek->bind_param("s", $email);
$cek->execute();
$cek->store_result();

if ($cek->num_rows > 0) {
    echo "<script>
        alert('Email sudah digunakan');
        window.history.back();
    </script>";
    exit;
}

// ======================
// INSERT USERS
// ======================
$sqlUser = "
INSERT INTO users
(
    nama,
    email,
    password,
    role
)
VALUES
(
    ?, ?, ?, 'anggota'
)
";

$stmtUser = $conn->prepare($sqlUser);
$stmtUser->bind_param(
    "sss",
    $nama,
    $email,
    $password
);

if ($stmtUser->execute()) {

    $user_id = $conn->insert_id;

    // ======================
    // INSERT MAHASISWA
    // ======================
    $sqlMhs = "
    INSERT INTO mahasiswa
    (
        user_id,
        nim,
        nama,
        gender,
        notelp,
        kelas,
        prodi,
        alamat
    )
    VALUES
    (
        ?, ?, ?, ?, ?, ?, ?, ?
    )
    ";

    $stmtMhs = $conn->prepare($sqlMhs);

    $stmtMhs->bind_param(
        "isssssss",
        $user_id,
        $nim,
        $nama,
        $jeniskel,
        $notelp,
        $kelas,
        $prodi,
        $alamat
    );

    if ($stmtMhs->execute()) {

        echo "<script>
            alert('Registrasi berhasil');
            window.location='../login.php';
        </script>";

    } else {

        echo "Gagal simpan mahasiswa: " . $stmtMhs->error;

    }

} else {

    echo "Gagal simpan user: " . $stmtUser->error;

}

$conn->close();
?>