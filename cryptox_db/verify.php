<?php
require 'config.php';

$message = "";
if (isset($_GET['email']) && isset($_GET['token'])) {
    $email = $_GET['email'];
    $token = $_GET['token'];

    // Find unverified account that matches
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND token = ? AND is_verified = 0");
    $stmt->bind_param("ss", $email, $token);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        // Mark user as verified
        $update = $conn->prepare("UPDATE users SET is_verified = 1 WHERE email = ?");
        $update->bind_param("s", $email);
        $update->execute();
        $message = "✅ Your email has been verified! You can now <a href='login.php'>login</a>.";
    } else {
        $message = "❌ Invalid verification link or account already verified.";
    }
} else {
    $message = "❌ Invalid parameters.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Email Verification – CryptoX</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://fonts.googleapis.com/css2?family=Fira+Code&display=swap" rel="stylesheet">
  <style>
    body {
      background: #f5f7fa;
      font-family: 'Fira Code', monospace;
      margin: 0;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }
    .verify-box {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(8px);
      border-radius: 16px;
      padding: 40px;
      max-width: 500px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.05);
      text-align: center;
    }
    h2 {
      color: #343a40;
      font-size: 1.75rem;
      margin-bottom: 20px;
    }
    p {
      font-size: 1rem;
      color: #333;
    }
    a {
      color: #007bff;
      text-decoration: none;
    }
    a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="verify-box">
    <h2>📧 Email Verification</h2>
    <p><?= $message ?></p>
  </div>
</body>
</html>
