<?php
date_default_timezone_set('Asia/Jakarta');

// Matikan exception otomatis agar kesalahan koneksi tidak memicu HTTP Error 500
mysqli_report(MYSQLI_REPORT_OFF);

// =========================================================================
// KONFIGURASI DATABASE (AUTO-DETECT LOCALHOST vs INFINITYFREE)
// =========================================================================
$is_local = (in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1']) || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost:'));

if ($is_local) {
    // Setting untuk XAMPP / Localhost
    $db_host = "localhost";
    $db_user = "root";
    $db_pass = "";
    $db_name = "db_laudry";
} else {
    // Setting untuk Hosting InfinityFree
    $db_host = "sql304.infinityfree.com";
    $db_user = "if0_42469017";
    $db_pass = "adrian211806";
    $db_name = "if0_42469017_db_laudry";
}

$conn = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if(!$conn){
    die("<div style='font-family: Arial, sans-serif; padding: 25px; border: 1px solid #f87171; background: #fef2f2; color: #991b1b; border-radius: 8px; margin: 50px auto; max-width: 650px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);'>
        <h2 style='margin-top:0; color:#dc2626;'>Gagal Terhubung ke Database!</h2>
        <p>Aplikasi tidak dapat terhubung ke server database MySQL.</p>
        <p>Silakan buka file <code>config/config.php</code> di hosting dan sesuaikan <b>\$db_host</b>, <b>\$db_user</b>, <b>\$db_pass</b>, dan <b>\$db_name</b> dengan data dari cPanel InfinityFree.</p>
        <hr style='border:0; border-top:1px solid #fca5a5;'>
        <p style='font-size:13px; font-family:monospace; margin-bottom:0;'><b>Detail Error:</b> " . htmlspecialchars(mysqli_connect_error()) . "</p>
    </div>");
}

mysqli_query($conn, "SET time_zone = '+07:00'");


// Google SSO Client ID (Ganti dengan Client ID asli Anda jika digunakan di production)
define('GOOGLE_CLIENT_ID', '556512555771-ltfinf2htb5u5nr5pr5n54sjgikrgbhk.apps.googleusercontent.com');

// SMTP Email Configurations
// PENTING: Isi SMTP_PASS dengan App Password Gmail Anda
// Cara mendapatkan App Password: https://myaccount.google.com/apppasswords
// (Aktifkan 2-Step Verification terlebih dahulu, lalu buat App Password)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 465);
define('SMTP_USER', 'andiadrian890@gmail.com');
define('SMTP_PASS', 'nkko qkqt qbnl saen'); // App Password Gmail
define('SMTP_FROM', 'andiadrian890@gmail.com');
define('SMTP_FROM_NAME', 'Sistem Laundry Modern');

// Dynamic Base URL Detection (works on localhost & InfinityFree hosting)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
$baseDir = ($dir === '/' || $dir === '\\') ? '' : rtrim(str_replace('\\', '/', $dir), '/');
define('BASE_URL', $protocol . $host . $baseDir . '/');
?>