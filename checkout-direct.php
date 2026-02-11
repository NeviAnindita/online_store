<?php
// File: checkout-direct.php
session_start();

// **TAMBAHKAN INI DI AWAL untuk debugging:**
error_reporting(E_ALL);
ini_set('display_errors', 1);

// **DEBUG: Tampilkan semua session data**
// echo "<pre>Session data pada checkout-direct.php: ";
// print_r($_SESSION);
// echo "</pre>";

// Fungsi helper
function redirect($url) {
    header("Location: $url");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// **PERBAIKI LOGIKA CHECK ORDER:**
// 1. Cek login dulu
if (!isLoggedIn()) {
    // **SIMPAN URL SEBELUM REDIRECT KE LOGIN**
    $_SESSION['redirect_after_login'] = 'checkout-direct.php';
    $_SESSION['message'] = "Silakan login terlebih dahulu untuk checkout";
    $_SESSION['message_type'] = 'error';
    redirect('login.php');
    exit();
}

// 2. Setelah login check, baru cek direct_checkout
if (!isset($_SESSION['direct_checkout'])) {
    // Jika tidak ada data direct_checkout, tapi user sudah login
    // Cek apakah ada data di URL (fallback)
    if (isset($_GET['product_id']) && isset($_GET['quantity'])) {
        // Ambil dari URL jika ada
        $_SESSION['direct_checkout'] = [
            'product_id' => $_GET['product_id'],
            'quantity' => $_GET['quantity']
        ];
    } else {
        // Jika benar-benar tidak ada data, redirect ke products
        $_SESSION['message'] = "Silakan pilih produk terlebih dahulu";
        $_SESSION['message_type'] = 'error';
        redirect('products.php');
        exit();
    }
}

$direct_data = $_SESSION['direct_checkout'];

// **VALIDASI DATA:**
if (!isset($direct_data['product_data'])) {
    // Jika product_data tidak ada, ambil dari database
    try {
        $host = 'localhost';
        $dbname = 'fashionstore';
        $username = 'root';
        $password = '';
        
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$direct_data['product_id']]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            $_SESSION['direct_checkout']['product_data'] = $product;
            $direct_data = $_SESSION['direct_checkout'];
        }
    } catch (PDOException $e) {
        // Error handling
    }
}

// Pastikan semua data tersedia
if (!isset($direct_data['product_data']) || !isset($direct_data['quantity'])) {
    unset($_SESSION['direct_checkout']);
    redirect('products.php');
    exit();
}

$product = $direct_data['product_data'];
$quantity = $direct_data['quantity'];
$product_id = $direct_data['product_id'];

$user_id = $_SESSION['user_id'];

// Hitung total
$total = $product['price'] * $quantity;

// Koneksi database
try {
    $host = 'localhost';
    $dbname = 'fashionstore';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Ambil data user untuk alamat
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    die("Kesalahan database: " . $e->getMessage());
}

// **HANDLE FORM SUBMIT:**
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';
    $shipping_address = $_POST['shipping_address'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $fullname = $_POST['fullname'] ?? '';
    $phone = $_POST['phone'] ?? '';
    
    // **VALIDASI INPUT:**
    if (empty($payment_method) || empty($shipping_address) || empty($fullname) || empty($phone)) {
        $_SESSION['message'] = "Harap lengkapi semua field yang wajib diisi";
        $_SESSION['message_type'] = 'error';
        // JANGAN redirect, biarkan user tetap di halaman ini
    } else {
        try {
            $pdo->beginTransaction();
            
            // Generate order number
            $order_number = 'ORD' . date('Ymd') . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
            
            // Buat pesanan
            $stmt = $pdo->prepare("
                INSERT INTO orders (order_number, user_id, total_amount, final_amount, 
                                   payment_method, shipping_address, customer_name, customer_phone, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $order_number, 
                $user_id, 
                $total, 
                $total,  // final_amount sama dengan total untuk sekarang
                $payment_method, 
                $shipping_address, 
                $fullname, 
                $phone, 
                $notes
            ]);
            $order_id = $pdo->lastInsertId();
            
            // Tambah item pesanan
            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price, product_name) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $order_id, 
                $product_id, 
                $quantity, 
                $product['price'], 
                $product['name']
            ]);
            
            // Update stok produk
            $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$quantity, $product_id]);
            
            // **PENTING: Hapus session direct checkout SEBELUM commit**
            unset($_SESSION['direct_checkout']);
            
            $pdo->commit();
            
            // **HAPUS session redirect setelah login jika ada**
            if (isset($_SESSION['redirect_after_login'])) {
                unset($_SESSION['redirect_after_login']);
            }
            
            // Redirect ke halaman sukses
            $_SESSION['order_success'] = true;
            $_SESSION['order_id'] = $order_id;
            $_SESSION['order_number'] = $order_number;
            
            header("Location: order-success.php?id=" . $order_id);
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['message'] = "Terjadi kesalahan: " . $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
    }
}

// **LANJUTKAN DENGAN HTML ANDA...**
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout Langsung | FashionStore</title>
    <!-- ... (sisa HTML sama seperti sebelumnya) ... -->