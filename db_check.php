<?php
require_once 'config.php';
$stmt = $pdo->query("DESCRIBE orders");
while($row = $stmt->fetch()) {
    echo $row['Field'] . "\n";
}
echo "---\n";
$stmt = $pdo->query("SELECT id, payment_method, payment_proof FROM orders ORDER BY id DESC LIMIT 5");
while($row = $stmt->fetch()) {
    print_r($row);
}
unlink(__FILE__);
