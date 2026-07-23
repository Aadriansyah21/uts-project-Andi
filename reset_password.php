<?php
session_start();
include 'config/config.php';

$alert = null;
$valid_token = false;
$user_id = null;

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    
    try {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $token);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            
            if (mysqli_num_rows($res) > 0) {
                $user = mysqli_fetch_assoc($res);
                $valid_token = true;
                $user_id = (int)$user['id'];
            } else {
                $alert = ['type' => 'error', 'message' => 'Token reset tidak valid atau telah kedaluwarsa. Silakan ajukan ulang.'];
            }
            mysqli_stmt_close($stmt);
        } else {
            $alert = ['type' => 'error', 'message' => 'Token reset tidak valid atau terjadi kesalahan database.'];
        }
    } catch (\Throwable $e) {
        $alert = ['type' => 'error', 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()];
    }
} else {
    $alert = ['type' => 'error', 'message' => 'Token reset tidak ditemukan.'];
}

if (isset($_POST['reset_password']) && $valid_token) {
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    if (empty($password) || empty($confirm_password)) {
        $alert = ['type' => 'error', 'message' => 'Harap isi semua kolom password.'];
    } elseif ($password !== $confirm_password) {
        $alert = ['type' => 'error', 'message' => 'Konfirmasi password tidak cocok.'];
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            
            $update = mysqli_query($conn, "UPDATE users SET password = '$hash', reset_token = NULL, reset_token_expiry = NULL WHERE id = $user_id");
            
            if ($update) {
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Kata sandi berhasil diubah! Silakan login dengan kata sandi baru Anda.'];
                header("Location: login.php");
                exit();
            } else {
                $alert = ['type' => 'error', 'message' => 'Gagal mengubah kata sandi: ' . mysqli_error($conn)];
            }
        } catch (\Throwable $e) {
            $alert = ['type' => 'error', 'message' => 'Gagal menguraikan password baru: ' . $e->getMessage()];
        }
    }
}

$pageTitle = 'Atur Ulang Kata Sandi';
include 'includes/header.php';
?>

<div class="box" style="margin-top: 100px;">
    <h2>Atur Ulang Password</h2>
    
    <?php if ($valid_token): ?>
        <p class="subtitle">Buat kata sandi baru yang kuat untuk akun Anda</p>
        <form method="POST">
            <input type="password" name="password" placeholder="Password Baru" required>
            <input type="password" name="confirm_password" placeholder="Konfirmasi Password Baru" required>
            <button type="submit" name="reset_password"><i class="fa-solid fa-key"></i> Simpan Password Baru</button>
        </form>
    <?php else: ?>
        <p class="subtitle" style="color: #ef4444; font-weight: bold;">Tautan Tidak Valid</p>
        <div style="font-size: 48px; color: #ef4444; text-align: center; margin-bottom: 20px;">
            <i class="fa-solid fa-circle-exclamation"></i>
        </div>
        <p style="text-align: center; color: var(--text-muted); margin-bottom: 20px; font-size: 14px;">
            <?= htmlspecialchars($alert['message'] ?? 'Token tidak valid.') ?>
        </p>
        <a href="forgot_password.php" class="btn btn-primary" style="margin: 0; width: 100%; display: flex; justify-content: center;">Ajukan Reset Baru</a>
    <?php endif; ?>
    
    <a href="login.php" style="display: block; text-align: center; margin-top: 15px;">Kembali ke Login</a>
</div>

<?php if ($alert && !$valid_token): ?>
<script>
    Swal.fire({
        icon: "error",
        title: "Tautan Kedaluwarsa",
        text: "<?= addslashes($alert['message']) ?>",
        confirmButtonColor: "#ef4444"
    });
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
