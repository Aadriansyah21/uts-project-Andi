<?php
session_start();
include 'config/config.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = mysqli_prepare($conn, "DELETE FROM pelanggan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    $ok = mysqli_stmt_execute($stmt);
    
    $_SESSION['flash'] = $ok
        ? ['type' => 'success', 'message' => 'Data pelanggan berhasil dihapus.']
        : ['type' => 'error', 'message' => 'Gagal menghapus data: ' . mysqli_error($conn)];
}

header("Location: pelanggan.php");
exit();
?>