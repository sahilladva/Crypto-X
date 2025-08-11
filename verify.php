<?php
require_once 'config.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_SESSION['email'];
    $otp_entered = trim($_POST['otp']);

    $stmt = $pdoPrimary->prepare("SELECT verification_code FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && $otp_entered == $user['verification_code']) {
        // Mark as verified
        $stmt = $pdoPrimary->prepare("UPDATE users SET verification_code = NULL, email_verified = 1 WHERE email = ?");
        $stmt->execute([$email]);

        if (isset($pdoBackup)) {
            $stmtBackup = $pdoBackup->prepare("UPDATE users SET verification_code = NULL, email_verified = 1 WHERE email = ?");
            $stmtBackup->execute([$email]);
        }

        unset($_SESSION['email']);
        header("Location: login.php");
        exit();
    } else {
        $error = "Invalid OTP.";
    }
}
?>
