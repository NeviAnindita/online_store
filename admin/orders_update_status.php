<?php
// admin/orders_update_status.php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'online_store';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper functions
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_role']) && $_SESSION['admin_role'] == 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    $_SESSION['redirect_url'] = 'orders_update_status.php';
    header('Location: login.php');
    exit();
}

// Set header as JSON for AJAX requests
header('Content-Type: application/json');

// Get order ID and new status
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$new_status = isset($_GET['status']) ? $_GET['status'] : '';

// Validate inputs
if ($order_id <= 0 || empty($new_status)) {
    echo json_encode(['success' => false, 'message' => 'ID order atau status tidak valid']);
    exit();
}

// Validate status
$allowed_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
if (!in_array($new_status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Status tidak valid']);
    exit();
}

try {
    // Check if order exists
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order tidak ditemukan']);
        exit();
    }
    
    // Get current status for comparison
    $current_status = $order['status'];
    
    // Update order status
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $order_id]);
    
    // Log status change
    $stmt = $pdo->prepare("INSERT INTO order_status_logs (order_id, old_status, new_status, changed_by, changed_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$order_id, $current_status, $new_status, $_SESSION['admin_id']]);
    
    // Set success message
    $status_text = [
        'pending' => 'Pending',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'delivered' => 'Selesai',
        'cancelled' => 'Dibatalkan'
    ];
    
    echo json_encode([
        'success' => true, 
        'message' => 'Status order berhasil diubah dari ' . $status_text[$current_status] . ' menjadi ' . $status_text[$new_status],
        'new_status' => $new_status,
        'new_status_text' => $status_text[$new_status]
    ]);
    
} catch(Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Gagal mengupdate status: ' . $e->getMessage()]);
}
?>