<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=online_store', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "COLUMNS:\n";
    $stmt = $pdo->query("DESCIBE orders"); // Typo intentional to check error handling if any
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

try {
    $stmt = $pdo->query("DESCRIBE orders");
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . " (" . $row['Type'] . ")\n";
    }
    
    echo "\nRECENT DATA:\n";
    $stmt = $pdo->query("SELECT id, payment_method, payment_proof, status FROM orders ORDER BY id DESC LIMIT 5");
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
