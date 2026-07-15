<?php
$conn = mysqli_connect("localhost","root","","db_laudry");

if(!$conn){
    die("Koneksi gagal:".mysqli_connect_error());
}

// Google SSO Client ID (Ganti dengan Client ID asli Anda jika digunakan di production)
define('GOOGLE_CLIENT_ID', '556512555771-ltfinf2htb5u5nr5pr5n54sjgikrgbhk.apps.googleusercontent.com');
?>