

<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php'; // Must define $pdoPrimary and $pdoBackup

// For testing without login, uncomment the next line:
// $_SESSION['user_id'] = 1;
 $_SESSION['user_id'] = 1;  // Assign a default user ID
 $_SESSION['loggedin'] = true;
$keysDir = __DIR__ . '/keys';
if (!file_exists($keysDir)) {
    mkdir($keysDir, 0755, true);
}

/* ---------- Fallback for sodium ---------- */
if (!defined('SODIUM_CRYPTO_STREAM_CHACHA20_NONCEBYTES')) {
    define('SODIUM_CRYPTO_STREAM_CHACHA20_NONCEBYTES', 16);
}
if (!function_exists('sodium_crypto_stream_chacha20_xor')) {
    function sodium_crypto_stream_chacha20_xor($data, $nonce, $key) {
        $cipher = 'chacha20';
        if (!in_array($cipher, openssl_get_cipher_methods())) {
            die("Fallback error: ChaCha20 not available in OpenSSL.");
        }
        // We use OpenSSL here for fallback as well.
        return openssl_encrypt($data, $cipher, $key, OPENSSL_RAW_DATA, $nonce);
    }
}

/* ---------- Helper Functions ---------- */
function base64_encode_str($data) {
    return base64_encode($data);
}
function base64_decode_str($data) {
    return base64_decode($data);
}
function computeHmac($data, $key) {
    return hash_hmac('sha256', $data, $key, true);
}

/* ---------- Encryption/Decryption Functions ---------- */
/* dualEncrypt():
   - For binary data (files): uses AES-256-CTR with a dynamic IV.
   - For text data: splits the text into chunks and encrypts using two different algorithms.
*/
function dualEncrypt($data, $key, $chunkSize = 64, $isBinary = false, $filename = "") {
    $salt = random_bytes(16);
    $derived_key = hash_hmac('sha256', $key, $salt, true);
    if ($isBinary) {
        $ivLength = openssl_cipher_iv_length("aes-256-ctr");
        $iv = random_bytes($ivLength);
        $encrypted = openssl_encrypt($data, "aes-256-ctr", $derived_key, OPENSSL_RAW_DATA, $iv);
        $pkg = [
            "salt"      => base64_encode($salt),
            "iv"        => base64_encode($iv),
            "encrypted" => base64_encode($encrypted),
            "is_binary" => true,
            "filename"  => $filename
        ];
        $raw = json_encode($pkg, JSON_UNESCAPED_SLASHES);
        $pkg["hmac"] = base64_encode(computeHmac($raw, $derived_key));
        return json_encode($pkg, JSON_PRETTY_PRINT);
    } else {
        $chunks = str_split($data, $chunkSize);
        $N = count($chunks);
        $encrypted = [];
        $half = (int)floor($N / 2);
        for ($i = 0; $i < $N; $i++) {
            if ($i < $half) {
                $algo = "chacha20";
                $nonce = random_bytes(SODIUM_CRYPTO_STREAM_CHACHA20_NONCEBYTES);
                // Using OpenSSL for chacha20 as fallback.
                $ciphertext = openssl_encrypt($chunks[$i], "chacha20", $derived_key, OPENSSL_RAW_DATA, $nonce);
            } else {
                $algo = "aes_ctr";
                $ivLength = openssl_cipher_iv_length("aes-256-ctr");
                $nonce = random_bytes($ivLength);
                $ciphertext = openssl_encrypt($chunks[$i], "aes-256-ctr", $derived_key, OPENSSL_RAW_DATA, $nonce);
            }
            $encrypted[] = [
                "algo" => $algo,
                "nonce" => base64_encode($nonce),
                "ciphertext" => base64_encode($ciphertext)
            ];
        }
        $pkg = [
            "salt"         => base64_encode($salt),
            "chunks"       => $encrypted,
            "total_chunks" => $N,
            "chunk_size"   => $chunkSize,
            "is_binary"    => false
        ];
        $raw = json_encode($pkg, JSON_UNESCAPED_SLASHES);
        $pkg["hmac"] = base64_encode(computeHmac($raw, $derived_key));
        return json_encode($pkg, JSON_PRETTY_PRINT);
    }
}

function dualDecrypt($jsonPkg, $key) {
    $pkg = json_decode($jsonPkg, true);
    if (!$pkg) {
        return "Invalid JSON package: " . json_last_error_msg();
    }
    if (!isset($pkg["salt"])) {
        return "Salt missing in package.";
    }
    $salt = base64_decode($pkg["salt"]);
    $derived_key = hash_hmac('sha256', $key, $salt, true);
    $hmacProvided = $pkg["hmac"] ?? "";
    if ($pkg["is_binary"] === true) {
        $pkgForHmac = [
            "salt"      => $pkg["salt"],
            "iv"        => $pkg["iv"],
            "encrypted" => $pkg["encrypted"],
            "is_binary" => true,
            "filename"  => $pkg["filename"] ?? ""
        ];
        $raw = json_encode($pkgForHmac, JSON_UNESCAPED_SLASHES);
        $hmacComputed = base64_encode(computeHmac($raw, $derived_key));
        if (!hash_equals($hmacComputed, $hmacProvided)) {
            return "HMAC verification failed!";
        }
        $iv = base64_decode($pkg["iv"]);
        $encrypted = base64_decode($pkg["encrypted"]);
        return openssl_decrypt($encrypted, "aes-256-ctr", $derived_key, OPENSSL_RAW_DATA, $iv);
    } else {
        $pkgForHmac = [
            "salt"         => $pkg["salt"],
            "chunks"       => $pkg["chunks"],
            "total_chunks" => $pkg["total_chunks"],
            "chunk_size"   => $pkg["chunk_size"],
            "is_binary"    => false
        ];
        $raw = json_encode($pkgForHmac, JSON_UNESCAPED_SLASHES);
        $hmacComputed = base64_encode(computeHmac($raw, $derived_key));
        if (!hash_equals($hmacComputed, $hmacProvided)) {
            return "HMAC verification failed!";
        }
        $chunks = $pkg["chunks"];
        $plaintext = "";
        $N = count($chunks);
        $half = (int)floor($N / 2);
        for ($i = 0; $i < $N; $i++) {
            $nonce = base64_decode($chunks[$i]["nonce"]);
            $ciphertext = base64_decode($chunks[$i]["ciphertext"]);
            if ($chunks[$i]["algo"] === "chacha20") {
                $plaintext .= openssl_decrypt($ciphertext, "chacha20", $derived_key, OPENSSL_RAW_DATA, $nonce);
            } else {
                $plaintext .= openssl_decrypt($ciphertext, "aes-256-ctr", $derived_key, OPENSSL_RAW_DATA, $nonce);
            }
        }
        return $plaintext;
    }
}

/* ---------- Download Handlers ---------- */
if (isset($_GET['download_general'])) {
    $msgId = intval($_GET['download_general']);

    // Check if message has already been downloaded
    $stmt = $pdoPrimary->prepare("SELECT encrypted_package, downloaded FROM messages WHERE id = ?");
    $stmt->execute([$msgId]);
    $row = $stmt->fetch();
    

    if ($row) {
        if ($row['downloaded']) {
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>File Already Downloaded</title>
        <link href="https://fonts.googleapis.com/css2?family=Fira+Code&display=swap" rel="stylesheet">
        <style>
            * {
                box-sizing: border-box;
                margin: 0;
                padding: 0;
            }
            body {
                height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                background: #f5f7fa;
                font-family: 'Fira Code', monospace;
            }
            .card {
                background: #fff;
                border-radius: 20px;
                padding: 2rem;
                max-width: 400px;
                width: 90%;
                text-align: center;
                box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
                transform: perspective(600px) rotateX(6deg) rotateY(-6deg);
                animation: popIn 0.6s ease-out;
            }
            .card h1 {
                font-size: 1.6rem;
                color: #d9534f;
                margin-bottom: 0.5rem;
            }
            .card p {
                font-size: 1rem;
                color: #333;
                margin-bottom: 1.5rem;
            }
            .card a {
                text-decoration: none;
                padding: 0.6rem 1.2rem;
                background-color: #343a40;
                color: #fff;
                border-radius: 8px;
                transition: background 0.3s ease;
            }
            .card a:hover {
                background-color: #212529;
            }
            @keyframes popIn {
                0% {
                    opacity: 0;
                    transform: perspective(600px) scale(0.8) rotateX(20deg) rotateY(-20deg);
                }
                100% {
                    opacity: 1;
                    transform: perspective(600px) rotateX(6deg) rotateY(-6deg);
                }
            }
            @media (max-width: 500px) {
                .card {
                    transform: none;
                    animation: none;
                }
            }
            
        </style>
        
    </head>
    <body>
        <div class="card">
            <h1>⚠️ Already Downloaded</h1>
            <p>This file has already been downloaded once and is no longer available.</p>
            <a href="index.php">← Back to Dashboard</a>
        </div>
    </body>
    </html>
    HTML;
    exit;
}


        $package = $row['encrypted_package'];
        $filename = "encrypted_message_$msgId.json";

        // Mark as downloaded
        $updateStmt = $pdoPrimary->prepare("UPDATE messages SET downloaded = 1 WHERE id = ?");
        $updateStmt->execute([$msgId]);

        // Send file to user
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="'.$filename.'"');
        echo $package;
        exit;

    } else {
        die("❌ Message not found.");
    }
}


/* ---------- Process Form Submissions ---------- */
$feedback = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['module'])) {
    // GENERAL MODULE ENCRYPTION
    if ($_POST['module'] === 'general') {
        $isBinary = false;
        $data = "";
        $originalFilename = "";
        if (isset($_FILES['input_file']) && $_FILES['input_file']['error'] === UPLOAD_ERR_OK) {
            $data = file_get_contents($_FILES['input_file']['tmp_name']);
            $originalFilename = $_FILES['input_file']['name'];
            $isBinary = true;
        } else {
            $data = $_POST['plaintext'] ?? "";
            $isBinary = (isset($_POST['is_binary']) && $_POST['is_binary'] == "1");
        }
        $title = trim($_POST['title'] ?? '');
        $userKey = trim($_POST['master_key'] ?? '');
        if ($data === "") {
            $feedback = 'General Module: Please provide data (text or file)!';
        } else {
            $superkey_bin = ($userKey === "") ? random_bytes(32) : hash('sha256', $userKey, true);
            $superkey_hex = bin2hex($superkey_bin);
            $keyFile = $keysDir . '/superkey_' . time() . '_' . bin2hex(random_bytes(4)) . '.key';
            file_put_contents($keyFile, $superkey_hex);
            $encryptedPackage = dualEncrypt($data, $superkey_bin, 64, $isBinary, $originalFilename);
            $stmt = $pdoPrimary->prepare("INSERT INTO messages (operation, title, encrypted_package, superkey, superkey_file) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute(["Encryption", $title, $encryptedPackage, $superkey_hex, $keyFile]);
            $primaryId = $pdoPrimary->lastInsertId();
            $stmt2 = $pdoBackup->prepare("INSERT INTO messages (operation, title, encrypted_package, superkey, superkey_file) VALUES (?, ?, ?, ?, ?)");
            $stmt2->execute(["Encryption", $title, $encryptedPackage, $superkey_hex, $keyFile]);
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="encrypted_message.json"');
            echo $encryptedPackage;
            exit;
        }
    }
    // GENERAL MODULE DECRYPTION
    elseif ($_POST['module'] === 'general_decrypt') {
        $jsonData = "";
        if (isset($_FILES['json_file']) && $_FILES['json_file']['error'] === UPLOAD_ERR_OK) {
            $jsonData = file_get_contents($_FILES['json_file']['tmp_name']);
        } else {
            $jsonData = $_POST['json_text'] ?? "";
        }
        $superkey_hex = trim($_POST['superkey'] ?? "");
        if ($jsonData === "" || $superkey_hex === "") {
            $feedback = 'General Module: Please provide the JSON and superkey!';
        } else {
            $key = hex2bin($superkey_hex);
            $result = dualDecrypt($jsonData, $key);
            $pkg = json_decode($jsonData, true);
            if (isset($pkg["is_binary"]) && $pkg["is_binary"] === true && isset($pkg["filename"])) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($pkg["filename"]) . '"');
                echo $result;
                exit;
            } else {
                $feedback = "Decrypted General Data:\n" . $result;
            }
        }
    }
    
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CryptoX Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Fira+Code&display=swap" rel="stylesheet">
  <?php
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }
  require 'config.php';

  // handle encrypt/decrypt submissions here and set $feedback if needed…
?>
<!DOCTYPE html>
<html lang="en">
<head>

  
  <meta charset="UTF-8">
  <title>🔐 CryptoX Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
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
  /* Disable text selection on the entire page */
  body {
    -webkit-user-select: none; /* Safari */
    -moz-user-select: none;    /* Firefox */
    -ms-user-select: none;     /* IE10+/Edge */
    user-select: none;         /* Standard */
  }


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
      padding: 2.5rem 1rem;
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
    .nav-tabs .nav-link {
      color: #343a40;
      font-weight: 500;
      border: none;
      padding: .75rem 1rem;
      border-radius: .5rem .5rem 0 0;
      margin-right: .25rem;
      background: #e9ecef;
      transition: background .2s;
    }
    .nav-tabs .nav-link:hover {
      background: #dee2e6;
    }
    .nav-tabs .nav-link.active {
      background: #fff;
      box-shadow: inset 0 -2px 0 #343a40;
    }
    .container-scrollable {
      max-height: calc(100vh - 140px);
      overflow-y: auto;
      padding: 1rem;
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
    .btn-success {
      border-radius: .5rem;
      padding: .65rem 1.25rem;
      font-weight: 500;
    }
    .alert {
      border-radius: .5rem;
      font-size: .95rem;
    }
  </style>
</head>
<body>

  <div class="sticky-header">
    <span class="fs-5">CryptoX Dashboard</span>
    <span class="d-flex align-items-center">
      <?= isset($_SESSION['email'])
           ? htmlspecialchars($_SESSION['email'])
           : 'Guest' ?>
      <a href="cryptox_db/logout.php" class="btn btn-sm btn-outline-light ms-3">
        Logout
      </a>
    </span>
  </div>

  <div class="container-scrollable">
    <div class="container">

      <!-- Hero -->
      <div class="hero">
        <h1 class="display-6">Welcome to CryptoX</h1>
        <p class="lead">General Operations, Secure and Simplified</p>
      </div>

      <!-- Tabs -->
      <ul class="nav nav-tabs justify-content-center" id="mainTabs" role="tablist">
        <li class="nav-item">
          <button class="nav-link active" id="encrypt-tab"
                  data-bs-toggle="tab" data-bs-target="#encrypt" type="button">
            Encrypt
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link" id="decrypt-tab"
                  data-bs-toggle="tab" data-bs-target="#decrypt" type="button">
            Decrypt
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link" id="history-tab"
                  data-bs-toggle="tab" data-bs-target="#history" type="button">
            History
          </button>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="share.php">Share</a>
        </li>
      </ul>

      <div class="tab-content">
        <!-- Encrypt -->
        <div class="tab-pane fade show active" id="encrypt">
          <div class="module">
            <form action="index.php" method="post" enctype="multipart/form-data">
              <input type="hidden" name="module" value="general">
              
              <div class="form-floating mb-3">
                <input type="text" class="form-control" id="title" name="title"
                       placeholder="Title" required>
                <label for="title">Title</label>
              </div>

              <div class="form-floating mb-3">
                <textarea class="form-control" id="plaintext" name="plaintext"
                          placeholder="Enter text to encrypt" style="height: 120px"></textarea>
                <label for="plaintext">Plaintext</label>
              </div>

              <div class="mb-3">
                <label for="input_file" class="form-label">Upload a File</label>
                <input class="form-control" type="file" id="input_file" name="input_file">
              </div>

              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" id="isBinaryCheck"
                       name="is_binary">
                <label class="form-check-label" for="isBinaryCheck">
                  Treat as Binary
                </label>
              </div>

              <div class="form-floating mb-4">
                <input type="password" class="form-control" id="master_key"
                       name="master_key" placeholder="Optional passphrase">
                <label for="master_key">Passphrase (optional)</label>
              </div>

              <button type="submit" class="btn btn-primary w-100">
                Encrypt Data
              </button>
            </form>
          </div>
        </div>

        <!-- Decrypt -->
        <div class="tab-pane fade" id="decrypt">
          <div class="module">
            <form action="index.php" method="post" enctype="multipart/form-data">
              <input type="hidden" name="module" value="general_decrypt">

              <div class="mb-3">
                <label for="json_file" class="form-label">Upload Encrypted File</label>
                <input class="form-control" type="file" id="json_file" name="json_file">
              </div>

              <div class="form-floating mb-3">
                <textarea class="form-control" id="json_text" name="json_text"
                          placeholder="Or paste encrypted JSON"
                          style="height: 140px"></textarea>
                <label for="json_text">Or Paste JSON</label>
              </div>

              <div class="form-floating mb-4">
                <input type="text" class="form-control" id="superkey" name="superkey"
                       placeholder="Superkey (hex)" required>
                <label for="superkey">Superkey (hex)</label>
              </div>

              <button type="submit" class="btn btn-success w-100">
                Decrypt
              </button>
            </form>
          </div>
        </div>

        <!-- History -->
        <div class="tab-pane fade" id="history">
          <div class="module">
            <h5>Your History</h5>
            <?php
              $rows = $pdoPrimary
                ->query("SELECT id, operation, title, superkey, created_at FROM messages ORDER BY created_at DESC")
                ->fetchAll();
              if ($rows): ?>
                <div class="table-responsive">
                  <table class="table table-bordered align-middle">
                    <thead class="table-light">
                      <tr>
                        <th>ID</th>
                        <th>Op</th>
                        <th>Title</th>
                        <th>Superkey</th>
                        <th>Created</th>
                        
                        <th>Download</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach($rows as $r): 
                        $mask = substr($r['superkey'],0,4)
                              . str_repeat('•', strlen($r['superkey'])-8)
                              . substr($r['superkey'],-4);
                      ?>
                        <tr>
                          <td><?= $r['id'] ?></td>
                          <td><?= htmlspecialchars($r['operation']) ?></td>
                          <td><?= htmlspecialchars($r['title']) ?></td>
                          <td>
                            <input type="hidden" id="superkey_<?= $r['id'] ?>"
                                   value="<?= $r['superkey'] ?>">
                            <button onclick="copySuperkey(<?= $r['id'] ?>)"
                                    class="btn btn-outline-secondary btn-sm copy-btn">
                              📋 Copy
                            </button>
                          </td>
                          <td><?= $r['created_at'] ?></td>
                          <td>
                            <a href="?download_general=<?= $r['id'] ?>"
                               class="btn btn-info btn-sm">
                              ⬇️
                            </a>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php else: ?>
                <p class="text-muted">No records found.</p>
              <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if (!empty($feedback)): ?>
        <div class="alert alert-info mt-4">
          <pre class="mb-0"><?= htmlspecialchars($feedback) ?></pre>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <script>
    function copySuperkey(id) {
      const val = document.getElementById('superkey_' + id).value;
      navigator.clipboard.writeText(val)
        .then(() => alert('Superkey copied to clipboard'));
    }
  </script>
  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
  ></script>
  <script>
  document.addEventListener('contextmenu', e => e.preventDefault());

  document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.shiftKey && e.key.toLowerCase() === 's') {
      e.preventDefault();
      alert('Screenshots are disabled on this site.');
    }
    if (e.ctrlKey && e.key === 'PrintScreen') {
      e.preventDefault();
      alert('Screenshots are disabled on this site.');
    }
  });
</script>
<!-- <style>
  .watermark {
    pointer-events: none;
    position: fixed;
    top: 50%;
    left: 50%;
    font-size: 4vw;
    color: rgba(0, 0, 0, 0.1);
    user-select: none;
    transform: translate(-50%, -50%) rotate(-45deg);
    white-space: nowrap;
    z-index: 9999;
    font-family: 'Fira Code', monospace;
  }
</style> -->

<!-- <div class="watermark">CryptoX</div> -->

</body>
</html>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Copy for general history
function copySuperkey(id) {
  const key = document.getElementById('superkey_'+id).value;
  navigator.clipboard.writeText(key)
    .then(() => alert('Superkey copied!'));
}

// Initialize tabs
document.addEventListener('DOMContentLoaded', function() {
  // Create Bootstrap tab instances
  const tabElements = document.querySelectorAll('button[data-bs-toggle="tab"]');
  tabElements.forEach(function(tabEl) {
    new bootstrap.Tab(tabEl);
  });
});
</script>

</body>
</html>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php'; // Must define $pdoPrimary and $pdoBackup

// Simulate login for testing (replace with real auth)
if (!isset($_SESSION['loggedin'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['loggedin'] = true;
    $_SESSION['email'] = 'sahilladva010@gmail.com';
}

// Determine which module to show
$module = $_GET['module'] ?? 'general';

function renderModule($name) {
    $file = __DIR__ . "/modules/{$name}/index.php";
    if (file_exists($file)) {
        include $file;
    } else {
        echo "<div class=\"p-6 text-red-600\">Module “{$name}” not found.</div>";
    }
}
?>
<?php include 'footer.php'; ?>
