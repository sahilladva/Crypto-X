<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About CryptoX</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(45deg, #1e1e2f, #283048);
            color: #ffffff;
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 40px;
        }
        .project-container {
            max-width: 900px;
            margin: auto;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 0 15px rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-align: center;
        }
        .project-container:hover {
            transform: scale(1.02);
            box-shadow: 0 0 25px rgba(255, 255, 255, 0.4);
        }
        .project-title {
            font-size: 2rem;
            font-weight: bold;
            color: #00ffff;
            margin-bottom: 15px;
            text-transform: uppercase;
        }
        .project-desc {
            font-size: 1.2rem;
            color: #ffcc00;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        .highlight {
            color: #ff66cc;
            font-weight: bold;
        }
        .icon {
            font-size: 3rem;
            color: #ffcc00;
            margin-bottom: 15px;
        }
        .features {
            text-align: left;
            margin-top: 20px;
            font-size: 1.1rem;
            color: #ffffff;
        }
        .features li {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .features i {
            color: #00ffff;
            font-size: 1.5rem;
        }
        .footer {
            background: rgba(0, 0, 0, 0.8);
            padding: 20px;
            text-align: center;
            margin-top: 50px;
            color: #00ffff;
            font-size: 1rem;
            border-top: 2px solid #ffcc00;
            box-shadow: 0px -5px 10px rgba(255, 255, 255, 0.2);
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
    </style>
</head>
<body>

<?php
$projectTitle = "CryptoX - Secure Data Encryption";
$projectDescription = "CryptoX is an advanced encryption platform that allows users to securely encrypt and decrypt sensitive information. Built using modern cryptographic algorithms, it ensures high levels of security for text, files, and card details.";
$features = [
    "End-to-End Encryption using the latest algorithms",
    "User-Friendly Web Interface with a sleek UI",
    "Supports multiple data types: Text, Files, and Card Details",
    "Fast and Secure Authentication System",
    "Admin Panel for monitoring encrypted transactions",
    "Cross-Platform Accessibility",
    "Secure Key Storage for maximum protection"
];
?>

<div class="project-container">
    <i class="fas fa-lock icon"></i>
    <h1 class="project-title"><?php echo $projectTitle; ?></h1>
    <p class="project-desc"><?php echo $projectDescription; ?></p>
    
    <h3 class="project-title" style="font-size: 1.5rem; color: #ffcc00;">Key Features</h3>
    <ul class="features">
        <?php
        foreach ($features as $feature) {
            echo "<li><i class='fas fa-check-circle'></i> $feature</li>";
        }
        ?>
    </ul>
</div>

<!-- Footer -->
<div class="footer">
    <p>© 2025 CryptoX | Designed by <a href="mailto:sahil.ladva16739@sakec.ac.in"> Team CryptoX </a></p>
</div>

</body>
</html>
