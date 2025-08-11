<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CryptoX Team</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(45deg, #1e1e2f, #283048);
            color: #ffffff;
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 40px 80px; /* Increased side spacing */
        }
        .section-title {
            text-align: center;
            font-size: 2rem;
            color: #00ffff;
            margin-bottom: 30px;
            text-transform: uppercase;
            font-weight: bold;
        }
        .team-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px; /* Increased gap between cards */
            justify-content: center;
            padding: 30px;
        }
        .team-card {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            display: flex;
            align-items: center;
            gap: 20px;
            height: 180px; /* Increased height */
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 0 15px rgba(255, 255, 255, 0.2);
        }
        .team-card:hover {
            transform: scale(1.05);
            box-shadow: 0 0 25px rgba(255, 255, 255, 0.4);
        }
        .team-img {
            width: 120px; /* Bigger Image */
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #00ffff;
        }
        .team-info {
            text-align: left;
            flex: 1;
        }
        .team-name {
            font-size: 1.5rem;
            font-weight: bold;
            color: #00ffcc;
        }
        .team-desc {
            font-size: 1rem;
            color: #ffcc00;
            margin: 10px 0;
        }
        .team-email {
            font-size: 1rem;
            color: #ff66cc;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s;
        }
        .team-email:hover {
            color: #ffcc00;
        }
        /* Guide Section */
        .guide-container {
            display: flex;
            justify-content: center;
            margin-top: 50px;
        }
        .guide-card {
            background: rgba(255, 105, 180, 0.2);
            border: 2px solid #ff66cc;
            padding: 30px;
            display: flex;
            align-items: center;
            gap: 20px;
            width: 70%; /* Increased width */
            text-align: left;
            border-radius: 15px;
            height: 200px; /* Increased height */
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .guide-card:hover {
            transform: scale(1.05);
            box-shadow: 0 0 25px rgba(255, 255, 255, 0.4);
        }
        /* Footer Styling */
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
        @media (max-width: 768px) {
            body {
                padding: 20px;
            }
            .team-container {
                grid-template-columns: 1fr;
            }
            .guide-card {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<h2 class="section-title">🚀 CryptoX Team</h2>

<!-- Team Members Section -->
<h3 class="section-title" style="font-size: 1.5rem; color: #ffcc00;">👨‍💻 Team Members</h3>
<div class="team-container">
    <?php
        $teamMembers = [
            ["image1.jpg", "Kush Milan Shah", "Databases | Cryptography | Blockchain", "kush.shah16693@sakec.ac.in"],
            ["image2.jpg", "Sahil Mansukhbhai Ladva", "Data Mining | Databases", "sahil.ladva16739@sakec.ac.in"],
            ["image3.png", "Parth Jignesh Vasant", "Networking | IoT | Cybersecurity", "parth.vasant16543@sakec.ac.in"],
            ["image4.png", "Chinmay Ravindra Shirodkar", "Databases | Cloud Computing | Web Apps", "chinmay.shirodkar16908@sakec.ac.in"]
        ];
        
        $imagePath = "http://localhost/Checking/Image/";

        foreach ($teamMembers as $member) {
            echo '
            <div class="team-card">
                <img src="' . $imagePath . $member[0] . '" alt="' . $member[1] . '" class="team-img">
                <div class="team-info">
                    <h3 class="team-name">' . $member[1] . '</h3>
                    <p class="team-desc">' . $member[2] . '</p>
                    <a href="mailto:' . $member[3] . '" class="team-email"><i class="fas fa-envelope"></i> ' . $member[3] . '</a>
                </div>
            </div>';
        }
    ?>
</div>

<!-- Guide Section -->
<h3 class="section-title" style="font-size: 1.5rem; color: #ff6699;">🎓 Guided By</h3>
<div class="guide-container">
    <?php
        $guide = [
            ["image5.png", "Dr. Pinki Prakash Vishwakarma", "Ph.D. | Data Mining | Secure Transactions", "pinki.vishwakarma@sakec.ac.in"]
        ];

        foreach ($guide as $g) {
            echo '
            <div class="guide-card">
                <img src="' . $imagePath . $g[0] . '" alt="' . $g[1] . '" class="team-img">
                <div class="team-info">
                    <h3 class="team-name" style="color: #ff6699;">' . $g[1] . '</h3>
                    <p class="team-desc">' . $g[2] . '</p>
                    <a href="mailto:' . $g[3] . '" class="team-email"><i class="fas fa-envelope"></i> ' . $g[3] . '</a>
                </div>
            </div>';
        }
    ?>
</div>

<!-- Footer -->
<div class="footer">
    <p>📜 Project by <b>Kush Milan Shah, Sahil Mansukhbhai Ladva, Parth Jignesh Vasant, Chinmay Ravindra Shirodkar</b> under the guidance of <b>Dr. Pinki Prakash Vishwakarma</b></p>
    <p>© 2025 CryptoX | Designed by <a href="mailto:sahil.ladva16739@sakec.ac.in">SAKEC Students</a></p>
</div>

</body>
</html>
