<?php
include 'config/config.php';

echo "<h2>Memulai Pembaruan Struktur Database...</h2>";

// 1. Tambah kolom email ke tabel users jika belum ada
$checkEmailUsers = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'email'");
if (mysqli_num_rows($checkEmailUsers) == 0) {
    $alter = mysqli_query($conn, "ALTER TABLE `users` ADD COLUMN `email` VARCHAR(100) DEFAULT NULL AFTER `password`");
    if ($alter) {
        echo "<p style='color: green;'>✓ Berhasil menambahkan kolom 'email' pada tabel 'users'.</p>";
    } else {
        echo "<p style='color: red;'>✗ Gagal menambahkan kolom 'email' pada tabel 'users': " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: blue;'>i Kolom 'email' pada tabel 'users' sudah ada.</p>";
}

// 2. Tambah kolom email_verified ke tabel users jika belum ada
$checkVerified = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'email_verified'");
if (mysqli_num_rows($checkVerified) == 0) {
    $alter = mysqli_query($conn, "ALTER TABLE `users` ADD COLUMN `email_verified` TINYINT DEFAULT 0 AFTER `email`");
    if ($alter) {
        echo "<p style='color: green;'>✓ Berhasil menambahkan kolom 'email_verified' pada tabel 'users'.</p>";
    } else {
        echo "<p style='color: red;'>✗ Gagal menambahkan kolom 'email_verified' pada tabel 'users': " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: blue;'>i Kolom 'email_verified' pada tabel 'users' sudah ada.</p>";
}

// 3. Tambah kolom verification_token ke tabel users jika belum ada
$checkVToken = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'verification_token'");
if (mysqli_num_rows($checkVToken) == 0) {
    $alter = mysqli_query($conn, "ALTER TABLE `users` ADD COLUMN `verification_token` VARCHAR(255) DEFAULT NULL AFTER `email_verified`");
    if ($alter) {
        echo "<p style='color: green;'>✓ Berhasil menambahkan kolom 'verification_token' pada tabel 'users'.</p>";
    } else {
        echo "<p style='color: red;'>✗ Gagal menambahkan kolom 'verification_token' pada tabel 'users': " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: blue;'>i Kolom 'verification_token' pada tabel 'users' sudah ada.</p>";
}

// 4. Tambah kolom reset_token ke tabel users jika belum ada
$checkRToken = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'reset_token'");
if (mysqli_num_rows($checkRToken) == 0) {
    $alter = mysqli_query($conn, "ALTER TABLE `users` ADD COLUMN `reset_token` VARCHAR(255) DEFAULT NULL AFTER `verification_token`");
    if ($alter) {
        echo "<p style='color: green;'>✓ Berhasil menambahkan kolom 'reset_token' pada tabel 'users'.</p>";
    } else {
        echo "<p style='color: red;'>✗ Gagal menambahkan kolom 'reset_token' pada tabel 'users': " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: blue;'>i Kolom 'reset_token' pada tabel 'users' sudah ada.</p>";
}

// 5. Tambah kolom reset_token_expiry ke tabel users jika belum ada
$checkRExpiry = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'reset_token_expiry'");
if (mysqli_num_rows($checkRExpiry) == 0) {
    $alter = mysqli_query($conn, "ALTER TABLE `users` ADD COLUMN `reset_token_expiry` DATETIME DEFAULT NULL AFTER `reset_token`");
    if ($alter) {
        echo "<p style='color: green;'>✓ Berhasil menambahkan kolom 'reset_token_expiry' pada tabel 'users'.</p>";
    } else {
        echo "<p style='color: red;'>✗ Gagal menambahkan kolom 'reset_token_expiry' pada tabel 'users': " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: blue;'>i Kolom 'reset_token_expiry' pada tabel 'users' sudah ada.</p>";
}

// 6. Tambah kolom email ke tabel pelanggan jika belum ada
$checkEmailPelanggan = mysqli_query($conn, "SHOW COLUMNS FROM `pelanggan` LIKE 'email'");
if (mysqli_num_rows($checkEmailPelanggan) == 0) {
    $alter = mysqli_query($conn, "ALTER TABLE `pelanggan` ADD COLUMN `email` VARCHAR(100) DEFAULT NULL AFTER `no_tlpn`");
    if ($alter) {
        echo "<p style='color: green;'>✓ Berhasil menambahkan kolom 'email' pada tabel 'pelanggan'.</p>";
    } else {
        echo "<p style='color: red;'>✗ Gagal menambahkan kolom 'email' pada tabel 'pelanggan': " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: blue;'>i Kolom 'email' pada tabel 'pelanggan' sudah ada.</p>";
}

// 7. Update status email_verified = 1 untuk user bawaan agar tidak terkunci
$updateVerified = mysqli_query($conn, "UPDATE `users` SET `email_verified` = 1 WHERE `email_verified` = 0 OR `email_verified` IS NULL");
if ($updateVerified) {
    echo "<p style='color: green;'>✓ Berhasil memperbarui user lama menjadi terverifikasi otomatis.</p>";
}

// 8. Berikan email yang benar untuk user yang sudah ada
$emails = [
    'andi'          => 'andiadrian890@gmail.com',
    'andiadrian890' => 'andiadrian890@gmail.com',
    'ian'           => 'ian@example.com',
];
foreach ($emails as $uname => $uemail) {
    $upd = mysqli_query($conn, "UPDATE `users` SET `email` = '$uemail', `email_verified` = 1 WHERE `username` = '$uname' AND (`email` IS NULL OR `email` = '')");
    if ($upd && mysqli_affected_rows($conn) > 0) {
        echo "<p style='color: green;'>✓ Email '$uemail' diberikan ke user '$uname'.</p>";
    }
}

// 9. Tambah tabel email_logs jika belum ada
$createLogsTable = mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS `email_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `recipient` VARCHAR(100) NOT NULL,
        `subject` VARCHAR(255) NOT NULL,
        `body` TEXT NOT NULL,
        `status` VARCHAR(50) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");
if ($createLogsTable) {
    echo "<p style='color: green;'>✓ Berhasil membuat/memverifikasi tabel 'email_logs'.</p>";
} else {
    echo "<p style='color: red;'>✗ Gagal membuat tabel 'email_logs': " . mysqli_error($conn) . "</p>";
}

echo "<h3>Pembaruan Selesai! Halaman ini dapat ditutup.</h3>";
?>
