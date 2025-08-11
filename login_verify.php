<?php
// login_verify.php – Step 2: Verify the OTP sent to the user's email
session_start();
require_once 'config.php';

// Ensure that a login email was set from login.php
if (!isset($_SESSION['login_email'])) {
    header("Location: login.php");
    exit;
}

$email = $_SESSION['login_email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputOtp = trim($_POST['otp'] ?? '');
    
    if ($inputOtp === '') {
        $error = "Please enter the OTP.";
    } else {
        $stmt = $pdoPrimary->prepare("SELECT id, otp FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && $user['otp'] === $inputOtp) {
            // Login successful – set the user session and clear the temporary email session
            $_SESSION['user_id'] = $user['id'];
            unset($_SESSION['login_email']);
            header("Location: index.php");
            exit;
        } else {
            $error = "Invalid OTP. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Verify OTP - ECryptography</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
  <h2>Verify OTP</h2>
  <p>An OTP was sent to your email: <strong><?= htmlspecialchars($email) ?></strong></p>
  <?php if (!empty($error)) : ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <form method="POST" action="login_verify.php">
      <div class="mb-3">
          <label class="form-label">Enter OTP</label>
          <input type="text" name="otp" class="form-control" pattern="\d{6}" maxlength="6" required>
      </div>
      <button type="submit" class="btn btn-success">Verify OTP</button>
  </form>
</div>
</body>
</html>
