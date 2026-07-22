<?php
session_start();
include 'config/config.php';

$alert = null; // ['type' => 'success'|'error', 'message' => '...']

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($email) || empty($password)) {
        $alert = ['type' => 'error', 'message' => 'Isi semua field.'];
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $cek = mysqli_stmt_get_result($stmt);

        $stmtEmail = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmtEmail, "s", $email);
        mysqli_stmt_execute($stmtEmail);
        $cekEmail = mysqli_stmt_get_result($stmtEmail);

        if (mysqli_num_rows($cek) > 0) {
            $alert = ['type' => 'error', 'message' => 'Username sudah terdaftar.'];
        } elseif (mysqli_num_rows($cekEmail) > 0) {
            $alert = ['type' => 'error', 'message' => 'Email sudah terdaftar.'];
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $token = bin2hex(random_bytes(16));
            $verified = 0;

            $insertStmt = mysqli_prepare($conn, "INSERT INTO users(username, password, email, email_verified, verification_token) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($insertStmt, "sssis", $username, $hash, $email, $verified, $token);
            $insert = mysqli_stmt_execute($insertStmt);

            if ($insert) {
                // Kirim email verifikasi (simulasi)
                include 'includes/mail_helper.php';
                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
                $host = $_SERVER['HTTP_HOST'];
                $verifyLink = $protocol . $host . "/uts-project-andi/verify.php?token=" . $token;
                $subject = "Verifikasi Akun Laundry";
                $body = "Halo " . htmlspecialchars($username) . ",<br><br>Terima kasih telah mendaftar di Sistem Laundry. Silakan klik link di bawah ini untuk memverifikasi akun Anda:<br><br><a href='" . $verifyLink . "' style='display: inline-block; padding: 10px 20px; background-color: #4f46e5; color: white; text-decoration: none; border-radius: 6px; font-weight: bold;'>Verifikasi Akun</a><br><br>Atau buka link berikut:<br>" . $verifyLink . "<br><br>Salam,<br>Sistem Laundry Modern";
                
                send_laundry_email($email, $subject, $body);

                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Registrasi berhasil! Silakan periksa email Anda (cek sent_emails.log) untuk melakukan verifikasi sebelum login.'];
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
        <input type="email" name="email" placeholder="Email" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>" required>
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

<?php include 'includes/footer.php'; ?>