<?php
session_start();
include 'config/config.php';

// Auto-ensure columns exist in users table to prevent database errors on InfinityFree
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN email VARCHAR(100) DEFAULT NULL");
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) DEFAULT NULL");
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN reset_token_expiry DATETIME DEFAULT NULL");

$alert = null;

if (isset($_SESSION['flash'])) {
    $alert = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

if (isset($_POST['send_reset'])) {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $alert = ['type' => 'error', 'message' => 'Silakan masukkan alamat email Anda.'];
    } else {
        try {
            $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                
                if (mysqli_num_rows($res) > 0) {
                    $user = mysqli_fetch_assoc($res);
                    
                    $token = bin2hex(random_bytes(16));
                    // Token expires in 1 hour
                    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    
                    $update = mysqli_query($conn, "UPDATE users SET reset_token = '$token', reset_token_expiry = '$expiry' WHERE id = " . (int)$user['id']);
                    
                    if ($update) {
                        // Send simulated/real email
                        include 'includes/mail_helper.php';
                        $resetLink = BASE_URL . "reset_password.php?token=" . $token;
                        $subject = "Reset Kata Sandi Akun Laundry Anda";
                        $body = "Halo " . htmlspecialchars($user['username']) . ",<br><br>Kami menerima permintaan untuk mereset kata sandi akun Anda. Silakan klik tautan di bawah ini untuk mengatur kata sandi baru:<br><br><a href='" . $resetLink . "' style='display: inline-block; padding: 10px 20px; background-color: #4f46e5; color: white; text-decoration: none; border-radius: 6px; font-weight: bold;'>Reset Password</a><br><br>Tautan ini akan kedaluwarsa dalam 1 jam.<br><br>Jika Anda tidak meminta ini, abaikan email ini.<br><br>Salam,<br>Sistem Laundry Modern";
                        
                        send_laundry_email($email, $subject, $body);
                        
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Tautan reset sandi telah dikirim! Silakan periksa email Anda.'];
                        header("Location: forgot_password.php");
                        exit();
                    } else {
                        $alert = ['type' => 'error', 'message' => 'Gagal membuat token reset: ' . mysqli_error($conn)];
                    }
                } else {
                    $alert = ['type' => 'error', 'message' => 'Alamat email tidak ditemukan.'];
                }
                mysqli_stmt_close($stmt);
            } else {
                $alert = ['type' => 'error', 'message' => 'Gagal menyiapkan query database: ' . mysqli_error($conn)];
            }
        } catch (\Throwable $e) {
            $alert = ['type' => 'error', 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()];
        }
    }
}

$pageTitle = 'Lupa Password';
include 'includes/header.php';
?>

<div class="box" style="margin-top: 100px;">
    <h2>Lupa Password</h2>
    <p class="subtitle">Masukkan email Anda untuk menerima tautan reset kata sandi</p>

    <form method="POST">
        <input type="email" name="email" placeholder="Alamat Email Terdaftar" required>
        <button type="submit" name="send_reset"><i class="fa-solid fa-paper-plane"></i> Kirim Tautan Reset</button>
    </form>

    <a href="login.php">Kembali ke Login</a>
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

<?php include 'includes/footer.php'; ?>
