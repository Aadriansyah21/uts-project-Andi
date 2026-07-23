<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load Composer autoloader safely if present
$autoload_path = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload_path)) {
    require_once $autoload_path;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Sends a real email using PHPMailer & SMTP, fallback to simulated logging if credentials aren't set or fail.
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $body Email content (HTML supported)
 * @return bool True if successfully sent or logged
 */
function send_laundry_email($to, $subject, $body) {
    global $conn;
    require_once __DIR__ . '/../config/config.php';

    $is_smtp_configured = true;
    if (
        !class_exists('PHPMailer\PHPMailer\PHPMailer') ||
        !defined('SMTP_USER') || empty(SMTP_USER) ||
        !defined('SMTP_PASS') || empty(SMTP_PASS) ||
        strpos(SMTP_PASS, 'ISI_APP_PASSWORD') !== false ||
        strpos(SMTP_PASS, 'ganti_dengan') !== false
    ) {
        $is_smtp_configured = false;
    }

    if ($is_smtp_configured) {
        try {
            $mail = new PHPMailer(true);
            // Server settings
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USER;
            $mail->Password   = SMTP_PASS;
            $mail->Timeout    = 5; // Prevent long hang on blocked ports
            
            // SMTP Secure configuration
            if (defined('SMTP_PORT') && SMTP_PORT == 465) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL/SMTPS
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // TLS/STARTTLS
            }
            $mail->Port       = SMTP_PORT;

            // Recipients
            $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
            $mail->addAddress($to);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $body));

            $mail->send();

            // Store real success status in session
            $_SESSION['email_alert'] = [
                'type' => 'real_success',
                'to' => $to,
                'subject' => $subject,
                'message' => 'Email verifikasi / tautan reset telah berhasil dikirim ke alamat email Anda!'
            ];

            // Log to database as SENT
            if ($conn) {
                $log_stmt = mysqli_prepare($conn, "INSERT INTO email_logs (recipient, subject, body, status) VALUES (?, ?, ?, 'SENT')");
                if ($log_stmt) {
                    mysqli_stmt_bind_param($log_stmt, "sss", $to, $subject, $body);
                    mysqli_stmt_execute($log_stmt);
                    mysqli_stmt_close($log_stmt);
                }
            }

            return true;
        } catch (\Throwable $e) {
            // Log SMTP error details to error_log
            error_log("PHPMailer SMTP Error for recipient $to: " . $e->getMessage());
            $_SESSION['email_error'] = "Gagal mengirim email via SMTP: " . $e->getMessage();
        }
    }

    // Fallback/Simulated Mode
    $log_dir = __DIR__ . '/../assets/logs';
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0777, true);
    }
    
    $log_file = $log_dir . '/sent_emails.log';
    $timestamp = date('Y-m-d H:i:s');
    $divider = str_repeat('=', 60);
    $text_body = strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $body));
    
    $email_entry = <<<EOT
$divider
TIMESTAMP : $timestamp
TO        : $to
SUBJECT   : $subject
STATUS    : SIMULATED (SMTP NOT CONFIGURED OR FAILED)
$divider
CONTENT   :
$text_body

$divider
[HTML SOURCE] :
$body

EOT;

    $write_status = file_put_contents($log_file, $email_entry, FILE_APPEND);
    
    if ($write_status !== false) {
        $_SESSION['email_alert'] = [
            'type' => 'simulated',
            'to' => $to,
            'subject' => $subject,
            'log_path' => 'assets/logs/sent_emails.log',
            'reason' => $is_smtp_configured ? 'Gagal mengirim email via SMTP. Menggunakan simulasi lokal.' : 'SMTP belum dikonfigurasi di config.php. Menggunakan simulasi lokal.'
        ];

        // Log to database as SIMULATED
        if ($conn) {
            $log_stmt = mysqli_prepare($conn, "INSERT INTO email_logs (recipient, subject, body, status) VALUES (?, ?, ?, 'SIMULATED')");
            if ($log_stmt) {
                mysqli_stmt_bind_param($log_stmt, "sss", $to, $subject, $body);
                mysqli_stmt_execute($log_stmt);
                mysqli_stmt_close($log_stmt);
            }
        }
        
        return true;
    }
    
    return false;
}
?>
