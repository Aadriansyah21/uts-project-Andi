<?php
session_start();
include 'config/config.php';

/**
 * Proses login SSO: cek/daftarkan user, set session, kirim email notifikasi.
 * Aman digunakan meski kolom 'email' belum ada di tabel users.
 */
function proses_sso_login($conn, $email, $username, $mode = 'Google SSO') {

    // 1. Cek user berdasarkan USERNAME saja (aman untuk semua versi database)
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
    if (!$stmt) {
        // Koneksi database bermasalah
        return false;
    }
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $is_new_user = false;

    if (mysqli_num_rows($result) == 0) {
        // ── User belum ada → daftar otomatis ──
        $is_new_user = true;
        $random_password = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT);

        // Coba INSERT dengan kolom email (database baru)
        $ins = mysqli_prepare($conn, "INSERT INTO users (username, password, email, email_verified) VALUES (?, ?, ?, 1)");
        if ($ins) {
            mysqli_stmt_bind_param($ins, "sss", $username, $random_password, $email);
            mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
        } else {
            // Fallback: INSERT tanpa kolom email (database lama)
            $ins2 = mysqli_prepare($conn, "INSERT INTO users (username, password) VALUES (?, ?)");
            if ($ins2) {
                mysqli_stmt_bind_param($ins2, "ss", $username, $random_password);
                mysqli_stmt_execute($ins2);
                mysqli_stmt_close($ins2);
            }
        }
    } else {
        // ── User sudah ada → coba update email jika belum terisi ──
        $upd = mysqli_prepare($conn, "UPDATE users SET email = ?, email_verified = 1 WHERE username = ? AND (email IS NULL OR email = '')");
        if ($upd) {
            mysqli_stmt_bind_param($upd, "ss", $email, $username);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
        }
        // Jika kolom email belum ada, query di atas akan return false — tidak crash, hanya dilewati
    }

    // 2. Set session — email diambil langsung dari data SSO (tidak butuh kolom DB)
    $_SESSION['login']      = true;
    $_SESSION['username']   = $username;
    $_SESSION['user_email'] = $email;

    // 3. Set flag to send login notification asynchronously on dashboard
    if (!empty($email)) {
        $_SESSION['send_login_notification'] = true;
        $_SESSION['login_method'] = $mode;
    }

    return true;
}

// ================================================================
// MOCK SSO — untuk testing offline / demo tanpa Google Client ID
// ================================================================
if (isset($_GET['mock']) && $_GET['mock'] == '1') {
    $email    = 'andiadrian890@gmail.com';
    $username = 'andiadrian890';

    proses_sso_login($conn, $email, $username, 'Demo SSO');

    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => 'Berhasil masuk menggunakan Demo SSO! Notifikasi dikirim ke email Anda.'
    ];
    header("Location: dashboard.php");
    exit();
}

// ================================================================
// REAL GOOGLE SSO — JWT credential dari Google
// ================================================================
if (isset($_POST['credential'])) {
    $id_token = $_POST['credential'];

    $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($id_token);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200 && $response) {
        $data = json_decode($response, true);

        if (isset($data['email']) && isset($data['aud']) && $data['aud'] === GOOGLE_CLIENT_ID) {
            $email    = $data['email'];
            $username = strstr($email, '@', true);

            proses_sso_login($conn, $email, $username, 'Google SSO');

            $_SESSION['flash'] = [
                'type'    => 'success',
                'message' => 'Berhasil masuk dengan Akun Google! Notifikasi dikirim ke email Anda.'
            ];
            header("Location: dashboard.php");
            exit();
        }
    }

    $_SESSION['flash'] = [
        'type'    => 'error',
        'message' => 'Autentikasi Google SSO gagal. Silakan coba lagi.'
    ];
    header("Location: login.php");
    exit();
}

header("Location: login.php");
exit();
