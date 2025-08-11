<?php
// D:\Xamp\htdocs\Checking\download.php
include 'db_connect.php';

$id  = isset($_GET['id'])  ? (int)$_GET['id'] : 0;
$key = $_GET['key'] ?? '';

// Fetch record
$stmt = $conn->prepare("SELECT * FROM shared_data WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    die("Invalid file ID.");
}

// Time expiry check
if (new DateTime() > new DateTime($row['expire_at'])) {
    die("Link expired. Contact owner.");
}

// Superkey check
if ($row['superkey'] !== $key) {
    die("Invalid superkey.");
}

// Access count check
if ($row['accesses_used'] >= $row['max_accesses']) {
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
        <title>Download Limit Reached</title>
        <link href="https://fonts.googleapis.com/css2?family=Fira+Code&display=swap" rel="stylesheet">
        <style>
            body {
                margin: 0;
                padding: 0;
                height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                background-color: #f5f7fa;
                font-family: 'Fira Code', monospace;
            }
            .card {
                background: white;
                border-radius: 20px;
                padding: 2rem;
                width: 90%;
                max-width: 400px;
                text-align: center;
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
                animation: floatIn 0.6s ease;
                transform: perspective(800px) rotateX(8deg) rotateY(-8deg);
            }
            .card h1 {
                color: #e3342f;
                font-size: 1.5rem;
                margin-bottom: 1rem;
            }
            .card p {
                color: #333;
                font-size: 1rem;
                margin-bottom: 1.5rem;
            }
            .card a {
                display: inline-block;
                background-color: #343a40;
                color: white;
                text-decoration: none;
                padding: 0.6rem 1.2rem;
                border-radius: 8px;
                transition: background 0.3s ease;
            }
            .card a:hover {
                background-color: #1d2124;
            }
            @keyframes floatIn {
                from {
                    opacity: 0;
                    transform: perspective(800px) scale(0.85) rotateX(30deg) rotateY(-30deg);
                }
                to {
                    opacity: 1;
                    transform: perspective(800px) rotateX(8deg) rotateY(-8deg);
                }
            }
            @media (max-width: 480px) {
                .card {
                    transform: none;
                    animation: none;
                }
            }
        </style>
    </head>
    <body>
        <div class="card">
            <h1>⚠️ Download Limit Reached</h1>
            <p>You have exceeded the maximum number of allowed downloads for this file.</p>
            <a href="index.php">← Back to Dashboard</a>
        </div>
    </body>
    </html>
    HTML;
    exit;
}


// Increment counter
$stmt = $conn->prepare("UPDATE shared_data SET accesses_used = accesses_used + 1 WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

// Serve file
$path = __DIR__ . '/uploads/' . $row['file_path'];
if (!file_exists($path)) {
    die("File not found on server.");
}
header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="' . basename($path) . '"');
readfile($path);
exit;
?>
