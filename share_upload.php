<?php
// D:\Xamp\htdocs\Checking\share_upload.php

// Include DB connection from project root
require_once __DIR__ . '/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require_once __DIR__ . '/vendor/autoload.php';

$receiver   = $_POST['receiver_email'];
$sender     = $_POST['sender_email'];
$superkey   = $_POST['superkey'];
$max        = (int)$_POST['max_accesses'];
$message    = $_POST['message'] ?? '';
$expiry_min = (int)$_POST['expiry_mins'];

// Validate file upload
if (empty($_FILES['json_file']) || $_FILES['json_file']['error'] !== UPLOAD_ERR_OK) {
    die("File upload error.");
}
$file = $_FILES['json_file'];
$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if ($ext !== 'json') {
    die("Only .json files are allowed.");
}

// Prepare uploads directory
$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Move uploaded file
$uniqueName = uniqid() . '_' . basename($file['name']);
$targetPath = $uploadDir . $uniqueName;
if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    die("Failed to save file.");
}

// Insert into database
$stmt = $conn->prepare("
  INSERT INTO shared_data
    (sender_email, receiver_email, file_path, superkey, max_accesses, message, expire_at)
  VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))
");
$stmt->bind_param("ssssisi", $sender, $receiver, $uniqueName, $superkey, $max, $message, $expiry_min);
$stmt->execute();
$id = $stmt->insert_id;
$stmt->close();

// Build download link
$base = "http://{$_SERVER['HTTP_HOST']}" . dirname($_SERVER['PHP_SELF']);
$link = "{$base}/download.php?id={$id}&key=" . urlencode($superkey);

// Send email notification
try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'sloinet7@gmail.com';       // change to your SMTP user
    $mail->Password   = 'yhif nyig tyhg tcnv';      // change to your SMTP pass
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->setFrom('sloinet7@gmail.com', 'CryptoX');
    $mail->addAddress($receiver);
    $mail->isHTML(true);
    $mail->Subject = 'Encrypted JSON Shared with You';
    $mail->Body    = "
      <p><strong>{$sender}</strong> shared an encrypted JSON file.</p>
      <p><b>Superkey:</b> {$superkey}</p>
      <p><b>Message:</b> {$message}</p>
      <p><b>Max Downloads:</b> {$max}</p>
      <p><b>Expires In:</b> {$expiry_min} minutes</p>
      <p><a href='{$link}'>🔗 Download Here</a></p>
    ";
    $mail->send();
} catch (Exception $e) {
    // Optionally log $e->getMessage()
}

// Redirect back with link alert
echo "<script>
  alert('Shared successfully!\\nDownload link:\\n{$link}');
  window.location = 'share.php';
</script>";
