<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="navbar-container">
        <a href="dashboard.php" class="navbar-brand">
            <i class="fa-solid fa-soap logo-icon"></i>
            <span>Laundry</span>
        </a>
        <button class="navbar-toggler" id="navbarToggler" aria-label="Toggle navigation">
            <i class="fa-solid fa-bars"></i>
        </button>
        <ul class="navbar-nav" id="navbarNav">
            <li>
                <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-pie"></i> <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="pelanggan.php" class="<?= $current_page == 'pelanggan.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-users"></i> <span>Pelanggan</span>
                </a>
            </li>
            <li>
                <a href="transaksi.php" class="<?= $current_page == 'transaksi.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-file-invoice-dollar"></i> <span>Transaksi</span>
                </a>
            </li>
            <li>
                <a href="logout.php" class="logout-btn">
                    <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>
</nav>

<script>
document.getElementById('navbarToggler').addEventListener('click', function() {
    document.getElementById('navbarNav').classList.toggle('show');
});
</script>
