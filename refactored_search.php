<?php
// search.php - Secure Patient & Medical Record Search Proxy
require_once 'db_config.php'; 

// Validate input presence
$keyword = $_GET['keyword'] ?? '';

// Fix: Enforce character-length boundary constraint to prevent resource exhaustion
if (mb_strlen($keyword, 'UTF-8') > 100) {
    die("Invalid input length.");
}

try {
    // Fix: Transition to parameterized PDO abstractions for strict memory isolation
    // Assumes $pdo is an initialized PDO instance in db_config.php
    $stmt = $pdo->prepare("SELECT id, name, illness_history FROM patient_records WHERE name LIKE ?");
    
    // Execute data plane independently from the command plane
    $stmt->execute(["%" . $keyword . "%"]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($results) > 0) {
        // Fix: Apply htmlspecialchars for context-aware output encoding to prevent Reflected XSS
        $safe_keyword = htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8');
        echo "<div>Result found for keyword: " . $safe_keyword . "<br>";
        
        foreach ($results as $row) {
            $safe_name = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
            $safe_history = htmlspecialchars($row['illness_history'], ENT_QUOTES, 'UTF-8');
            echo "Patient: " . $safe_name . " | History: " . $safe_history . "</div><hr>";
        }
    } else {
        $safe_keyword = htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8');
        echo "No records found for: " . $safe_keyword;
    }
} catch (PDOException $e) {
    // Safe error handling without leaking DB metadata
    error_log("Database error: " . $e->getMessage());
    echo "An internal error occurred.";
}
?>