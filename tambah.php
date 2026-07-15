<?php
session_start();
include 'config/config.php';

if (isset($_POST['simpan'])) {
    $nama = $_POST['nama'];
    $alamat = $_POST['alamat'];
    $no_tlpn = $_POST['no_tlpn'];

    if (empty($nama) || empty($alamat)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Isi semua field.'];
        header("Location: tambah.php");
        exit();
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO pelanggan(nama, alamat, no_tlpn) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $nama, $alamat, $no_tlpn);
        $ok = mysqli_stmt_execute($stmt);

        $_SESSION['flash'] = $ok
            ? ['type' => 'success', 'message' => 'Data pelanggan berhasil ditambahkan.']
            : ['type' => 'error', 'message' => 'Gagal menambahkan data: ' . mysqli_error($conn)];

        header("Location: pelanggan.php");
        exit();
    }
}

$pageTitle = 'Tambah Pelanggan';
include 'includes/header.php';
?>

<?php include 'includes/flash_modal.php'; ?>

<div class="box" style="margin-top: 100px;">
    <h2>Tambah Data Pelanggan</h2>
    <form method="POST">
        <input type="text" name="nama" placeholder="Nama" required>
        <input type="text" name="alamat" placeholder="Alamat" required>
        <input type="text" name="no_tlpn" placeholder="No Telepon">
        <button name="simpan"><i class="fa-solid fa-circle-check"></i> Simpan</button>
        <a href="pelanggan.php">Kembali</a>
    </form>
</div>

</body>
</html>