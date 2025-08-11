<?php
// personal_info.php
session_start();
require_once 'config.php'; // Must set up $pdoPrimary and $pdoBackup for DB connection
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'header.php';

/* --------------------------------------------------------------------
   Encryption/Decryption Functions
-------------------------------------------------------------------- */

// Fallback for sodium if not available.
if (!defined('SODIUM_CRYPTO_STREAM_CHACHA20_NONCEBYTES')) {
    define('SODIUM_CRYPTO_STREAM_CHACHA20_NONCEBYTES', 8);
}
if (!function_exists('sodium_crypto_stream_chacha20_xor')) {
    function sodium_crypto_stream_chacha20_xor($data, $nonce, $key) {
        $cipher = 'chacha20';
        if (!in_array($cipher, openssl_get_cipher_methods())) {
            die("Fallback error: ChaCha20 not available in OpenSSL.");
        }
        return openssl_encrypt($data, $cipher, $key, OPENSSL_RAW_DATA, $nonce);
    }
}

function base64_encode_str($data) {
    return base64_encode($data);
}
function base64_decode_str($data) {
    return base64_decode($data);
}
function computeHmac($data, $key) {
    return hash_hmac('sha256', $data, $key, true);
}

/*
   dualEncrypt():
   - For binary data (i.e. file/photo), encrypt the entire file using AES-256-CTR.
     The package stores: salt, iv, encrypted content, is_binary flag, and original filename.
   - For text (personal info card), use a dual-encryption (chunk splitting) approach.
*/
function dualEncrypt($data, $key, $chunkSize = 64, $isBinary = false, $filename = "") {
    $salt = random_bytes(16);
    $derived_key = hash_hmac('sha256', $key, $salt, true);
    if ($isBinary) {
        // Encrypt entire file content at once.
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($data, "aes-256-ctr", $derived_key, OPENSSL_RAW_DATA, $iv);
        $pkg = [
            "salt"      => base64_encode($salt),
            "iv"        => base64_encode($iv),
            "encrypted" => base64_encode($encrypted),
            "is_binary" => true,
            "filename"  => $filename
        ];
        $raw = json_encode($pkg, JSON_UNESCAPED_SLASHES);
        $hmac = computeHmac($raw, $derived_key);
        $pkg["hmac"] = base64_encode($hmac);
        return json_encode($pkg, JSON_PRETTY_PRINT);
    } else {
        // Encrypt text (the personal info card) with dual algorithm.
        $chunks = str_split($data, $chunkSize);
        $N = count($chunks);
        $encrypted = [];
        $half = (int)floor($N / 2);
        for ($i = 0; $i < $N; $i++) {
            if ($i < $half) {
                $algo = "chacha20";
                $nonce = random_bytes(SODIUM_CRYPTO_STREAM_CHACHA20_NONCEBYTES);
                $ciphertext = sodium_crypto_stream_chacha20_xor($chunks[$i], $nonce, $derived_key);
            } else {
                $algo = "aes_ctr";
                $nonce = random_bytes(16);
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
        $hmac = computeHmac($raw, $derived_key);
        $pkg["hmac"] = base64_encode($hmac);
        return json_encode($pkg, JSON_PRETTY_PRINT);
    }
}

function dualDecrypt($jsonPkg, $key) {
    $pkg = json_decode($jsonPkg, true);
    if (!$pkg) {
        return "Invalid JSON package.";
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
                $plaintext .= sodium_crypto_stream_chacha20_xor($ciphertext, $nonce, $derived_key);
            } else {
                $plaintext .= openssl_decrypt($ciphertext, "aes-256-ctr", $derived_key, OPENSSL_RAW_DATA, $nonce);
            }
        }
        return $plaintext;
    }
}

/* --------------------------------------------------------------------
   Process Form Submission
-------------------------------------------------------------------- */
$feedback = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'encrypt') {
        // Build card data from form fields.
        $cardData = [
            "doc_type"   => $_POST['doc_type'] ?? "",
            "doc_number" => $_POST['doc_number'] ?? "",
            "name"       => $_POST['name_field'] ?? "",
            "dob"        => $_POST['dob'] ?? "",
            "address"    => $_POST['address'] ?? ""
        ];
        // Check for an optional photo.
        $isFile = false;
        $photoData = "";
        $photoFilename = "";
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $photoData = file_get_contents($_FILES['photo']['tmp_name']);
            $photoFilename = $_FILES['photo']['name'];
            $isFile = true;
            // Encrypt photo (binary) separately.
            $userKey = trim($_POST['master_key'] ?? "");
            $superkey_bin = ($userKey === "") ? random_bytes(32) : hash('sha256', $userKey, true);
            $encryptedPhoto = dualEncrypt($photoData, $superkey_bin, 64, true, $photoFilename);
            $cardData['encrypted_photo'] = $encryptedPhoto;
            $cardData['has_photo'] = true;
        }
        // Convert the card data to JSON.
        $cardJSON = json_encode($cardData);
        // Encrypt the card JSON using text mode.
        $userKey = trim($_POST['master_key'] ?? "");
        $superkey_bin = ($userKey === "") ? random_bytes(32) : hash('sha256', $userKey, true);
        $superkey_hex = bin2hex($superkey_bin);
        $encryptedPackage = dualEncrypt($cardJSON, $superkey_bin, 64, false);
        
        // Insert encrypted package into personal_info table.
        $stmt = $pdoPrimary->prepare("INSERT INTO personal_info (user_id, doc_type, encrypted_package, superkey) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $_POST['doc_type'] ?? "", $encryptedPackage, $superkey_hex]);
        $primaryId = $pdoPrimary->lastInsertId();
        
        // Also insert into backup DB if needed.
        $stmt2 = $pdoBackup->prepare("INSERT INTO personal_info (user_id, doc_type, encrypted_package, superkey) VALUES (?, ?, ?, ?)");
        $stmt2->execute([$_SESSION['user_id'], $_POST['doc_type'] ?? "", $encryptedPackage, $superkey_hex]);
        
        // Offer the encrypted package as a downloadable JSON file.
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="personal_info_' . $primaryId . '.json"');
        echo $encryptedPackage;
        exit;
    }
    if (isset($_POST['action']) && $_POST['action'] === 'decrypt') {
        $jsonData = "";
        if (isset($_FILES['json_file']) && $_FILES['json_file']['error'] === UPLOAD_ERR_OK) {
            $jsonData = file_get_contents($_FILES['json_file']['tmp_name']);
        } else {
            $jsonData = $_POST['json_text'] ?? "";
        }
        $superkey_hex = trim($_POST['superkey'] ?? "");
        if ($jsonData === "" || $superkey_hex === "") {
            $feedback = 'Please provide the JSON and superkey!';
        } else {
            $key = hex2bin($superkey_hex);
            $result = dualDecrypt($jsonData, $key);
            $feedback = '<pre>' . htmlspecialchars($result) . '</pre>';
        }
    }
}
?>

<!-- HTML Layout: Two Columns (Squares) -->
<div class="row">
  <!-- Left Column: Encryption Form -->
  <div class="col-md-6">
    <h4>Personal Info Encryption</h4>
    <form id="personalInfoForm" action="" method="post" enctype="multipart/form-data">
      <!-- Document Type Selection -->
      <div class="mb-3">
        <label for="doc_type" class="form-label">Document Type</label>
        <select name="doc_type" id="doc_type" class="form-select" required>
          <option value="">Select Document Type</option>
          <option value="Aadhar">Aadhar</option>
          <option value="PAN">PAN</option>
          <option value="VoterID">Voter ID</option>
          <option value="DrivingLicense">Driving License</option>
        </select>
      </div>
      <!-- Dynamic Fields -->
      <div id="dynamicFields"></div>
      <!-- Optional Passphrase -->
      <div class="mb-3">
        <label class="form-label">Passphrase (Optional, leave blank for random key)</label>
        <input type="password" name="master_key" class="form-control" placeholder="Enter passphrase">
      </div>
      <button type="submit" name="action" value="encrypt" class="btn btn-warning w-100 mt-3">Encrypt Personal Info</button>
    </form>
  </div>
  
  <!-- Right Column: Live Preview Card -->
  <div class="col-md-6 position-relative" style="min-height: 450px;">
    <h4>Live Preview</h4>
    <div id="dynamicCard" class="card" style="cursor: move; position: absolute; width: 350px; padding: 20px; background-color: #1e90ff; color: #ffd700; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.5);">
      <h5 id="cardDocType">Document Type</h5>
      <p id="cardNumber">Document Number</p>
      <p id="cardName">Name</p>
      <p id="cardDOB">DOB:</p>
      <p id="cardAddress">Address:</p>
      <div id="cardPhoto" style="margin-top:10px;"></div>
    </div>
  </div>
</div>

<!-- Personal Info History Section -->
<div class="mt-5">
  <h4>Personal Info History</h4>
  <?php
  $stmt = $pdoPrimary->prepare("SELECT id, doc_type, superkey, created_at FROM personal_info WHERE user_id = ? ORDER BY created_at DESC");
  $stmt->execute([$_SESSION['user_id']]);
  $rows = $stmt->fetchAll();
  if ($rows) {
      echo '<div class="table-responsive"><table class="table table-bordered table-hover"><thead class="table-light"><tr>
              <th>ID</th>
              <th>Document Type</th>
              <th>Superkey</th>
              <th>Created At</th>
              <th>Download</th>
            </tr></thead><tbody>';
      foreach ($rows as $r) {
          echo '<tr>';
          echo '<td>' . htmlspecialchars($r['id']) . '</td>';
          echo '<td>' . htmlspecialchars($r['doc_type']) . '</td>';
          echo '<td>' . htmlspecialchars($r['superkey']) . '</td>';
          echo '<td>' . htmlspecialchars($r['created_at']) . '</td>';
          echo '<td><a href="personal_download.php?id=' . urlencode($r['id']) . '" class="btn btn-sm btn-info">Download JSON</a></td>';
          echo '</tr>';
      }
      echo '</tbody></table></div>';
  } else {
      echo '<p>No records found.</p>';
  }
  ?>
</div>

<!-- JavaScript: Dynamic Fields and Live Preview -->
<script>
// Templates for dynamic fields based on document type.
const templates = {
  Aadhar: `
    <div class="mb-3">
      <label for="aadhar_number" class="form-label">Aadhar Number (12 digits)</label>
      <input type="text" name="doc_number" id="aadhar_number" class="form-control" placeholder="Enter Aadhar Number" pattern="\\d{12}" required>
    </div>
    <div class="mb-3">
      <label for="aadhar_dob" class="form-label">Date of Birth</label>
      <input type="date" name="dob" id="aadhar_dob" class="form-control" required>
    </div>
    <div class="mb-3">
      <label for="aadhar_address" class="form-label">Address</label>
      <textarea name="address" id="aadhar_address" class="form-control" placeholder="Enter Address" required></textarea>
    </div>
    <div class="mb-3">
      <label for="aadhar_photo" class="form-label">Upload Photo (optional)</label>
      <input type="file" name="photo" id="aadhar_photo" class="form-control" accept="image/*">
    </div>
  `,
  PAN: `
    <div class="mb-3">
      <label for="pan_number" class="form-label">PAN Number (10 characters)</label>
      <input type="text" name="doc_number" id="pan_number" class="form-control" placeholder="Enter PAN" pattern="[A-Z]{5}[0-9]{4}[A-Z]" required>
    </div>
    <div class="mb-3">
      <label for="pan_name" class="form-label">Name</label>
      <input type="text" name="name_field" id="pan_name" class="form-control" placeholder="Enter Name" required>
    </div>
    <div class="mb-3">
      <label for="pan_dob" class="form-label">Date of Birth</label>
      <input type="date" name="dob" id="pan_dob" class="form-control" required>
    </div>
    <div class="mb-3">
      <label for="pan_photo" class="form-label">Upload Photo (optional)</label>
      <input type="file" name="photo" id="pan_photo" class="form-control" accept="image/*">
    </div>
  `,
  VoterID: `
    <div class="mb-3">
      <label for="voter_number" class="form-label">Voter ID Number</label>
      <input type="text" name="doc_number" id="voter_number" class="form-control" placeholder="Enter Voter ID" required>
    </div>
    <div class="mb-3">
      <label for="voter_name" class="form-label">Name</label>
      <input type="text" name="name_field" id="voter_name" class="form-control" placeholder="Enter Name" required>
    </div>
    <div class="mb-3">
      <label for="voter_dob" class="form-label">Date of Birth</label>
      <input type="date" name="dob" id="voter_dob" class="form-control" required>
    </div>
    <div class="mb-3">
      <label for="voter_address" class="form-label">Address</label>
      <textarea name="address" id="voter_address" class="form-control" placeholder="Enter Address" required></textarea>
    </div>
    <div class="mb-3">
      <label for="voter_photo" class="form-label">Upload Photo (optional)</label>
      <input type="file" name="photo" id="voter_photo" class="form-control" accept="image/*">
    </div>
  `,
  DrivingLicense: `
    <div class="mb-3">
      <label for="dl_number" class="form-label">License Number</label>
      <input type="text" name="doc_number" id="dl_number" class="form-control" placeholder="Enter License Number" required>
    </div>
    <div class="mb-3">
      <label for="dl_name" class="form-label">Name</label>
      <input type="text" name="name_field" id="dl_name" class="form-control" placeholder="Enter Name" required>
    </div>
    <div class="mb-3">
      <label for="dl_dob" class="form-label">Date of Birth</label>
      <input type="date" name="dob" id="dl_dob" class="form-control" required>
    </div>
    <div class="mb-3">
      <label for="dl_address" class="form-label">Address</label>
      <textarea name="address" id="dl_address" class="form-control" placeholder="Enter Address" required></textarea>
    </div>
    <div class="mb-3">
      <label for="dl_photo" class="form-label">Upload Photo (optional)</label>
      <input type="file" name="photo" id="dl_photo" class="form-control" accept="image/*">
    </div>
  `
};

document.getElementById('doc_type').addEventListener('change', function(){
  const docType = this.value;
  document.getElementById('dynamicFields').innerHTML = templates[docType] || '';
  document.getElementById('cardDocType').textContent = docType || 'Document Type';
  attachDynamicListeners();
});

function attachDynamicListeners() {
  const docNumber = document.querySelector('input[name="doc_number"]');
  if (docNumber) {
    docNumber.addEventListener('input', function(){
      document.getElementById('cardNumber').textContent = this.value || 'Document Number';
    });
  }
  const nameField = document.querySelector('input[name="name_field"]');
  if (nameField) {
    nameField.addEventListener('input', function(){
      document.getElementById('cardName').textContent = this.value || 'Name';
    });
  }
  const dobField = document.querySelector('input[name="dob"]');
  if (dobField) {
    dobField.addEventListener('input', function(){
      document.getElementById('cardDOB').textContent = "DOB: " + (this.value || '');
    });
  }
  const addressField = document.querySelector('textarea[name="address"]');
  if (addressField) {
    addressField.addEventListener('input', function(){
      document.getElementById('cardAddress').textContent = "Address: " + (this.value || '');
    });
  }
  const photoField = document.querySelector('input[name="photo"]');
  if (photoField) {
    photoField.addEventListener('change', function(){
      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
          document.getElementById('cardPhoto').innerHTML = '<img src="' + e.target.result + '" alt="Photo" style="width:100%; border-radius:5px;">';
        }
        reader.readAsDataURL(file);
      } else {
        document.getElementById('cardPhoto').innerHTML = '';
      }
    });
  }
}
attachDynamicListeners();

// Make the live preview card draggable.
let card = document.getElementById('dynamicCard');
let offsetX, offsetY;
card.addEventListener('mousedown', function(e) {
  offsetX = e.clientX - card.offsetLeft;
  offsetY = e.clientY - card.offsetTop;
  document.addEventListener('mousemove', moveCard);
});
document.addEventListener('mouseup', function(){
  document.removeEventListener('mousemove', moveCard);
});
function moveCard(e) {
  card.style.left = (e.clientX - offsetX) + 'px';
  card.style.top = (e.clientY - offsetY) + 'px';
}
</script>

<?php require_once 'footer.php'; ?>
