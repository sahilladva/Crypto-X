<?php
// D:\Xamp\htdocs\Checking\share.php
require_once __DIR__ . '/db_connect.php';  // defines $pdoPrimary
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['email'] = $_SESSION['email'] ?? 'Guest';
$sender = $_SESSION['email'];

// define your Symbols
$symbols = ['₿','Ξ','#','0xFF','0b1101','⛓️','🚀','%','$','🔒','💾','🔐','⚙️','📁'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>📤 Share Encrypted JSON</title>
  <!-- Bootstrap 5 -->
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
  >
  <!-- Fira Code -->
  <link
    href="https://fonts.googleapis.com/css2?family=Fira+Code&display=swap"
    rel="stylesheet"
  >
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
      color: #fff;
      padding: .75rem 1.5rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .sticky-header .btn {
      color: #fff;
      border-color: rgba(255,255,255,0.5);
      border-radius: .5rem;
    }
    .sticky-header .btn:hover {
      background: rgba(255,255,255,0.1);
    }
    .hero {
      text-align: center;
      padding: 2rem 1rem;
      animation: fadeInDown 0.6s ease-in-out;
    }
    @keyframes fadeInDown {
      0% { opacity: 0; transform: translateY(-20px); }
      100% { opacity: 1; transform: translateY(0); }
    }
    .module {
      margin-top: 1.5rem;
      padding: 2rem;
      background: #fff;
      border-radius: .75rem;
      box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    }
    .form-floating > .form-control,
    .form-floating > .form-select {
      border-radius: .5rem;
      padding: 1.25rem .75rem .25rem;
    }
    .btn-primary {
      background: #343a40;
      border: none;
      border-radius: .5rem;
      padding: .65rem 1.25rem;
      font-weight: 500;
    }
    .btn-primary:hover {
      background: #2a2a2a;
    }
    .btn-secondary {
      border-radius: .5rem;
      padding: .65rem 1.25rem;
      font-weight: 500;
    }
    .form-label {
      font-weight: 500;
    }
  </style>
</head>
<body>

  <div class="sticky-header">
    <span class="fs-5">CryptoX Dashboard</span>
    <span class="d-flex align-items-center">
      <?= htmlspecialchars($sender) ?>
      <a href="cryptox_db/logout.php" class="btn btn-sm btn-outline-light ms-3">
        Logout
      </a>
    </span>
  </div>

  <div class="container py-5">
    <!-- Hero -->
    <div class="hero">
      <h1 class="display-6">📤 Share Encrypted JSON</h1>
      <p class="text-muted">Send your encrypted payload securely</p>
    </div>

    <!-- Share Form Module -->
    <div class="module mx-auto" style="max-width: 600px;">
      <form action="share_upload.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="sender_email" value="<?= htmlspecialchars($sender) ?>">

        <div class="form-floating mb-3">
          <input type="email" class="form-control" id="receiver_email" name="receiver_email"
                 placeholder="Receiver Email" required>
          <label for="receiver_email">📧 Receiver Email</label>
        </div>

        <div class="mb-4">
          <label for="json_file" class="form-label">📁 Encrypted JSON File</label>
          <input class="form-control" type="file" id="json_file" name="json_file"
                 accept=".json" required>
        </div>

        <div class="form-floating mb-3">
          <input type="text" class="form-control" id="superkey" name="superkey"
                 placeholder="Superkey" required>
          <label for="superkey">🔑 Superkey</label>
        </div>

        <div class="form-floating mb-4">
          <textarea class="form-control" id="message" name="message"
                    placeholder="Message (optional)" style="height: 100px"></textarea>
          <label for="message">💬 Message (optional)</label>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-6">
            <div class="form-floating">
              <input type="number" class="form-control" id="max_accesses"
                     name="max_accesses" value="3" min="1" placeholder="Max Accesses">
              <label for="max_accesses">🔁 Max Accesses</label>
            </div>
          </div>
          <div class="col-6">
            <div class="form-floating">
              <select class="form-select" id="expiry_mins" name="expiry_mins">
                <option value="10">10 mins</option>
                <option value="20">20 mins</option>
                <option value="30">30 mins</option>
                <option value="60">60 mins</option>
              </select>
              <label for="expiry_mins">⏳ Expiry</label>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-100">
          🚀 Share Securely
        </button>
      </form>
    </div>

    <!-- Redirect to full history page -->
    <div class="text-center mt-5">
      <a href="history.php" class="btn btn-secondary">
        📜 View Share History
      </a>
    </div>
  </div>

  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
  ></script>
  <?php include 'footer.php'; ?>

</body>
</html>
