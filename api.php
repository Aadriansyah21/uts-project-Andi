<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include 'config/config.php';

$action = $_GET['action'] ?? '';
$key = $_GET['key'] ?? '';

// Simple validation: either user is logged in, or they provide the correct API key
$is_authenticated = isset($_SESSION['login']) || ($key === 'laundry_admin_secret');

if (!$is_authenticated && in_array($action, ['pelanggan', 'transaksi', 'email_detail'])) {
    http_response_code(401);
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized. Please login or provide a valid API key (?key=laundry_admin_secret).'
    ]);
    exit;
}

switch ($action) {
    case 'layanan':
        // Layanan list in system
        $layanan = [
            ['id' => 1, 'nama' => 'Cuci Kering', 'harga' => 7000, 'satuan' => 'Kg'],
            ['id' => 2, 'nama' => 'Cuci Setrika', 'harga' => 9000, 'satuan' => 'Kg'],
            ['id' => 3, 'nama' => 'Setrika', 'harga' => 5000, 'satuan' => 'Kg']
        ];
        echo json_encode([
            'status' => 'success',
            'data' => $layanan
        ]);
        break;
        
    case 'pelanggan':
        $res = mysqli_query($conn, "SELECT id, nama, alamat, no_tlpn, email FROM pelanggan ORDER BY nama ASC");
        $data = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $data[] = $row;
            }
        }
        echo json_encode([
            'status' => 'success',
            'total' => count($data),
            'data' => $data
        ]);
        break;
        
    case 'transaksi':
        $res = mysqli_query($conn, "SELECT id, nama_pelanggan, layanan, berat, total, status FROM transaksi ORDER BY id DESC");
        $data = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $row['total'] = (int)$row['total'];
                $row['berat'] = (float)$row['berat'];
                $row['status'] = $row['status'] ?: 'Baru';
                $data[] = $row;
            }
        }
        echo json_encode([
            'status' => 'success',
            'total' => count($data),
            'data' => $data
        ]);
        break;

    case 'email_detail':
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'ID tidak valid']);
            exit;
        }
        
        $stmt = mysqli_prepare($conn, "SELECT id, recipient, subject, body, status, created_at FROM email_logs WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $data = mysqli_fetch_assoc($res);
        
        if ($data) {
            $data['created_at'] = date('d M Y, H:i:s', strtotime($data['created_at']));
            echo json_encode([
                'status' => 'success',
                'data' => $data
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'status' => 'error',
                'message' => 'Log email tidak ditemukan'
            ]);
        }
        break;
        
    case 'send_login_notification':
        if (isset($_SESSION['send_login_notification']) && $_SESSION['send_login_notification'] === true) {
            $email = $_SESSION['user_email'] ?? '';
            $username = $_SESSION['username'] ?? '';
            $mode = $_SESSION['login_method'] ?? 'Username & Password';
            
            if (!empty($email)) {
                include_once 'includes/mail_helper.php';
                $waktu = date('d F Y, H:i:s');
                $subj  = "[Sistem Laundry] Login Berhasil - " . date('d/m/Y H:i');
                $bod   = "
                <div style='font-family:Arial,sans-serif;max-width:580px;margin:0 auto;'>
                    <div style='background:linear-gradient(135deg,#4f46e5,#7c3aed);padding:22px 20px;border-radius:12px 12px 0 0;text-align:center;'>
                        <h2 style='color:white;margin:0;'>&#x1F510; Notifikasi Login</h2>
                        <p style='color:rgba(255,255,255,0.8);margin:6px 0 0;font-size:13px;'>Sistem Laundry Modern</p>
                    </div>
                    <div style='background:#f8fafc;padding:28px;border:1px solid #e2e8f0;border-top:none;border-radius:0 0 12px 12px;'>
                        <p style='font-size:15px;color:#1e293b;'>Halo <strong>" . htmlspecialchars($username) . "</strong>,</p>
                        <p style='color:#2563eb;'>&#x1F44B; Anda baru saja berhasil login ke Sistem Laundry.</p>
                        <div style='background:#e0e7ff;border-left:4px solid #4f46e5;padding:14px 18px;border-radius:8px;margin:18px 0;'>
                            <table style='width:100%;font-size:13px;'>
                                <tr><td style='color:#64748b;padding:3px 0;width:120px;'>&#x1F464; Username</td><td style='font-weight:600;color:#1e293b;'>" . htmlspecialchars($username) . "</td></tr>
                                <tr><td style='color:#64748b;padding:3px 0;'>&#x23F0; Waktu Login</td><td style='font-weight:600;color:#1e293b;'>" . $waktu . "</td></tr>
                                <tr><td style='color:#64748b;padding:3px 0;'>&#x1F511; Metode</td><td style='font-weight:600;color:#1e293b;'>" . htmlspecialchars($mode) . "</td></tr>
                            </table>
                        </div>
                        <p style='color:#64748b;font-size:12px;'>Jika bukan Anda, segera hubungi administrator.</p>
                    </div>
                </div>";
                send_laundry_email($email, $subj, $bod);
            }
            unset($_SESSION['send_login_notification']);
            unset($_SESSION['login_method']);
            echo json_encode(['status' => 'success', 'message' => 'Login notification sent']);
        } else {
            echo json_encode(['status' => 'success', 'message' => 'No login notification pending']);
        }
        break;
        
    default:

        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Aksi tidak valid. Aksi yang tersedia: layanan, pelanggan, transaksi, email_detail. Contoh penggunaan: api.php?action=layanan'
        ]);
        break;
}
?>
