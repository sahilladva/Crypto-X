<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';

$success = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = htmlspecialchars($_POST["name"]);
    $email = htmlspecialchars($_POST["email"]);
    $message = htmlspecialchars($_POST["message"]);

    $mail = new PHPMailer(true);

    try {
        // SMTP Config
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'sloinet7@gmail.com'; // Your email
        $mail->Password   = 'yhif nyig tyhg tcnv'; // App password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('sloinet7@gmail.com', 'CryptoX Contact');
        $mail->addAddress('sloinet7@gmail.com'); // Your inbox

        $mail->isHTML(true);
        $mail->Subject = 'New Contact Form Submission - CryptoX';
        $mail->Body    = "
            <h2>Contact Form Submission</h2>
            <p><strong>Name:</strong> {$name}</p>
            <p><strong>Email:</strong> {$email}</p>
            <p><strong>Message:</strong><br>{$message}</p>
        ";

        $mail->send();
        $success = "Your message has been sent successfully! 🚀";
    } catch (Exception $e) {
        $error = "Oops! Mailer Error: {$mail->ErrorInfo} ❌";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Us - CryptoX</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(45deg, #1e1e2f, #283048);
            color: #ffffff;
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 40px;
        }
        .contact-container {
            max-width: 900px;
            margin: auto;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 0 15px rgba(41, 53, 38, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-align: center;
        }
        .contact-container:hover {
            transform: scale(1.02);
            box-shadow: 0 0 25px rgba(255, 255, 255, 0.4);
        }
        .contact-title {
            font-size: 2rem;
            font-weight: bold;
            color: #00ffff;
            margin-bottom: 15px;
            text-transform: uppercase;
        }
        .contact-info {
            font-size: 1.2rem;
            color: #ffcc00;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        .contact-form input, .contact-form textarea {
            width: 90%;
            padding: 12px;
            margin: 10px 0;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            background: rgb(0, 0, 0);
            color: #fff;
            transition: 0.3s;
        }
        .contact-form input:focus, .contact-form textarea:focus {
            outline: none;
            background: rgba(0, 0, 0, 0.86);
        }
        .contact-form button {
            background: #00ffff;
            color: #1e1e2f;
            border: none;
            padding: 12px 25px;
            font-size: 1.2rem;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s;
        }
        .contact-form button:hover {
            background: #ffcc00;
            color: #1e1e2f;
        }
        .footer {
            background: rgba(0, 0, 0, 0.8);
            padding: 20px;
            text-align: center;
            margin-top: 50px;
            color: #00ffff;
            font-size: 1rem;
            border-top: 2px solid #ffcc00;
            box-shadow: 0px -5px 10px rgba(241, 235, 235, 0.58);
        }
        .footer a {
            color: #ff66cc;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s;
        }
        .footer a:hover {
            color: #ffcc00;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
            font-weight: bold;
            width: 90%;
            margin: 10px auto;
        }
        .alert-success {
            background-color: #00c853;
            color: white;
        }
        .alert-error {
            background-color: #ff4444;
            color: white;
        }
    </style>
</head>
<body>

<div class="contact-container">
    <h1 class="contact-title">Contact Us</h1>
    <p class="contact-info">
        <i class="fas fa-envelope"></i> Email: <a href="mailto:sloinet7@gmail.com" style="color: #ffcc00;">support@cryptox.com</a><br>
        <i class="fas fa-phone"></i> Phone: +91 9869959401<br>
        <i class="fas fa-phone"></i> Phone: +91 9765669362<br>
        <i class="fas fa-map-marker-alt"></i> Address: Shah & Anchor Kutchhi Engineering College, Mumbai, India
    </p>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php elseif ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <form action="" method="POST" class="contact-form">
        <input type="text" name="name" placeholder="Your Name" required>
        <input type="email" name="email" placeholder="Your Email" required>
        <textarea name="message" rows="5" placeholder="Your Message" required></textarea>
        <button type="submit"><i class="fas fa-paper-plane"></i> Send Message</button>
    </form>
</div>

<!-- Footer -->
<div class="footer">
    <p>© 2025 CryptoX | Designed by <a href="mailto:sahil.ladva16739@sakec.ac.in"> Team CryptoX </a></p>
</div>

</body>
</html>
