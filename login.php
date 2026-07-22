<?php
session_start();
include 'config/config.php';

$alert = null; // ['type' => 'success'|'error', 'message' => '...']

// Tampilkan pesan kiriman dari register.php atau login_sso.php (setelah redirect)
if (isset($_SESSION['flash'])) {
    $alert = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$loginSuccess = false;

if (isset($_POST['login'])) {
    $username_input = trim($_POST['username']);
    $password       = trim($_POST['password']);

    // Izinkan login dengan username ATAU email
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
    if (!$stmt) {
        // Fallback: database lama belum punya kolom email — cari by username saja
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username_input);
    } else {
        mysqli_stmt_bind_param($stmt, "ss", $username_input, $username_input);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $data     = mysqli_fetch_assoc($result);
        $username = $data['username']; // Pakai username asli dari DB

        if (password_verify($password, $data['password'])) {
            if (isset($data['email_verified']) && $data['email_verified'] == 0) {
                $alert = ['type' => 'error', 'message' => 'Akun Anda belum diverifikasi. Silakan periksa email Anda untuk memverifikasinya.'];
            } else {
                $_SESSION['login']      = true;
                $_SESSION['username']   = $username;
                $_SESSION['user_email'] = $data['email'] ?? '';

                // Set flag to send login notification asynchronously on dashboard
                if (!empty($data['email'])) {
                    $_SESSION['send_login_notification'] = true;
                    $_SESSION['login_method'] = 'Username & Password';
                }

                $loginSuccess = true;
                $alert = ['type' => 'success', 'message' => 'Login berhasil! Mengalihkan ke dashboard...'];
            }
        } else {
            $alert = ['type' => 'error', 'message' => 'Password salah.'];
        }
    } else {
        $alert = ['type' => 'error', 'message' => 'Username atau email tidak ditemukan.'];
    }
}

$pageTitle = 'Login';
include 'includes/header.php';
?>

<!-- Google GIS SDK -->
<script src="https://accounts.google.com/gsi/client" onload="initGoogleSignIn()" async defer></script>

<div class="box" style="margin-top: 80px;">
    <h2>Login</h2>
    <p class="subtitle">Silakan masuk ke akun Anda untuk mengelola data</p>

    <form method="POST">
        <input type="text" name="username" placeholder="Username" value="<?= isset($username) ? htmlspecialchars($username) : '' ?>" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login"><i class="fa-solid fa-right-to-bracket"></i> Masuk</button>
        <div style="display: flex; justify-content: space-between; margin-top: 15px; font-size: 14px;">
            <a href="register.php" style="margin-top: 0;">Daftar Akun Baru</a>
            <a href="forgot_password.php" style="margin-top: 0; color: var(--text-muted);">Lupa Password?</a>
        </div>
    </form>

    <div style="display: flex; align-items: center; margin: 20px 0; color: var(--text-muted);">
        <hr style="flex: 1; border: 0; border-top: 1px solid var(--border-color);">
        <span style="padding: 0 10px; font-size: 12px; font-weight: bold; text-transform: uppercase;">Atau</span>
        <hr style="flex: 1; border: 0; border-top: 1px solid var(--border-color);">
    </div>

    <!-- Official Google Button Container -->
    <div id="googleBtnContainer" style="width: 100%; display: flex; justify-content: center;"></div>

    <!-- Mock/Demo Google Button (Shown only when Client ID is placeholder) -->
    <?php if (strpos(GOOGLE_CLIENT_ID, 'YOUR_GOOGLE_CLIENT_ID') !== false): ?>
        <a href="#" onclick="handleCustomGoogleClick(); return false;" class="btn" style="background-color: white; color: #334155; border: 1px solid #cbd5e1; display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; border-radius: 8px; box-shadow: var(--shadow-sm); padding: 10px;">
            <svg style="width: 18px; height: 18px;" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
            </svg>
            <span style="font-weight: 700; font-size: 14px;">Sign in with Google</span>
        </a>
    <?php endif; ?>
</div>

<script>
function initGoogleSignIn() {
    const clientId = '<?= GOOGLE_CLIENT_ID ?>';
    if (!clientId.includes('YOUR_GOOGLE_CLIENT_ID')) {
        google.accounts.id.initialize({
            client_id: clientId,
            callback: handleCredentialResponse,
            context: 'signin'
        });
        
        google.accounts.id.renderButton(
            document.getElementById("googleBtnContainer"),
            { theme: "outline", size: "large", width: "100%", shape: "rectangular" }
        );
    }
}

function handleCredentialResponse(response) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'login_sso.php';
    
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'credential';
    input.value = response.credential;
    
    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
}

function handleCustomGoogleClick() {
    Swal.fire({
        title: 'Demo SSO Mode',
        text: 'Google Client ID belum dikonfigurasi di config/config.php. Apakah Anda ingin masuk menggunakan akun Demo SSO (sso.demo@gmail.com)?',
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: 'Ya, Masuk Demo',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#4f46e5',
        cancelButtonColor: '#64748b'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'login_sso.php?mock=1';
        }
    });
}
</script>

<?php if ($alert): ?>
<script>
    Swal.fire({
        icon: "<?= $alert['type'] === 'success' ? 'success' : 'error' ?>",
        title: "<?= $alert['type'] === 'success' ? 'Berhasil!' : 'Gagal!' ?>",
        text: "<?= addslashes($alert['message']) ?>",
        confirmButtonColor: "<?= $alert['type'] === 'success' ? '#10b981' : '#ef4444' ?>",
        <?php if ($loginSuccess): ?>
        timer: 1500,
        showConfirmButton: false
        <?php endif; ?>
    })<?php if ($loginSuccess): ?>.then(function () {
        window.location.href = "dashboard.php";
    })<?php endif; ?>;
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>