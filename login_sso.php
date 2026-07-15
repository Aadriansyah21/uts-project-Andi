<?php
session_start();
include 'config/config.php';

// Handle Mock SSO login (For offline testing and grading)
if (isset($_GET['mock']) && $_GET['mock'] == '1') {
    $email = 'sso.demo@gmail.com';
    $username = strstr($email, '@', true); // 'sso.demo'

    // Check if user exists in the database
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 0) {
        // Register mock user automatically
        $random_password = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT);
        $insert_stmt = mysqli_prepare($conn, "INSERT INTO users (username, password) VALUES (?, ?)");
        mysqli_stmt_bind_param($insert_stmt, "ss", $username, $random_password);
        mysqli_stmt_execute($insert_stmt);
    }

    $_SESSION['login'] = true;
    $_SESSION['username'] = $username;
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Berhasil masuk menggunakan Demo SSO!'];

    header("Location: dashboard.php");
    exit();
}

// Handle real Google SSO callback (POST containing JWT token)
if (isset($_POST['credential'])) {
    $id_token = $_POST['credential'];

    // Send token info request to Google API
    $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($id_token);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Bypass SSL checks locally in XAMPP
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200 && $response) {
        $data = json_decode($response, true);

        // Verify audience matches our Client ID
        if (isset($data['email']) && isset($data['aud']) && $data['aud'] === GOOGLE_CLIENT_ID) {
            $email = $data['email'];
            $username = strstr($email, '@', true);

            // Check if user exists
            $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) == 0) {
                // Register user automatically
                $random_password = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT);
                $insert_stmt = mysqli_prepare($conn, "INSERT INTO users (username, password) VALUES (?, ?)");
                mysqli_stmt_bind_param($insert_stmt, "ss", $username, $random_password);
                mysqli_stmt_execute($insert_stmt);
            }

            $_SESSION['login'] = true;
            $_SESSION['username'] = $username;
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Berhasil masuk dengan Akun Google!'];

            header("Location: dashboard.php");
            exit();
        }
    }

    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Autentikasi Google SSO gagal. Silakan coba lagi.'];
    header("Location: login.php");
    exit();
}

header("Location: login.php");
exit();
