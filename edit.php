<?php
session_start();
include 'config/config.php';

$id = (int)$_GET['id'];

$stmt = mysqli_prepare($conn, "SELECT * FROM pelanggan WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($data);

if (isset($_POST['update'])) {
    $nama = $_POST['nama'];
    $alamat = $_POST['alamat'];
    $no_tlpn = $_POST['no_tlpn'];

    $updateStmt = mysqli_prepare($conn, "UPDATE pelanggan SET nama = ?, alamat = ?, no_tlpn = ? WHERE id = ?");
    mysqli_stmt_bind_param($updateStmt, "sssi", $nama, $alamat, $no_tlpn, $id);
    $ok = mysqli_stmt_execute($updateStmt);

    $_SESSION['flash'] = $ok
        ? ['type' => 'success', 'message' => 'Data pelanggan berhasil diperbarui.']
        : ['type' => 'error', 'message' => 'Gagal memperbarui data: ' . mysqli_error($conn)];

    header("Location: pelanggan.php");
    exit();
}

$pageTitle = 'Edit Pelanggan';
include 'includes/header.php';
?>

<div class="box" style="margin-top: 100px;">
    <h2>Edit Data</h2>
    <form method="POST">
        <input type="text" name="nama" value="<?= htmlspecialchars($row['nama']) ?>" required>
        <input type="text" name="alamat" value="<?= htmlspecialchars($row['alamat']) ?>" required>
        <input type="text" name="no_tlpn" value="<?= htmlspecialchars($row['no_tlpn']) ?>">
        <button name="update"><i class="fa-solid fa-floppy-disk"></i> Update</button>
        <a href="pelanggan.php">Kembali</a>
    </form>
</div>

</body>
</html>