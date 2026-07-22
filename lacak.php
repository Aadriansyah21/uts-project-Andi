<?php
include 'config/config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$transaksi = null;

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM transaksi WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $transaksi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// Handler to send receipt via email
if (isset($_POST['kirim_nota_email']) && $transaksi) {
    $target_email = trim($_POST['email_tujuan']);
    if (filter_var($target_email, FILTER_VALIDATE_EMAIL)) {
        include_once 'includes/mail_helper.php';
        
        // Build the current tracking URL
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
        $tracking_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . "/uts-project-andi/lacak.php?id=" . $transaksi['id'];
        
        $status = $transaksi['status'] ?: 'Baru';
        $subject = "Detail Nota & Status Laundry #" . $transaksi['id'];
        
        $body = "
        <div style='font-family: Arial, sans-serif; color: #334155; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);'>
            <div style='background-color: #4f46e5; color: white; padding: 30px; text-align: center;'>
                <h2 style='margin: 0; font-size: 24px; font-weight: 800; letter-spacing: -0.5px;'>Nota Laundry Modern</h2>
                <p style='margin: 5px 0 0; font-size: 14px; opacity: 0.9;'>Detail Transaksi & Pelacakan Real-time</p>
            </div>
            <div style='padding: 30px; background-color: #ffffff;'>
                <h3 style='margin: 0 0 20px; color: #0f172a; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; font-size: 18px;'>Nota #" . $transaksi['id'] . "</h3>
                
                <table style='width: 100%; border-collapse: collapse; margin-bottom: 25px;'>
                    <tr>
                        <td style='padding: 8px 0; color: #64748b; font-size: 14px;'>Nama Pelanggan:</td>
                        <td style='padding: 8px 0; font-weight: 700; text-align: right; color: #0f172a; font-size: 14px;'>" . htmlspecialchars($transaksi['nama_pelanggan']) . "</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0; color: #64748b; font-size: 14px;'>Layanan:</td>
                        <td style='padding: 8px 0; font-weight: 700; text-align: right; color: #0f172a; font-size: 14px;'>" . htmlspecialchars($transaksi['layanan']) . "</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0; color: #64748b; font-size: 14px;'>Berat Cucian:</td>
                        <td style='padding: 8px 0; font-weight: 700; text-align: right; color: #0f172a; font-size: 14px;'>" . htmlspecialchars($transaksi['berat']) . " Kg</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0; color: #64748b; font-size: 14px;'>Status Pengerjaan:</td>
                        <td style='padding: 8px 0; font-weight: 700; text-align: right; color: #4f46e5; font-size: 14px; text-transform: uppercase;'>" . htmlspecialchars($status) . "</td>
                    </tr>
                    <tr style='border-top: 1px dashed #cbd5e1;'>
                        <td style='padding: 15px 0 0; font-weight: 800; color: #0f172a; font-size: 16px;'>Total Tagihan:</td>
                        <td style='padding: 15px 0 0; font-weight: 800; text-align: right; color: #10b981; font-size: 18px;'>Rp " . number_format($transaksi['total'], 0, ',', '.') . "</td>
                    </tr>
                </table>
                
                <div style='text-align: center; margin-top: 30px; margin-bottom: 10px;'>
                    <a href='" . $tracking_url . "' style='display: inline-block; padding: 12px 30px; background-color: #4f46e5; color: white; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 14px; box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);'>Lacak Status Secara Real-time</a>
                </div>
            </div>
            <div style='background-color: #f8fafc; padding: 20px; text-align: center; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b;'>
                Jika Anda memiliki pertanyaan, silakan hubungi tim kami.<br>
                <strong>Sistem Laundry Modern</strong> &copy; " . date('Y') . "
            </div>
        </div>
        ";
        
        $sent = send_laundry_email($target_email, $subject, $body);
        if ($sent) {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Detail nota berhasil dikirim ke ' . $target_email];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Gagal mengirim email.'];
        }
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Alamat email tidak valid.'];
    }
    header("Location: lacak.php?id=" . $transaksi['id']);
    exit();
}

$pageTitle = 'Lacak Status Cucian';
include 'includes/header.php';
include 'includes/flash_modal.php';
?>

<div class="container" style="max-width: 600px; margin-top: 50px; margin-bottom: 50px;">
    <!-- LOGO / BRANDING -->
    <div style="text-align: center; margin-bottom: 30px;">
        <span style="font-size: 32px; font-weight: 800; color: var(--primary-color); display: flex; align-items: center; justify-content: center; gap: 10px;">
            <i class="fa-solid fa-soap"></i>
            <span>Laundry Tracking</span>
        </span>
        <p style="color: var(--text-muted); font-size: 14px; margin-top: 5px;">Lacak status pengerjaan laundry Anda secara real-time</p>
    </div>

    <?php if ($transaksi): 
        $status = $transaksi['status'] ?: 'Baru';
        $steps = ['Baru', 'Proses', 'Selesai', 'Diambil'];
        $current_index = array_search($status, $steps);
        if ($current_index === false) $current_index = 0;
    ?>
        <div class="transaksi-card" style="padding: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 25px;">
                <div>
                    <h3 style="font-size: 18px; font-weight: 800; color: var(--text-dark);">Nota #<?= $transaksi['id'] ?></h3>
                    <span style="font-size: 12px; color: var(--text-muted);">Pelanggan: <strong><?= htmlspecialchars($transaksi['nama_pelanggan']) ?></strong></span>
                </div>
                <div>
                    <span class="badge" style="font-size: 13px; padding: 6px 12px; border-radius: 20px; background-color: var(--status-<?= strtolower($status === 'baru' ? 'baru' : ($status === 'proses' ? 'proses' : ($status === 'selesai' ? 'selesai' : 'diambil'))) ?>-bg); color: var(--status-<?= strtolower($status === 'baru' ? 'baru' : ($status === 'proses' ? 'proses' : ($status === 'selesai' ? 'selesai' : 'diambil'))) ?>-text);">
                        <?= $status ?>
                    </span>
                </div>
            </div>

            <!-- VISUAL STEP TRACKER -->
            <div style="display: flex; justify-content: space-between; align-items: center; position: relative; margin-bottom: 40px; padding: 0 10px;">
                <!-- Connector Line Behind -->
                <div style="position: absolute; top: 18px; left: 10%; right: 10%; height: 4px; background-color: var(--border-color); z-index: 1;">
                    <div style="width: <?= ($current_index / 3) * 100 ?>%; height: 100%; background-color: var(--primary-color); transition: var(--transition-smooth);"></div>
                </div>

                <!-- Steps -->
                <?php foreach ($steps as $idx => $step_name): 
                    $is_active = $idx <= $current_index;
                    $is_current = $idx == $current_index;
                    
                    $icon_class = 'fa-circle-dot';
                    if ($step_name == 'Baru') $icon_class = 'fa-receipt';
                    else if ($step_name == 'Proses') $icon_class = 'fa-spinner fa-spin';
                    else if ($step_name == 'Selesai') $icon_class = 'fa-circle-check';
                    else if ($step_name == 'Diambil') $icon_class = 'fa-hand-holding-dollar';
                    
                    $step_color = $is_active ? 'var(--primary-color)' : 'var(--text-muted)';
                    $bg_color = $is_active ? 'var(--primary-color)' : 'var(--border-color)';
                    if ($is_current) {
                        $bg_color = '#3b82f6';
                        if ($step_name === 'Proses') $step_color = '#d97706';
                        else if ($step_name === 'Selesai') $step_color = '#16a34a';
                        else if ($step_name === 'Diambil') $step_color = '#4338ca';
                    }
                ?>
                    <div style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; width: 60px;">
                        <div style="width: 36px; height: 36px; border-radius: 50%; background-color: <?= $is_active ? '#e0e7ff' : 'var(--card-bg)' ?>; border: 2px solid <?= $is_active ? 'var(--primary-color)' : 'var(--border-color)' ?>; display: flex; align-items: center; justify-content: center; color: <?= $is_active ? 'var(--primary-color)' : 'var(--text-muted)' ?>; font-size: 14px; box-shadow: var(--shadow-sm);">
                            <i class="fa-solid <?= $icon_class ?>"></i>
                        </div>
                        <span style="font-size: 12px; font-weight: 700; color: <?= $is_active ? 'var(--text-dark)' : 'var(--text-muted)' ?>; margin-top: 8px;"><?= $step_name ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- DETAIL TABLE -->
            <div style="background-color: var(--bg-light); padding: 20px; border-radius: 12px; border: 1px solid var(--border-color);">
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                    <span style="color: var(--text-muted);">Layanan:</span>
                    <strong style="color: var(--text-dark);"><?= htmlspecialchars($transaksi['layanan']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                    <span style="color: var(--text-muted);">Berat Cucian:</span>
                    <strong style="color: var(--text-dark);"><?= htmlspecialchars($transaksi['berat']) ?> Kg</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                    <span style="color: var(--text-muted);">Total Tagihan:</span>
                    <strong style="color: var(--primary-color); font-size: 16px;">Rp <?= number_format($transaksi['total'], 0, ',', '.') ?></strong>
                </div>
            </div>
            
            <!-- ACTION SHARING & EMAIL SECTION -->
            <div style="margin-top: 30px; border-top: 1px dashed var(--border-color); padding-top: 25px;">
                <h4 style="font-size: 14px; font-weight: 800; color: var(--text-dark); margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-share-nodes" style="color: var(--primary-color);"></i>
                    <span>Bagikan & Simpan Nota</span>
                </h4>
                
                <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                    <!-- QR Code sharing -->
                    <div style="flex: 1; min-width: 200px; display: flex; flex-direction: column; align-items: center; background: var(--bg-light); border: 1px solid var(--border-color); padding: 15px; border-radius: 12px; text-align: center;">
                        <?php 
                        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
                        $current_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
                        $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=" . urlencode($current_url);
                        ?>
                        <img src="<?= $qr_url ?>" alt="QR Code Lacak" style="border: 1px solid var(--border-color); padding: 5px; border-radius: 6px; background: white; margin-bottom: 10px; width: 120px; height: 120px;" />
                        <span style="font-size: 11px; color: var(--text-muted); font-weight: 700; margin-bottom: 10px;">Scan QR untuk lacak di HP</span>
                        <button onclick="copyToClipboard('<?= htmlspecialchars($current_url) ?>')" class="btn btn-primary" style="margin: 0; padding: 6px 12px; font-size: 11px; width: 100%; justify-content: center; background-color: var(--secondary-color);">
                            <i class="fa-solid fa-copy"></i> Salin Link Pelacakan
                        </button>
                    </div>

                    <!-- Email sending form -->
                    <div style="flex: 1.2; min-width: 240px; display: flex; flex-direction: column; justify-content: space-between; background: var(--bg-light); border: 1px solid var(--border-color); padding: 15px; border-radius: 12px;">
                        <div>
                            <span style="font-size: 12px; font-weight: 800; color: var(--text-dark); display: block; margin-bottom: 4px;">Kirim Nota ke Email</span>
                            <span style="font-size: 11px; color: var(--text-muted); display: block; margin-bottom: 12px;">Masukkan email Anda untuk menerima salinan digital nota transaksi ini.</span>
                        </div>
                        <form method="POST" style="margin: 0; display: flex; flex-direction: column; gap: 8px;">
                            <input type="email" name="email_tujuan" placeholder="laundry_pelanggan@gmail.com" required style="margin-bottom: 0; padding: 8px 12px; font-size: 13px; border-radius: 6px; border: 1px solid var(--border-color); width: 100%;">
                            <button type="submit" name="kirim_nota_email" class="btn btn-primary" style="margin: 0; padding: 8px 16px; font-size: 12px; width: 100%; justify-content: center;">
                                <i class="fa-solid fa-paper-plane"></i> Kirim ke Email
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <script>
            function copyToClipboard(text) {
                navigator.clipboard.writeText(text).then(function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Tautan Disalin!',
                        text: 'Link pelacakan telah berhasil disalin ke clipboard.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }, function(err) {
                    console.error('Gagal menyalin teks: ', err);
                });
            }
            </script>
            
            <div style="text-align: center; margin-top: 25px;">
                <p style="font-size: 11px; color: var(--text-muted);">Status diupdate secara berkala oleh staf kami.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="transaksi-card" style="padding: 30px; text-align: center;">
            <div style="font-size: 48px; color: #ef4444; margin-bottom: 15px;">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h3 style="color: var(--text-dark); font-weight: bold; margin-bottom: 10px;">Transaksi Tidak Ditemukan</h3>
            <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">Nota transaksi yang Anda cari tidak valid atau telah dihapus.</p>
        </div>
    <?php endif; ?>
    
    <div style="text-align: center; margin-top: 20px;">
        <a href="login.php" style="text-decoration: none; color: var(--primary-color); font-weight: 700; font-size: 14px;"><i class="fa-solid fa-arrow-left"></i> Masuk ke Aplikasi</a>
    </div>
</div>

</body>
</html>
