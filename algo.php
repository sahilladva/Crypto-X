<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dual Encryption/Decryption System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f8f9fa; }
    .content-section { margin-top: 50px; }
    .card { box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
    h2, h4 { color: #343a40; }
    p { color: #495057; }
    ul { margin-left: 20px; }
  </style>
</head>
<body>    <style>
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
  <div class="container content-section">
    <div class="card">
      <div class="card-header text-center bg-primary text-white">
        <h2>Dual Encryption/Decryption System</h2>
      </div>
      <div class="card-body">
        <!-- Overview -->
        <section class="mb-4">
          <h4>Overview</h4>
          <p>
            Our system implements a robust dual encryption/decryption approach that securely handles both text and file data by combining the strengths of two leading cryptographic algorithms:
            <strong>AES-256-CTR</strong> and <strong>ChaCha20</strong>.
          </p>
          <p>
            This system is designed to ensure that sensitive data remains confidential and intact throughout its lifecycle. The process involves key derivation, dual encryption based on data type, and integrity verification using HMAC.
          </p>
        </section>

        <!-- Key Derivation -->
        <section class="mb-4">
          <h4>Key Derivation</h4>
          <p>
            Every encryption session starts with the generation of a random 16-byte salt. This salt is essential because it guarantees that even if the same user key is used repeatedly, the derived encryption key remains unique for each operation.
          </p>
          <p>
            A 256-bit encryption key is then derived by applying HMAC-SHA256 to the user-supplied key combined with the salt. This method produces a secure key that serves as the foundation for both the AES-256-CTR and ChaCha20 encryption algorithms.
          </p>
        </section>

        <!-- Dual Encryption for Text Data -->
        <section class="mb-4">
          <h4>Dual Encryption for Text Data</h4>
          <p>
            For text or non-binary data, the system divides the plaintext into small chunks (typically 64 bytes each) and then applies a dual encryption process:
          </p>
          <ul>
            <li>
              <strong>First Half:</strong> The initial chunks are encrypted using <strong>ChaCha20</strong>. This algorithm is chosen for its excellent performance and strong security, particularly in scenarios where hardware-accelerated AES is not available.
            </li>
            <li>
              <strong>Second Half:</strong> The remaining chunks are encrypted using <strong>AES-256-CTR</strong>. This mode transforms AES into a stream cipher, making it highly effective for encrypting data streams.
            </li>
          </ul>
          <p>
            After encryption, the encrypted chunks, along with metadata such as the salt, chunk count, and chunk size, are assembled into a JSON package. An HMAC is computed over this package (excluding the HMAC field itself) to ensure that the data has not been tampered with.
          </p>
        </section>

        <!-- Encryption for Binary Data (Files) -->
        <section class="mb-4">
          <h4>Encryption for Binary Data (Files)</h4>
          <p>
            When handling binary data (such as files), the system encrypts the entire file in a single operation. A random initialization vector (IV) is generated in accordance with the AES-256-CTR cipher requirements.
          </p>
          <p>
            The file data is then encrypted using <strong>AES-256-CTR</strong>. The resulting JSON package includes the salt, IV, encrypted file data, the original filename, and a flag indicating that the data is binary. As with text data, an HMAC is calculated over the package to guarantee its integrity.
          </p>
        </section>

        <!-- Decryption Process -->
        <section class="mb-4">
          <h4>Decryption Process</h4>
          <p>
            The decryption process mirrors the encryption steps:
          </p>
          <ul>
            <li>
              <strong>Key Re-Derivation:</strong> The JSON package is parsed to extract the salt. Using the same HMAC-SHA256 method and the user-supplied key, the encryption key is re-derived.
            </li>
            <li>
              <strong>Integrity Verification:</strong> The system recomputes the HMAC over the package (excluding the HMAC field) and compares it to the stored value. If they match, the data is verified to be untampered.
            </li>
            <li>
              <strong>Data-Specific Decryption:</strong>
              <ul>
                <li>
                  For binary data, the stored IV is used with AES-256-CTR to decrypt the file in one step.
                </li>
                <li>
                  For text data, each encrypted chunk is decrypted using the corresponding algorithm (ChaCha20 for the first half, AES-256-CTR for the second half). The decrypted chunks are then concatenated to restore the original plaintext.
                </li>
              </ul>
            </li>
          </ul>
        </section>

        <!-- Conclusion -->
        <section>
          <h4>Conclusion</h4>
          <p>
            This dual encryption system leverages the combined strengths of AES-256-CTR and ChaCha20, ensuring that both text and file data are securely encrypted. With a robust key derivation process, dual encryption for text data, single-step file encryption, and rigorous HMAC integrity checks, our solution provides a state-of-the-art security mechanism suitable for protecting sensitive information in modern applications.
          </p>
        </section>
      </div>
    </div>
  </div>
  <br>
  <br>
  <br>
  <div class="footer">
    <p>© 2025 CryptoX | Designed by <a href="mailto:sahil.ladva16739@sakec.ac.in"> Team CryptoX </a></p>
</div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
