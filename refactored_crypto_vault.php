<?php
// crypto_vault.php - Secure Patient Medical Records Symmetric Protection
// Requires phpdotenv or similar to load variables from a .env file structurally excluded via .gitignore

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medical_payload = $_POST['payload'] ?? '';
    
    // Fix: Dynamic environment decoupling. Prevents hardcoded secret exposure.
    $secret_key = getenv('APP_SECRET_KEY'); 
    
    if (!$secret_key) {
        die(json_encode(["status" => "error", "message" => "Environment configuration failure."]));
    }

    // Fix: Upgrade to AEAD Mode (AES-256-GCM)
    $cipher = 'aes-256-gcm';
    $iv_length = openssl_cipher_iv_length($cipher); // Dynamically mapped 12-byte IV
    $iv = openssl_random_pseudo_bytes($iv_length);
    
    // Encrypt payload and dynamically compute the 16-byte Authentication Tag
    $tag = "";
    $encrypted = openssl_encrypt($medical_payload, $cipher, $secret_key, OPENSSL_RAW_DATA, $iv, $tag);

    // Serialization Sequence: Package IV + Ciphertext + Tag
    $serialized_payload = base64_encode($iv . $encrypted . $tag);

    echo json_encode(["status" => "vaulted", "data" => $serialized_payload]);
    
    
    /* Decryption Reference (For PHPUnit automated testing suites):
       $decoded = base64_decode($serialized_payload);
       $extracted_iv = substr($decoded, 0, 12);
       $extracted_tag = substr($decoded, -16);
       $extracted_ciphertext = substr($decoded, 12, -16);
       
       $decrypted = openssl_decrypt($extracted_ciphertext, 'aes-256-gcm', $secret_key, OPENSSL_RAW_DATA, $extracted_iv, $extracted_tag);
       
       if ($decrypted === false) {
           throw new RuntimeException("AEAD Authentication tag mismatch. Tampering detected.");
       }
    */
}
?>