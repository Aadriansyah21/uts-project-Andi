<?php
session_start();
include 'config/config.php';

$alert = null; // ['type' => 'success'|'error', 'message' => '...']

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $alert = ['type' => 'error', 'message' => 'Isi semua field.'];
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $cek = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($cek) > 0) {
            $alert = ['type' => 'error', 'message' => 'Username sudah terdaftar.'];
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $insertStmt = mysqli_prepare($conn, "INSERT INTO users(username, password) VALUES (?, ?)");
            mysqli_stmt_bind_param($insertStmt, "ss", $username, $hash);
            $insert = mysqli_stmt_execute($insertStmt);

            if ($insert) {
                // Simpan pesan sukses lalu redirect ke halaman login
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Registrasi berhasil! Silakan login.'];
                header("Location: login.php");
                exit();
            } else {
                $alert = ['type' => 'error', 'message' => 'Registrasi gagal: ' . mysqli_error($conn)];
            }
        }
    }
}

$pageTitle = 'Daftar Akun Baru';
include 'includes/header.php';
?>

<div class="box" style="margin-top: 100px;">
    <h2>Register</h2>
    <p class="subtitle">Buat akun baru untuk mengelola sistem laundry</p>

    <form method="POST">
        <input type="text" name="username" placeholder="Username" value="<?= isset($username) ? htmlspecialchars($username) : '' ?>" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="register"><i class="fa-solid fa-user-plus"></i> Daftar</button>
    </form>

    <a href="login.php">Sudah punya akun? Login</a>
</div>

<?php if ($alert): ?>
<script>
    Swal.fire({
        icon: "<?= $alert['type'] === 'success' ? 'success' : 'error' ?>",
        title: "<?= $alert['type'] === 'success' ? 'Berhasil!' : 'Gagal!' ?>",
        text: "<?= addslashes($alert['message']) ?>",
        confirmButtonColor: "<?= $alert['type'] === 'success' ? '#10b981' : '#ef4444' ?>"
    });
</script>
<?php endif; ?>

</body>
</html>