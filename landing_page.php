<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laundry - Cepat, Bersih, dan Terpercaya</title>
    <!-- Google Fonts Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Stylesheet -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar landing-nav">
    <div class="navbar-container">
        <a href="#" class="navbar-brand">
            <i class="fa-solid fa-soap logo-icon"></i>
            <span>Laundry</span>
        </a>
        <ul class="navbar-nav">
            <li><a href="#layanan"><i class="fa-solid fa-bell-concierge"></i> Layanan</a></li>
            <li><a href="#tentang"><i class="fa-solid fa-info-circle"></i> Tentang</a></li>
            <?php if (isset($_SESSION['login'])): ?>
                <li><a href="dashboard.php" class="btn-login"><i class="fa-solid fa-chart-line"></i> Dashboard</a></li>
            <?php else: ?>
                <li><a href="login.php" class="btn-login"><i class="fa-solid fa-right-to-bracket"></i> Login</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-text">
        <h1>Laundry Cepat, Bersih, dan Terpercaya</h1>
        <p>
            Solusi laundry modern untuk kebutuhan harianmu.
            Proses cepat, harga terjangkau, dan hasil wangi maksimal.
        </p>
        <a href="login.php" class="hero-btn"><i class="fa-solid fa-circle-play"></i> Mulai Sekarang</a>
    </div>

    <div class="hero-image">
        <img src="assets/images/cuci_setrika.jpeg" alt="Laundry Service">
    </div>
</section>

<!-- LAYANAN -->
<section class="layanan-section" id="layanan">
    <h2>Layanan Kami</h2>

    <div class="layanan-grid">
        <div class="layanan-box">
            <img src="assets/images/setrika.jpeg" alt="Setrika">
            <h3>Setrika</h3>
            <p>Rapikan pakaianmu dengan hasil licin dan wangi.</p>
            <span>Rp 5.000 / kg</span>
        </div>

        <div class="layanan-box">
            <img src="assets/images/cuci_setrika.jpeg" alt="Cuci Setrika">
            <h3>Cuci Setrika</h3>
            <p>Cuci bersih dan rapi dalam satu paket hemat.</p>
            <span>Rp 9.000 / kg</span>
        </div>

        <div class="layanan-box">
            <img src="assets/images/cuci_kering.jpeg" alt="Cuci Kering">
            <h3>Cuci Kering</h3>
            <p>Pakaian bersih, harum, dan kering siap pakai.</p>
            <span>Rp 7.000 / kg</span>
        </div>
    </div>
</section>

<!-- TENTANG -->
<section class="tentang" id="tentang">
    <h2>Tentang Laundry</h2>
    <p>
        Sistem manajemen laundry berbasis web modern yang memudahkan pengelolaan pelanggan,
        transaksi keuangan, serta ekspor laporan secara cepat, rapi, dan terstruktur.
    </p>
</section>

<!-- FOOTER -->
<footer class="main-footer">
    <p>&copy; <?= date('Y') ?> Laundry | Sistem Informasi Laundry Modern</p>
</footer>

</body>
</html>