<?php
// config.php

// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Primary Database Connection (database: checking)
$dsnPrimary = 'mysql:host=localhost;dbname=checking;charset=utf8mb4';
$dbUser     = 'root';  
$dbPassword = '';      

try {
    $pdoPrimary = new PDO($dsnPrimary, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (Exception $e) {
    die("Primary DB connection failed: " . $e->getMessage());
}

// Backup Database Connection (database: backup_db)
$dsnBackup = 'mysql:host=localhost;dbname=backup_db;charset=utf8mb4';
try {
    $pdoBackup = new PDO($dsnBackup, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (Exception $e) {
    error_log("Backup DB connection failed: " . $e->getMessage());
}

// Load PHPMailer (install via Composer)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require_once 'vendor/autoload.php';

// Declare sendOTP function only once
if (!function_exists('sendOTP')) {
    /**
     * Sends an OTP email using PHPMailer.
     *
     * @param string $recipient Recipient's email address.
     * @param string $otp The generated OTP.
     * @return bool True on success, false otherwise.
     */
    function sendOTP($recipient, $otp) {
        $mail = new PHPMailer(true);
        try {
            // SMTP configuration
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'sloinet7@gmail.com'; // Your email address
            $mail->Password   = 'yhif nyig tyhg tcnv';  // App-specific password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            
            $mail->setFrom('sloinet7@gmail.com', 'ECryptography');
            $mail->addAddress($recipient);
            $mail->isHTML(true);
            $mail->Subject = 'Your OTP Code';
            $mail->Body    = "<p style='font-size:20px; font-weight:bold; color:#4CAF50;'>Your OTP for login is: <strong>$otp</strong></p>";
            
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("PHPMailer Error: " . $mail->ErrorInfo);
            return false;
        }
    }
}
?>
