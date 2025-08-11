<?php
require 'config.php';
require __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = $_POST["email"];
    $password = password_hash($_POST["password"], PASSWORD_BCRYPT);
    $token    = bin2hex(random_bytes(50));

    $stmt = $conn->prepare("INSERT INTO users (email, password, token) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $email, $password, $token);
    if ($stmt->execute()) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'sloinet7@gmail.com';
            $mail->Password   = 'yhif nyig tyhg tcnv'; // Use App Password
            $mail->SMTPSecure = 'tls';
            $mail->Port       = 587;

            $mail->setFrom('sloinet7@gmail.com', 'CryptoX');
            $mail->addAddress($email);

            $verifyLink = "http://localhost/Checking/cryptox_db/verify.php?email=" . urlencode($email) . "&token=" . $token;

            $mail->isHTML(true);
            $mail->Subject = 'CryptoX Email Verification';
            $mail->Body    = "Welcome to CryptoX!<br><br>Click below to verify:<br><a href='{$verifyLink}'>{$verifyLink}</a>";

            $mail->send();
            $message = "✅ Registration successful! Please verify your email.";
        } catch (Exception $e) {
            $message = "❌ Email failed: " . $mail->ErrorInfo;
        }
    } else {
        $message = "❌ Registration failed: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>CryptoX Register</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Fira+Code&display=swap" rel="stylesheet">
  <style>
    body {
      background: #f5f7fa;
      font-family: 'Fira Code', monospace;
      margin: 0;
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .register-box {
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(10px);
      padding: 40px;
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      max-width: 400px;
      animation: fadeIn 0.7s ease-in-out;
    }
    h2 {
      color: #343a40;
      text-align: center;
      margin-bottom: 20px;
    }
    input {
      width: 100%;
      padding: 12px;
      margin: 10px 0;
      border-radius: 8px;
      border: 1px solid #ccc;
      font-family: 'Fira Code', monospace;
    }
    .btn {
      background-color: #343a40;
      color: white;
      font-weight: bold;
      border: none;
      cursor: pointer;
      transition: background 0.3s;
    }
    .btn:hover {
      background-color: #212529;
    }
    .message {
      background: #e2f0cb;
      color: #3c763d;
      padding: 10px;
      border-radius: 8px;
      text-align: center;
      margin-bottom: 10px;
    }
    .link {
      text-align: center;
      margin-top: 10px;
      font-size: 0.9rem;
    }
    .link a {
      color: #007bff;
      text-decoration: none;
    }
    @keyframes fadeIn {
      0% {opacity: 0; transform: translateY(20px);}
      100% {opacity: 1; transform: translateY(0);}
    }
  </style>
</head>
<body>
  <div class="register-box">
    <h2>📝 Register for CryptoX</h2>
    <?php if ($message): ?>
      <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <form method="post">
      <input type="email" name="email" placeholder="📧 Email" required>
      <input type="password" name="password" placeholder="🔑 Password" required>
      <input type="submit" value="🚀 Register" class="btn">
    </form>
    <div class="link">
      Already registered? <a href="login.php">Login here</a>
    </div>
  </div>
  <?php include 'footer.php'; ?>

</body>
</html>
