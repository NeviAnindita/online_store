<?php
// admin/config.php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'online_store';
$username = 'root';
$password = '';

// Buat koneksi database
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ========== FUNGSI HELPER ==========

/**
 * Cek apakah admin sudah login
 */
function requireAdminLogin() {
    if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] != 'admin') {
        $_SESSION['flash_message'] = 'Silakan login terlebih dahulu';
        $_SESSION['flash_type'] = 'danger';
        header('Location: ../login.php');
        exit();
    }
    return true;
}

/**
 * Cek status login admin (return boolean)
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_role']) && $_SESSION['admin_role'] == 'admin';
}

/**
 * Sanitize input data
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Set flash message untuk notifikasi
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

/**
 * Redirect dengan header location
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Format mata uang Rupiah
 */
function formatRupiah($number) {
    if (empty($number) || !is_numeric($number)) $number = 0;
    return 'Rp ' . number_format($number, 0, ',', '.');
}

/**
 * Upload gambar produk
 */
function uploadProductImage($file) {
    // Buat folder uploads jika belum ada
    $uploadDir = '../../uploads/products/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Validasi file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Error uploading file'];
    }
    
    // Cek ukuran file (max 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['error' => 'File terlalu besar. Maksimal 2MB'];
    }
    
    // Cek tipe file
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $fileType = mime_content_type($file['tmp_name']);
    if (!in_array($fileType, $allowedTypes)) {
        return ['error' => 'Format file tidak didukung. Gunakan JPG, PNG, atau GIF'];
    }
    
    // Generate nama file unik
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'product_' . uniqid() . '_' . date('Ymd_His') . '.' . $extension;
    $destination = $uploadDir . $filename;
    
    // Pindahkan file
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['error' => 'Gagal menyimpan file'];
}

/**
 * Tampilkan flash message
 */
function showFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'success';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        
        $alertClass = $type == 'error' ? 'danger' : $type;
        return '<div class="alert alert-' . $alertClass . ' alert-dismissible fade show" role="alert">
                  ' . htmlspecialchars($message) . '
                  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
    }
    return '';
}

/**
 * Get all categories from database
 */
function getCategories($pdo) {
    try {
        $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch(Exception $e) {
        return [];
    }
}
?>