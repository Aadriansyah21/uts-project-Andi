<?php
session_start();
include 'config/config.php';

$alert = null;

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE verification_token = ?");
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($res) > 0) {
        $user = mysqli_fetch_assoc($res);
        
        $update = mysqli_query($conn, "UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = " . (int)$user['id']);
        if ($update) {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Email berhasil diverifikasi! Silakan login.'];
            header("Location: login.php");
            exit();
        } else {
            $alert = ['type' => 'error', 'message' => 'Gagal memperbarui verifikasi: ' . mysqli_error($conn)];
        }
    } else {
        $alert = ['type' => 'error', 'message' => 'Token verifikasi tidak valid atau sudah kedaluwarsa.'];
    }
} else {
    $alert = ['type' => 'error', 'message' => 'Token verifikasi tidak ditemukan.'];
}

$pageTitle = 'Verifikasi Akun';
include 'includes/header.php';
?>

<div class="box" style="margin-top: 100px; text-align: center;">
    <h2>Verifikasi Akun</h2>
    <hr style="margin: 20px 0; border: 0; border-top: 1px solid var(--border-color);">
    
    <?php if ($alert && $alert['type'] === 'error'): ?>
        <div style="font-size: 48px; color: #ef4444; margin-bottom: 20px;">
            <i class="fa-solid fa-circle-xmark"></i>
        </div>
        <p style="color: var(--text-dark); font-weight: bold; margin-bottom: 20px;"><?= htmlspecialchars($alert['message']) ?></p>
        <a href="register.php" class="btn btn-primary" style="margin: 0; width: 100%; display: flex; justify-content: center;">Kembali ke Pendaftaran</a>
    <?php else: ?>
        <div style="font-size: 48px; color: #3b82f6; margin-bottom: 20px;">
            <i class="fa-solid fa-spinner fa-spin"></i>
        </div>
        <p style="color: var(--text-muted);">Memproses verifikasi akun Anda...</p>
    <?php endif; ?>
</div>

<?php if ($alert && $alert['type'] === 'error'): ?>
<script>
    Swal.fire({
        icon: "error",
        title: "Verifikasi Gagal",
        text: "<?= addslashes($alert['message']) ?>",
        confirmButtonColor: "#ef4444"
    });
</script>
<?php endif; ?>

</body>
</html>
