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
                <a href="backup.php" class="<?= $current_page == 'backup.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-database"></i> <span>Backup DB</span>
                </a>
            </li>
            <li>
                <a href="email_logs.php" class="<?= $current_page == 'email_logs.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-envelope-open-text"></i> <span>Log Email</span>
                </a>
            </li>
            <li>
                <a href="#" id="themeToggler" style="cursor: pointer;">
                    <i id="themeIcon" class="fa-solid <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i> 
                    <span id="themeText"><?= isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'dark' ? 'Light Mode' : 'Dark Mode' ?></span>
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

document.getElementById('themeToggler').addEventListener('click', function(e) {
    e.preventDefault();
    const isDark = document.body.classList.toggle('dark-mode');
    
    // Set cookie expiring in 365 days
    const d = new Date();
    d.setTime(d.getTime() + (365 * 24 * 60 * 60 * 1000));
    document.cookie = "theme=" + (isDark ? "dark" : "light") + ";expires=" + d.toUTCString() + ";path=/";
    
    // Update icons and text
    const icon = document.getElementById('themeIcon');
    const text = document.getElementById('themeText');
    if (isDark) {
        icon.className = 'fa-solid fa-sun';
        text.innerText = 'Light Mode';
    } else {
        icon.className = 'fa-solid fa-moon';
        text.innerText = 'Dark Mode';
    }
    
    window.dispatchEvent(new Event('themeChanged'));
});
</script>
