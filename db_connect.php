<?php
// D:\Xamp\htdocs\Checking\db_connect.php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "secure_share";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}
// echo "DB connected successfully!";
?>
