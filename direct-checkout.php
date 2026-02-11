<?php
// File: direct-checkout.php
session_start();

// **TAMBAHKAN INI DI AWAL untuk debugging:**
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Cek jika sudah ada session direct_checkout untuk menghindari loop
if (isset($_SESSION['direct_checkout'])) {
    // Jika sudah ada, langsung ke checkout
    header("Location: checkout-direct.php");
    exit();
}

// Fungsi helper untuk redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Fungsi cek login (sesuaikan dengan sistem Anda)
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Cek login
if (!isLoggedIn()) {
    // **HAPUS baris ini untuk mencegah loop:**
    // $_SESSION['redirect_to'] = $_SERVER['REQUEST_URI'];
    
    $_SESSION['message'] = "Silakan login terlebih dahulu untuk checkout";
    $_SESSION['message_type'] = 'error';
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Ambil data dari POST (produk yang dibeli langsung)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = $_POST['product_id'] ?? null;
    $quantity = $_POST['quantity'] ?? 1;
    
    if (!$product_id) {
        $_SESSION['message'] = "Produk tidak ditemukan";
        $_SESSION['message_type'] = 'error';
        redirect('products.php');
    }
    
    // Validasi quantity
    $quantity = max(1, intval($quantity));
    
    // Koneksi database
    try {
        $host = 'localhost';
        $dbname = 'fashionstore';
        $username = 'root';
        $password = '';
        
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Ambil data produk
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            $_SESSION['message'] = "Produk tidak ditemukan";
            $_SESSION['message_type'] = 'error';
            redirect('products.php');
        }
        
        // Cek stok
        if ($product['stock'] < $quantity) {
            $_SESSION['message'] = "Stok tidak mencukupi. Stok tersedia: " . $product['stock'];
            $_SESSION['message_type'] = 'error';
            redirect('products.php');
        }
        
        // **CEK dulu apakah sudah ada session direct_checkout**
        if (isset($_SESSION['direct_checkout'])) {
            unset($_SESSION['direct_checkout']); // Hapus yang lama
        }
        
        // Simpan data di session untuk checkout
        $_SESSION['direct_checkout'] = [
            'product_id' => $product_id,
            'quantity' => $quantity,
            'product_data' => $product
        ];
        
        // **DEBUG: Cek session data**
        // echo "<pre>Session data: ";
        // print_r($_SESSION);
        // echo "</pre>";
        // exit();
        
        redirect('checkout-direct.php');
        
    } catch (PDOException $e) {
        $_SESSION['message'] = "Kesalahan database: " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
        redirect('products.php');
    }
} else {
    // Jika bukan POST request, redirect ke halaman produk
    redirect('products.php');
}
?>