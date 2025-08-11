<?php
// D:\Live\htdocs\Checking\history.php
include 'db_connect.php';
session_start();
$user = $_SESSION['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Share History</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Fira+Code&display=swap" rel="stylesheet">
  <style>
    body {
      background: #f5f7fa;
      font-family: 'Fira Code', monospace;
      color: #343a40;
      margin: 0;
    }

    .sticky-header {
      position: sticky;
      top: 0;
      z-index: 1030;
      background: #343a40;
      color: #ffffff;
      padding: 0.85rem 1.75rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      font-family: 'Fira Code', monospace;
      transition: all 0.3s ease-in-out;
    }

    .sticky-header:hover {
      background-color: #2c2f34;
      box-shadow: 0 6px 14px rgba(0, 0, 0, 0.2);
    }

    .sticky-header .btn {
      background: transparent;
      color: #ffffff;
      border: 1px solid rgba(255, 255, 255, 0.3);
      border-radius: 0.5rem;
      padding: 0.4rem 1rem;
      font-weight: 500;
      font-size: 0.875rem;
      cursor: pointer;
      transition: all 0.25s ease;
      text-decoration: none;
    }

    .sticky-header .btn:hover {
      background: rgba(255, 255, 255, 0.1);
      transform: translateY(-1px);
      box-shadow: 0 2px 6px rgba(255, 255, 255, 0.2);
    }

    .fade-in {
      animation: fadeIn 0.6s ease-in-out;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
  </style>
</head>
<body class="bg-gray-100">

  <!-- Sticky Header -->
  <div class="sticky-header">
    <h1 class="text-lg font-semibold">🔐 Encryption History</h1>
    <a href="logout.php" class="btn">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="max-w-5xl mx-auto bg-white p-6 mt-6 rounded-xl shadow-xl fade-in">
    <h2 class="text-2xl font-bold mb-4 text-purple-600">📜 Share History</h2>

    <div class="overflow-x-auto">
      <table class="w-full table-auto text-sm text-center border border-gray-200">
        <thead>
          <tr class="bg-gray-200 text-gray-700">
            <th class="p-2 border">Receiver</th>
            <th class="p-2 border">File</th>
            <th class="p-2 border">Used / Max</th>
            <th class="p-2 border">Expires In</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $stmt = $conn->prepare("
              SELECT *,
                TIMESTAMPDIFF(MINUTE, created_at, NOW()) AS minutes_passed,
                TIMESTAMPDIFF(MINUTE, NOW(), expire_at) AS expires_in
              FROM shared_data
              WHERE sender_email = ?
              ORDER BY created_at DESC
            ");
            $stmt->bind_param("s", $user);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()):
              $exp = $r['expires_in'];
              $expLabel = $exp > 0 ? "{$exp} min" : "<span class='text-red-600 font-semibold'>Expired</span>";
          ?>
          <tr class="hover:bg-gray-100">
            <td class="p-2 border"><?= htmlspecialchars($r['receiver_email']) ?></td>
            <td class="p-2 border"><?= htmlspecialchars($r['file_path']) ?></td>
            <td class="p-2 border"><?= $r['accesses_used'] ?> / <?= $r['max_accesses'] ?></td>
            <td class="p-2 border"><?= $expLabel ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php include 'footer.php'; ?>

</body>
</html>
