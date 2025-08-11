<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$id = intval($_GET['id'] ?? 0);
$stmt = $pdoPrimary->prepare("SELECT encrypted_package FROM personal_info WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$row = $stmt->fetch();
if ($row) {
    $package = $row['encrypted_package'];
    $filename = "personal_info_$id.json";
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    echo $package;
    exit;
} else {
    die("Record not found.");
}
?>
