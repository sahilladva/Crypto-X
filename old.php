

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
    $stmt = $pdoPrimary->prepare("SELECT encrypted_package FROM messages WHERE id = ?");
    $stmt->execute([$msgId]);
    $row = $stmt->fetch();
    if ($row) {
        $package = $row['encrypted_package'];
        $filename = "encrypted_message_$msgId.json";
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="'.$filename.'"');
        echo $package;
        exit;
    } else {
        die("General record not found.");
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
  <style>
    body {
      background: #f5f7fa;
      font-family: 'Fira Code', monospace;
      margin: 0;
    }
    .sticky-header {
      position: sticky;
      top: 0;
      z-index: 1030;
      background: #343a40;
      color: #fff;
      padding: 10px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .sticky-header .btn {
      color: #fff;
    }
    .hero {
      text-align: center;
      padding: 2rem 1rem;
      animation: fadeInDown 0.6s ease-in-out;
    }
    .module {
      margin-top: 20px;
      padding: 20px;
      background: #fff;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.05);
    }
    .container-scrollable {
      max-height: calc(100vh - 140px);
      overflow-y: auto;
      padding: 1rem;
    }
    @keyframes fadeInDown {
      0% { opacity: 0; transform: translateY(-20px); }
      100% { opacity: 1; transform: translateY(0); }
    }
    .copy-btn {
      white-space: nowrap;
    }
  </style>
</head>
<body>
<?php
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }
?>
<div class="sticky-header">
  <span>CryptoX Dashboard</span>
  <span>
    <?= isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : 'Guest' ?>
    <a href="cryptox_db/logout.php" class="btn btn-sm btn-outline-light ms-3">Logout</a>
  </span>
</div>
<div class="container-scrollable">
  <div class="container">
    <div class="hero">
      <h1>Welcome to CryptoX</h1>
      <p>General Operations, Secure and Simplified</p>
    </div>

    <ul class="nav nav-tabs" id="mainTabs" role="tablist">
      <li class="nav-item"><button class="nav-link active" id="encrypt-tab" data-bs-toggle="tab" data-bs-target="#encrypt" type="button">Encrypt</button></li>
      <li class="nav-item"><button class="nav-link" id="decrypt-tab" data-bs-toggle="tab" data-bs-target="#decrypt" type="button">Decrypt</button></li>
      <li class="nav-item"><button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button">History</button></li>
      <li class="nav-item"><a class="nav-link" href="share.php">Share</a></li>
    </ul>

    <div class="tab-content mt-3">
      <!-- Encrypt Tab -->
      <div class="tab-pane fade show active" id="encrypt">
        <div class="module">
          <form action="index.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="module" value="general">
            <div class="mb-3">
              <label class="form-label">Title</label>
              <input type="text" name="title" class="form-control" placeholder="Enter title">
            </div>
            <div class="mb-3">
              <label class="form-label">Plaintext</label>
              <textarea name="plaintext" class="form-control" rows="4" placeholder="Enter text to encrypt"></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Or Upload a File</label>
              <input type="file" name="input_file" class="form-control">
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" name="is_binary" id="isBinaryCheck">
              <label class="form-check-label" for="isBinaryCheck">Treat as Binary</label>
            </div>
            <div class="mb-3">
              <label class="form-label">Passphrase</label>
              <input type="password" name="master_key" class="form-control" placeholder="Optional passphrase">
            </div>
            <button type="submit" class="btn btn-primary">Encrypt Data</button>
          </form>
        </div>
      </div>

      <!-- Decrypt Tab -->
      <div class="tab-pane fade" id="decrypt">
        <div class="module">
          <form action="index.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="module" value="general_decrypt">
            <div class="mb-3">
              <label class="form-label">Upload Encrypted File</label>
              <input type="file" name="json_file" class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label">Or Paste Encrypted JSON</label>
              <textarea name="json_text" class="form-control" rows="6"></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Superkey (hex)</label>
              <input type="text" name="superkey" class="form-control">
            </div>
            <button type="submit" class="btn btn-success">Decrypt</button>
          </form>
        </div>
      </div>

      <!-- History Tab -->
      <div class="tab-pane fade" id="history">
        <div class="module">
          <h5>History</h5>
          <?php
            $rows = $pdoPrimary->query("SELECT id, operation, title, superkey, created_at FROM messages ORDER BY created_at DESC")->fetchAll();
            if ($rows) {
              echo '<div class="table-responsive"><table class="table table-bordered">';
              echo '<thead><tr><th>ID</th><th>Op</th><th>Title</th><th>Superkey</th><th>Created</th><th>Download</th></tr></thead><tbody>';
              foreach ($rows as $r) {
                $mask = substr($r['superkey'], 0, 4) . str_repeat('•', strlen($r['superkey']) - 8) . substr($r['superkey'], -4);
                echo "<tr>
                        <td>{$r['id']}</td>
                        <td>{$r['operation']}</td>
                        <td>{$r['title']}</td>
                        <td>
                          <input type='hidden' id='superkey_{$r['id']}' value='{$r['superkey']}'>
                          <button onclick='copySuperkey({$r['id']})' class='btn btn-outline-secondary btn-sm copy-btn'><i class='bi bi-clipboard'></i> Copy</button>
                        </td>
                        <td>{$r['created_at']}</td>
                        <td><a href='?download_general={$r['id']}' class='btn btn-info btn-sm'><i class='bi bi-download'></i></a></td>
                      </tr>";
              }
              echo '</tbody></table></div>';
            } else {
              echo '<p>No records found.</p>';
            }
          ?>
        </div>
      </div>
    </div>

    <?php if (!empty($feedback)) echo '<div class="alert alert-info mt-3"><pre>'.$feedback.'</pre></div>'; ?>
  </div>
</div>

<script>
  function copySuperkey(id) {
    const val = document.getElementById('superkey_' + id).value;
    navigator.clipboard.writeText(val).then(() => {
      alert('Superkey copied to clipboard');
    });
  }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
