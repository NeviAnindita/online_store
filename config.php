<?php
// File: config.php
// INI FILE UTAMA YANG HARUS DI-INCLUDE PERTAMA!

// Cek apakah config sudah di-include
if (defined('CONFIG_LOADED')) {
    return; // Jangan load ulang
}

define('CONFIG_LOADED', true);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'online_store');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create database connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Perbaikan Database: Tambah kolom jika belum ada
    // Pastikan kolom payment_proof ada
    $check_proof = $pdo->query("SHOW COLUMNS FROM orders LIKE 'payment_proof'");
    if ($check_proof->rowCount() == 0) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_proof VARCHAR(255) AFTER payment_method");
    }
    
    // Pastikan kolom payment_date ada
    $check_date = $pdo->query("SHOW COLUMNS FROM orders LIKE 'payment_date'");
    if ($check_date->rowCount() == 0) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_date DATETIME AFTER payment_proof");
    }
    
    // Pastikan kolom payment_status ada
    $check_status = $pdo->query("SHOW COLUMNS FROM orders LIKE 'payment_status'");
    if ($check_status->rowCount() == 0) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_status VARCHAR(20) DEFAULT 'pending' AFTER payment_date");
    }
    
    // Tambah updated_at jika belum ada
    $check_updated = $pdo->query("SHOW COLUMNS FROM orders LIKE 'updated_at'");
    if ($check_updated->rowCount() == 0) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    }

    // Tambah tracking_number dll jika belum ada
    $check_tracking = $pdo->query("SHOW COLUMNS FROM orders LIKE 'tracking_number'");
    if ($check_tracking->rowCount() == 0) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN shipping_courier VARCHAR(50) AFTER shipping_address");
        $pdo->exec("ALTER TABLE orders ADD COLUMN tracking_number VARCHAR(100) AFTER shipping_courier");
        $pdo->exec("ALTER TABLE orders ADD COLUMN notes TEXT AFTER tracking_number");
    }
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ============ FUNGSI UTAMA ============

// Cek apakah fungsi sudah ada sebelum mendeklarasikan
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('isAdmin')) {
    function isAdmin() {
        return (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') || 
               (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'admin');
    }
}

if (!function_exists('redirect')) {
    function redirect($url) {
        header("Location: $url");
        exit();
    }
}

if (!function_exists('sanitize')) {
    function sanitize($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
}

if (!function_exists('validateEmail')) {
    function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('validateUsername')) {
    function validateUsername($username) {
        return preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username);
    }
}

if (!function_exists('validatePassword')) {
    function validatePassword($password) {
        return strlen($password) >= 6;
    }
}

if (!function_exists('dd')) {
    function dd($data) {
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        exit();
    }
}

if (!function_exists('setMessage')) {
    function setMessage($message, $type = 'success') {
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = $type;
    }
}

if (!function_exists('getMessage')) {
    function getMessage() {
        if (isset($_SESSION['message'])) {
            $message = $_SESSION['message'];
            $type = $_SESSION['message_type'];
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
            return ['message' => $message, 'type' => $type];
        }
        return null;
    }
}
?>