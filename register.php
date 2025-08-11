<?php
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $otp      = random_int(100000, 999999);

    // Insert into Primary DB
    $stmt = $pdoPrimary->prepare("INSERT INTO users (name, email, password_hash, verification_code) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $email, $password, $otp]);

    // Insert into Backup DB
    if (isset($pdoBackup)) {
        $stmtBackup = $pdoBackup->prepare("INSERT INTO users (name, email, password_hash, verification_code) VALUES (?, ?, ?, ?)");
        $stmtBackup->execute([$name, $email, $password, $otp]);
    }

    // Send OTP
    if (sendOTP($email, $otp)) {
        $_SESSION['email'] = $email;
        header("Location: verify.php");
        exit();
    } else {
        echo "Error: OTP not sent. Try again.";
    }
}
?>
