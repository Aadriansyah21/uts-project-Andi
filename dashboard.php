<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit();
}

include 'config/config.php';

// Fetch statistics
$customer_count = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM pelanggan");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $customer_count = (int)$row['total'];
}

$active_trans_count = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status IS NULL OR status = '' OR status != 'Diambil'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $active_trans_count = (int)$row['total'];
}

$total_earnings = 0;
$res = mysqli_query($conn, "SELECT SUM(total) as earnings FROM transaksi");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $total_earnings = (int)$row['earnings'];
}

// Fetch recent 5 transactions
$recent_transactions = mysqli_query($conn, "SELECT * FROM transaksi ORDER BY id DESC LIMIT 5");

$pageTitle = 'Dashboard';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container">
    <div class="page-header" style="margin-bottom: 30px;">
        <h1 class="page-title">Selamat datang, <?= htmlspecialchars($_SESSION['username']); ?>!</h1>
        <p class="dashboard-text">
            Sistem Laundry Modern. Kelola data pelanggan, pantau status transaksi secara real-time, dan unduh laporan ke berbagai format.
        </p>
    </div>

    <!-- STATISTICS METRIC CARDS -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-icon primary">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="stat-info">
                <h3>Total Pelanggan</h3>
                <div class="value"><?= $customer_count ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fa-solid fa-spinner"></i>
            </div>
            <div class="stat-info">
                <h3>Transaksi Aktif</h3>
                <div class="value"><?= $active_trans_count ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fa-solid fa-rupiah-sign"></i>
            </div>
            <div class="stat-info">
                <h3>Total Pendapatan</h3>
                <div class="value">Rp <?= number_format($total_earnings, 0, ',', '.') ?></div>
            </div>
        </div>
    </div>

    <!-- MAIN DASHBOARD CONTENT GRID -->
    <div class="dashboard-grid">
        <!-- RECENT TRANSACTIONS TABLE -->
        <div class="dashboard-card" style="margin-bottom: 0;">
            <div class="dashboard-card-title">
                <i class="fa-solid fa-clock-rotate-left" style="color: var(--primary-color);"></i>
                <span>5 Transaksi Terbaru</span>
            </div>
            
            <?php if (mysqli_num_rows($recent_transactions) > 0): ?>
                <table style="margin-top: 0; font-size: 13px;">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pelanggan</th>
                            <th>Layanan</th>
                            <th>Berat</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($recent_transactions)): 
                            $status = $row['status'] ?: 'Baru';
                            $status_class = 'badge-baru';
                            if ($status == 'Proses') $status_class = 'badge-proses';
                            else if ($status == 'Selesai') $status_class = 'badge-selesai';
                            else if ($status == 'Diambil') $status_class = 'badge-diambil';
                        ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td style="font-weight: 600; text-align: left;"><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                                <td><?= htmlspecialchars($row['layanan']) ?></td>
                                <td><?= htmlspecialchars($row['berat']) ?> Kg</td>
                                <td>Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
                                <td><span class="badge <?= $status_class ?>"><?= $status ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: var(--text-muted); text-align: center; padding: 20px;">Belum ada transaksi terbaru.</p>
            <?php endif; ?>
        </div>

        <!-- QUICK LINKS -->
        <div class="dashboard-card" style="margin-bottom: 0; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div class="dashboard-card-title">
                    <i class="fa-solid fa-circle-nodes" style="color: var(--primary-color);"></i>
                    <span>Tautan Cepat</span>
                </div>
                <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 20px;">
                    Pilih menu di bawah ini untuk mengelola operasional laundry:
                </p>
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <a href="pelanggan.php" class="btn btn-primary" style="margin: 0; width: 100%; display: flex; justify-content: center;"><i class="fa-solid fa-users"></i> Kelola Pelanggan</a>
                <a href="transaksi.php" class="btn btn-tambah" style="margin: 0; width: 100%; display: flex; justify-content: center;"><i class="fa-solid fa-file-invoice-dollar"></i> Transaksi Baru</a>
            </div>
        </div>
    </div>

    <!-- SERVICES CARDS -->
    <div style="margin-top: 40px;">
        <h2 style="font-size: 22px; font-weight: 800; color: var(--text-dark); margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-tags" style="color: var(--primary-color);"></i>
            <span>Daftar Layanan Laundry</span>
        </h2>
        <div class="dashboard-image">
            <a href="transaksi.php?layanan=Setrika" class="layanan-card">
                <img src="assets/images/setrika.jpeg" alt="Setrika">
                <div class="layanan-info">
                    <h3>Setrika</h3>
                    <div class="harga">Rp 5.000 / kg</div>
                    <span class="pesan">Pesan Sekarang &rarr;</span>
                </div>
            </a>

            <a href="transaksi.php?layanan=Cuci Setrika" class="layanan-card">
                <img src="assets/images/cuci_setrika.jpeg" alt="Cuci Setrika">
                <div class="layanan-info">
                    <h3>Cuci Setrika</h3>
                    <div class="harga">Rp 9.000 / kg</div>
                    <span class="pesan">Pesan Sekarang &rarr;</span>
                </div>
            </a>

            <a href="transaksi.php?layanan=Cuci Kering" class="layanan-card">
                <img src="assets/images/cuci_kering.jpeg" alt="Cuci Kering">
                <div class="layanan-info">
                    <h3>Cuci Kering</h3>
                    <div class="harga">Rp 7.000 / kg</div>
                    <span class="pesan">Pesan Sekarang &rarr;</span>
                </div>
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>