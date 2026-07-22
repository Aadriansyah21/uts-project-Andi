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

// Fetch chart data: Earnings by Service (initialize all service categories so a wave curve is drawn)
$earnings_by_service = ['Setrika' => 0, 'Cuci Setrika' => 0, 'Cuci Kering' => 0];
$res_service = mysqli_query($conn, "SELECT layanan, SUM(total) as total FROM transaksi GROUP BY layanan");
if ($res_service) {
    while ($row = mysqli_fetch_assoc($res_service)) {
        if (!empty($row['layanan'])) {
            $earnings_by_service[$row['layanan']] = (int)$row['total'];
        }
    }
}

// Fetch chart data: Transactions by Status
$trans_by_status = ['Baru' => 0, 'Proses' => 0, 'Selesai' => 0, 'Diambil' => 0];
$res_status = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM transaksi GROUP BY status");
if ($res_status) {
    while ($row = mysqli_fetch_assoc($res_status)) {
        $st = $row['status'] ?: 'Baru';
        $trans_by_status[$st] = (int)$row['count'];
    }
}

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

    <!-- CHARTS SECTION (START BOOTSTRAP SB ADMIN 2 TEMPLATE MATCH) -->
    <div class="dashboard-grid" style="margin-top: 30px; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
        
        <!-- SB Admin 2 Style Card - Earnings Overview (Line Chart) -->
        <div class="dashboard-card" style="margin-bottom: 0; padding: 0; overflow: hidden; border-radius: 8px; border: 1px solid var(--border-color); box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15); background-color: var(--card-bg);">
            <div style="background-color: var(--bg-light); padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between;">
                <h6 style="margin: 0; font-weight: 700; color: #4e73df; font-size: 16px; letter-spacing: -0.2px;">
                    Earnings Overview
                </h6>
                <div style="cursor: pointer; padding: 4px 8px;">
                    <i class="fa-solid fa-ellipsis-vertical" style="color: #cbd5e1; font-size: 14px;"></i>
                </div>
            </div>
            <div style="padding: 20px; position: relative; height: 340px; width: 100%;">
                <canvas id="earningsChart"></canvas>
            </div>
        </div>

        <!-- SB Admin 2 Style Card - Revenue Sources (Donut Chart) -->
        <div class="dashboard-card" style="margin-bottom: 0; padding: 0; overflow: hidden; border-radius: 8px; border: 1px solid var(--border-color); box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15); background-color: var(--card-bg);">
            <div style="background-color: var(--bg-light); padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between;">
                <h6 style="margin: 0; font-weight: 700; color: #4e73df; font-size: 16px; letter-spacing: -0.2px;">
                    Revenue Sources
                </h6>
                <div style="cursor: pointer; padding: 4px 8px;">
                    <i class="fa-solid fa-ellipsis-vertical" style="color: #cbd5e1; font-size: 14px;"></i>
                </div>
            </div>
            <div style="padding: 20px; position: relative; height: 340px; width: 100%;">
                <canvas id="statusChart"></canvas>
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

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // SB Admin 2 Helper - Currency Formatter
    function number_format(number) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(number);
    }

    const serviceLabels = <?= json_encode(array_keys($earnings_by_service)) ?>;
    const serviceData = <?= json_encode(array_values($earnings_by_service)) ?>;

    const getThemeColors = () => {
        const isDark = document.body.classList.contains('dark-mode');
        return {
            textColor: isDark ? '#f8fafc' : '#858796',
            gridColor: isDark ? '#334155' : '#eaecf4'
        };
    };

    let colors = getThemeColors();

    // 1. SB Admin 2 Style - Area Line Chart (Earnings Overview)
    const earningsCtx = document.getElementById('earningsChart').getContext('2d');
    
    // Create gradient fill matching SB Admin 2
    let gradient = earningsCtx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(78, 115, 223, 0.25)');
    gradient.addColorStop(1, 'rgba(78, 115, 223, 0.0)');

    const earningsChart = new Chart(earningsCtx, {
        type: 'line',
        data: {
            labels: serviceLabels.length > 0 ? serviceLabels : ['Belum Ada'],
            datasets: [{
                label: 'Total Pendapatan',
                data: serviceData.length > 0 ? serviceData : [0],
                lineTension: 0.35,
                tension: 0.35,
                backgroundColor: gradient,
                borderColor: '#4e73df',
                borderWidth: 3,
                pointRadius: 4,
                pointBackgroundColor: '#4e73df',
                pointBorderColor: '#ffffff',
                pointHoverRadius: 7,
                pointHoverBackgroundColor: '#2e59d9',
                pointHoverBorderColor: '#ffffff',
                pointHitRadius: 10,
                pointBorderWidth: 2,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgb(255,255,255)',
                    titleColor: '#6e707e',
                    bodyColor: '#858796',
                    borderColor: '#dddfeb',
                    borderWidth: 1,
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return 'Pendapatan: ' + number_format(context.raw);
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: colors.textColor }
                },
                y: {
                    beginAtZero: true,
                    min: 0,
                    grid: { color: colors.gridColor, borderDash: [2], drawBorder: false },
                    ticks: {
                        maxTicksLimit: 5,
                        color: colors.textColor,
                        callback: function(value) {
                            return 'Rp ' + (value >= 1000 ? (value / 1000) + 'rb' : value);
                        }
                    }
                }
            }
        }
    });

    // 2. SB Admin 2 Style - Donut Chart (Revenue Sources)
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    const statusLabels = <?= json_encode(array_keys($trans_by_status)) ?>;
    const statusData = <?= json_encode(array_values($trans_by_status)) ?>;

    // SB Admin 2 Palette: Primary Blue, Warning Yellow, Success Green, Info Cyan
    const sbAdminColors = ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e'];
    const sbAdminHoverColors = ['#2e59d9', '#17a673', '#2c9faf', '#dda20a'];

    const statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusData,
                backgroundColor: sbAdminColors,
                hoverBackgroundColor: sbAdminHoverColors,
                hoverBorderColor: 'rgba(234, 236, 244, 1)',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '80%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: colors.textColor,
                        padding: 20,
                        usePointStyle: true,
                        pointStyle: 'circle'
                    }
                },
                tooltip: {
                    backgroundColor: 'rgb(255,255,255)',
                    titleColor: '#6e707e',
                    bodyColor: '#858796',
                    borderColor: '#dddfeb',
                    borderWidth: 1,
                    padding: 12
                }
            }
        }
    });

    // Dynamic Updates on Theme Change
    window.addEventListener('themeChanged', function() {
        const newColors = getThemeColors();
        earningsChart.options.scales.x.ticks.color = newColors.textColor;
        earningsChart.options.scales.y.ticks.color = newColors.textColor;
        earningsChart.options.scales.y.grid.color = newColors.gridColor;
        earningsChart.update();

        statusChart.options.plugins.legend.labels.color = newColors.textColor;
        statusChart.update();
    });
});
</script>


<?php include 'includes/footer.php'; ?>