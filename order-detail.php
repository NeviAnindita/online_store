<?php
// File: orders-detail.php
session_start();

// Database configuration - GANTI JIKA PERLU
define('DB_HOST', 'localhost');
define('DB_NAME', 'online_store');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
}

function formatRupiah($number) {
    if (empty($number) || !is_numeric($number)) $number = 0;
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: orders.php');
    exit();
}

// Create tables if not exists
$pdo->exec("
    CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        order_number VARCHAR(50),
        total_amount DECIMAL(10,2) NOT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        payment_method VARCHAR(50),
        shipping_address TEXT,
        shipping_courier VARCHAR(50),
        tracking_number VARCHAR(100),
        payment_proof VARCHAR(255),
        payment_date DATETIME,
        payment_status VARCHAR(20) DEFAULT 'pending',
        notes TEXT,
        order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT,
        product_id INT,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL
    )
");

// Fetch order details
try {
    // Get order information
    $stmt = $pdo->prepare("
        SELECT o.*, u.fullname, u.email, u.phone, u.address as customer_address
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND (o.user_id = ? OR ? = 1)
    ");
    
    $is_admin = isAdmin() ? 1 : 0;
    $stmt->execute([$order_id, $_SESSION['user_id'], $is_admin]);
    $order = $stmt->fetch();
    
    if (!$order) {
        echo "<script>alert('Order tidak ditemukan atau Anda tidak memiliki akses!'); window.location.href='orders.php';</script>";
        exit();
    }
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name, p.image as product_image
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();
    
} catch(PDOException $e) {
    die("Error fetching order details: " . $e->getMessage());
}

// Handle cancel order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ?");
        $stmt->execute([$order_id, $_SESSION['user_id']]);
        
        echo "<script>alert('Order berhasil dibatalkan!'); window.location.href='orders-detail.php?id=$order_id';</script>";
        exit();
        
    } catch(PDOException $e) {
        echo "<script>alert('Gagal membatalkan order: " . addslashes($e->getMessage()) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?> - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        /* ===== VARIABLES ===== */
        :root {
            --primary: #4361ee;
            --secondary: #3a56d4;
            --accent: #4cc9f0;
            --dark: #2b2d42;
            --light: #f8f9fa;
            --success: #4caf50;
            --warning: #ff9800;
            --danger: #f44336;
            --gray: #6c757d;
            --border-radius: 12px;
            --shadow: 0 5px 15px rgba(0,0,0,0.08);
            --transition: all 0.3s ease;
        }
        
        /* ===== GLOBAL STYLES ===== */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--dark);
            background-color: #f5f7fb;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        
        a {
            color: var(--primary);
            text-decoration: none;
            transition: var(--transition);
        }
        
        a:hover {
            color: var(--secondary);
            text-decoration: underline;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* ===== HEADER ===== */
        .header {
            background: white;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
        }
        
        .logo i {
            font-size: 28px;
            color: var(--accent);
        }
        
        .logo span {
            background: linear-gradient(90deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .nav-menu {
            display: flex;
            gap: 30px;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .nav-menu a {
            color: var(--dark);
            font-weight: 600;
            padding: 8px 0;
            position: relative;
        }
        
        .nav-menu a:hover {
            color: var(--primary);
            text-decoration: none;
        }
        
        .nav-menu a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 3px;
            background: var(--primary);
            transition: var(--transition);
        }
        
        .nav-menu a:hover::after {
            width: 100%;
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn {
            padding: 8px 20px;
            border-radius: var(--border-radius);
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            color: white;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background: #45a049;
            color: white;
        }
        
        .btn-warning {
            background: var(--warning);
            color: var(--dark);
        }
        
        .btn-warning:hover {
            background: #e68a00;
            color: white;
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background: #d32f2f;
            color: white;
        }
        
        .btn-info {
            background: var(--accent);
            color: white;
        }
        
        .btn-info:hover {
            background: #3ab5e0;
            color: white;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            background: var(--light);
            border-radius: var(--border-radius);
        }
        
        /* ===== CONTENT ===== */
        .page-content {
            padding: 40px 0;
        }
        
        .welcome-message {
            background: white;
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 40px;
            text-align: center;
        }
        
        .welcome-message h2 {
            color: var(--primary);
            margin-bottom: 20px;
        }
        
        .welcome-message p {
            font-size: 1.1rem;
            color: var(--gray);
            margin-bottom: 15px;
        }
        
        /* ===== ORDER DETAIL STYLES ===== */
        .order-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 25px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
        }
        
        .order-number {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 5px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        
        .order-date {
            opacity: 0.9;
            font-size: 16px;
        }
        
        .order-status {
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 14px;
            display: inline-block;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .order-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .order-card-header {
            padding: 20px 25px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .order-card-title {
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .order-card-body {
            padding: 25px;
        }
        
        .order-item {
            display: flex;
            align-items: center;
            padding: 20px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .order-item-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            margin-right: 20px;
        }
        
        .order-item-details {
            flex: 1;
        }
        
        .order-item-name {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .order-item-price {
            color: var(--primary);
            font-weight: 600;
        }
        
        .order-item-quantity {
            color: var(--gray);
        }
        
        .order-item-subtotal {
            font-weight: 700;
            color: var(--dark);
            font-size: 1.1rem;
        }
        
        .order-summary {
            background: #f8f9fa;
            padding: 25px;
            border-radius: var(--border-radius);
            border: 2px solid #e9ecef;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .summary-row:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.2rem;
        }
        
        .customer-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            border: 1px solid #e9ecef;
        }
        
        .info-label {
            font-size: 12px;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 16px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
        
        /* ===== FOOTER ===== */
        .footer {
            background: var(--dark);
            color: white;
            padding: 60px 0 30px;
            margin-top: 60px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-section h3 {
            color: white;
            margin-bottom: 20px;
            font-size: 1.3rem;
        }
        
        .footer-section p {
            color: rgba(255,255,255,0.8);
            line-height: 1.8;
        }
        
        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
        }
        
        .footer-links a:hover {
            color: var(--accent);
        }
        
        .contact-info {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .contact-info li {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            color: rgba(255,255,255,0.8);
        }
        
        .contact-info i {
            color: var(--accent);
            width: 20px;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: rgba(255,255,255,0.6);
            font-size: 0.9rem;
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .header-container {
                flex-direction: column;
                gap: 20px;
            }
            
            .nav-menu {
                gap: 20px;
            }
            
            .order-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .order-item-image {
                margin-right: 0;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
        
        @media (max-width: 768px) {
            .nav-menu {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .user-menu {
                flex-direction: column;
                gap: 10px;
            }
            
            .order-header {
                text-align: center;
            }
            
            .order-card-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
        
        @media (max-width: 576px) {
            .container {
                padding: 0 15px;
            }
            
            .welcome-message {
                padding: 20px;
            }
            
            .order-number {
                font-size: 24px;
            }
        }
        
        /* ===== UTILITY CLASSES ===== */
        .text-center { text-align: center; }
        .text-primary { color: var(--primary); }
        .text-success { color: var(--success); }
        .text-warning { color: var(--warning); }
        .text-danger { color: var(--danger); }
        .bg-light { background: var(--light); }
        .mt-20 { margin-top: 20px; }
        .mt-40 { margin-top: 40px; }
        .mb-20 { margin-bottom: 20px; }
        .mb-40 { margin-bottom: 40px; }
        .p-20 { padding: 20px; }
        .p-40 { padding: 40px; }
        .w-100 { width: 100%; }
    </style>
</head>
<body>
    <!-- HEADER -->
    <header class="header">
        <div class="container header-container">
            <a href="index.php" class="logo">
                <i class="bi bi-shop"></i>
                <span>FashionStore</span>
            </a>
            
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.php"><i class="bi bi-house"></i> Beranda</a></li>
                    <li><a href="products.php"><i class="bi bi-tags"></i> Produk</a></li>
                    <li><a href="orders.php"><i class="bi bi-cart-check"></i> Order Saya</a></li>
                    <li><a href="contact.php"><i class="bi bi-envelope"></i> Kontak</a></li>
                </ul>
            </nav>
            
            <div class="user-menu">
                <?php if (isLoggedIn()): ?>
                    <div class="user-info">
                        <i class="bi bi-person-circle"></i>
                        <span>
                            <?php 
                            if (isset($_SESSION['username'])) {
                                echo htmlspecialchars($_SESSION['username']);
                            } elseif (isset($_SESSION['user_email'])) {
                                echo htmlspecialchars($_SESSION['user_email']);
                            }
                            ?>
                            <?php if (isAdmin()): ?>
                                <span class="badge bg-danger">Admin</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <a href="logout.php" class="btn btn-outline">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </a>
                    <a href="register.php" class="btn btn-primary">
                        <i class="bi bi-person-plus"></i> Daftar
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="container page-content">
        <!-- Order Header -->
        <div class="order-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="order-number">Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></h1>
                    <p class="order-date">
                        <i class="bi bi-calendar me-2"></i>
                        <?php echo date('d F Y H:i', strtotime($order['order_date'])); ?>
                    </p>
                </div>
                <div>
                    <span class="order-status status-<?php echo $order['status']; ?>">
                        <?php 
                        $statusText = [
                            'pending' => 'Menunggu Pembayaran',
                            'processing' => 'Sedang Diproses',
                            'shipped' => 'Dalam Pengiriman',
                            'delivered' => 'Selesai',
                            'cancelled' => 'Dibatalkan'
                        ];
                        echo $statusText[$order['status']] ?? ucfirst($order['status']);
                        ?>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Welcome Message -->
        <div class="welcome-message">
            <h2>Detail Order Anda</h2>
            <p>Berikut adalah detail lengkap dari order Anda. Silakan cek status dan informasi pengiriman.</p>
            <a href="orders.php" class="btn btn-outline mt-20">
                <i class="bi bi-arrow-left"></i> Kembali ke Daftar Order
            </a>
        </div>

        <!-- Shipping Info Banner (jika ada info kurir) -->
        <?php if (!empty($order['shipping_courier']) || !empty($order['tracking_number'])): ?>
            <div class="order-card">
                <div class="order-card-header">
                    <h3 class="order-card-title"><i class="bi bi-truck"></i> Info Pengiriman</h3>
                </div>
                <div class="order-card-body">
                    <div class="customer-info">
                        <?php if (!empty($order['shipping_courier'])): ?>
                            <div class="info-item">
                                <div class="info-label">Kurir Pengiriman</div>
                                <div class="info-value"><?php echo htmlspecialchars($order['shipping_courier']); ?></div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($order['tracking_number'])): ?>
                            <div class="info-item">
                                <div class="info-label">Nomor Resi</div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($order['tracking_number']); ?>
                                    <a href="tracking.php?order_id=<?php echo $order_id; ?>" class="btn btn-sm btn-info ms-2">
                                        <i class="bi bi-eye"></i> Lacak
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($order['shipping_address'])): ?>
                            <div class="info-item">
                                <div class="info-label">Alamat Pengiriman</div>
                                <div class="info-value"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Order Items -->
        <div class="order-card">
            <div class="order-card-header">
                <h3 class="order-card-title"><i class="bi bi-cart"></i> Produk yang Dipesan</h3>
                <span><?php echo count($order_items); ?> item</span>
            </div>
            <div class="order-card-body">
                <?php if (empty($order_items)): ?>
                    <div class="text-center p-40">
                        <i class="bi bi-cart-x" style="font-size: 48px; color: #dee2e6;"></i>
                        <p class="mt-20">Tidak ada produk dalam order ini</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($order_items as $item): ?>
                        <div class="order-item">
                            <div class="order-item-image">
                                <?php if (!empty($item['product_image'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($item['product_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                         style="width: 100%; height: 100%; object-fit: cover; border-radius: 10px;">
                                <?php else: ?>
                                    <i class="bi bi-tshirt"></i>
                                <?php endif; ?>
                            </div>
                            <div class="order-item-details">
                                <div class="order-item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <span class="order-item-price"><?php echo formatRupiah($item['price']); ?></span>
                                        <span class="order-item-quantity"> × <?php echo $item['quantity']; ?></span>
                                    </div>
                                    <div class="order-item-subtotal">
                                        <?php echo formatRupiah($item['price'] * $item['quantity']); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Customer & Order Info -->
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="order-card">
                    <div class="order-card-header">
                        <h3 class="order-card-title"><i class="bi bi-person"></i> Informasi Customer</h3>
                    </div>
                    <div class="order-card-body">
                        <div class="customer-info">
                            <div class="info-item">
                                <div class="info-label">Nama Lengkap</div>
                                <div class="info-value"><?php echo htmlspecialchars($order['fullname']); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Email</div>
                                <div class="info-value"><?php echo htmlspecialchars($order['email']); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Telepon</div>
                                <div class="info-value"><?php echo htmlspecialchars($order['phone'] ?? '-'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Alamat</div>
                                <div class="info-value"><?php echo nl2br(htmlspecialchars($order['customer_address'] ?? '-')); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 mb-4">
                <div class="order-card">
                    <div class="order-card-header">
                        <h3 class="order-card-title"><i class="bi bi-receipt"></i> Ringkasan Order</h3>
                    </div>
                    <div class="order-card-body">
                        <div class="order-summary">
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <span><?php echo formatRupiah($order['total_amount']); ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Biaya Pengiriman:</span>
                                <span>Rp 0</span>
                            </div>
                            <div class="summary-row">
                                <span>Pajak:</span>
                                <span>Rp 0</span>
                            </div>
                            <div class="summary-row">
                                <span>Total:</span>
                                <span class="text-primary"><?php echo formatRupiah($order['total_amount']); ?></span>
                            </div>
                        </div>
                        
                        <div class="mt-20">
                            <div class="info-item">
                                <div class="info-label">Metode Pembayaran</div>
                                <div class="info-value"><?php echo htmlspecialchars($order['payment_method'] ?? 'Transfer Bank'); ?></div>
                            </div>

                            <?php if (strpos($order['payment_method'], 'transfer') !== false): ?>
                                <div class="info-item mt-3">
                                    <div class="info-label">Bukti Pembayaran</div>
                                    <div class="info-value">
                                        <?php if (!empty($order['payment_proof'])): ?>
                                            <span class="badge bg-success mb-2">Sudah Upload</span><br>
                                            <a href="uploads/payments/<?php echo $order['payment_proof']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-image"></i> Lihat Bukti
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark mb-2">Belum Upload</span><br>
                                            <?php if ($order['status'] == 'pending'): ?>
                                                <a href="upload-payment.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-upload"></i> Upload Sekarang
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($order['notes'])): ?>
                                <div class="info-item mt-20">
                                    <div class="info-label">Catatan</div>
                                    <div class="info-value"><?php echo nl2br(htmlspecialchars($order['notes'])); ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="order-card">
            <div class="order-card-body">
                <div class="action-buttons">
                    <a href="orders.php" class="btn btn-outline">
                        <i class="bi bi-arrow-left"></i> Kembali ke Order
                    </a>
                    
                    
                    
                    
                    <?php if ($order['status'] == 'pending'): ?>
                        <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan order ini?');" style="display: inline;">
                            <button type="submit" name="cancel_order" class="btn btn-danger">
                                <i class="bi bi-x-circle"></i> Batalkan Order
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if (isAdmin()): ?>
                        <a href="admin/orders_detail.php?id=<?php echo $order_id; ?>" class="btn btn-primary">
                            <i class="bi bi-gear"></i> Kelola Order
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>FashionStore</h3>
                    <p>Toko baju online terpercaya dengan kualitas terbaik. Kami berkomitmen memberikan pengalaman berbelanja yang terbaik untuk Anda.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Link Cepat</h3>
                    <ul class="footer-links">
                        <li><a href="index.php">Beranda</a></li>
                        <li><a href="products.php">Produk</a></li>
                        <li><a href="orders.php">Order Saya</a></li>
                        <li><a href="tracking.php">Lacak Order</a></li>
                        <li><a href="contact.php">Kontak</a></li>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Daftar</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Kontak Kami</h3>
                    <ul class="contact-info">
                        <li>
                            <i class="bi bi-envelope"></i>
                            <span>info@fashionstore.com</span>
                        </li>
                        <li>
                            <i class="bi bi-telephone"></i>
                            <span>(021) 123-4567</span>
                        </li>
                        <li>
                            <i class="bi bi-geo-alt"></i>
                            <span>Jl. Fashion No. 123, Jakarta</span>
                        </li>
                        <li>
                            <i class="bi bi-clock"></i>
                            <span>Senin - Jumat: 09:00 - 17:00</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> FashionStore. All rights reserved.</p>
                <p>Made with <i class="bi bi-heart-fill text-danger"></i> for fashion lovers</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Print invoice function
            function printInvoice() {
                const printContent = `
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Invoice Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></title>
                        <style>
                            body { font-family: Arial, sans-serif; padding: 20px; }
                            .invoice-header { text-align: center; margin-bottom: 30px; }
                            .invoice-details { margin-bottom: 20px; }
                            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                            th { background-color: #f5f5f5; }
                            .total-section { margin-top: 20px; text-align: right; }
                            .total-row { margin: 5px 0; }
                            .status { padding: 5px 10px; border-radius: 4px; font-weight: bold; }
                        </style>
                    </head>
                    <body>
                        <div class="invoice-header">
                            <h1>INVOICE</h1>
                            <h3>Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></h3>
                        </div>
                        
                        <div class="invoice-details">
                            <p><strong>Tanggal:</strong> <?php echo date('d F Y H:i', strtotime($order['order_date'])); ?></p>
                            <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['fullname']); ?></p>
                            <p><strong>Status:</strong> <span class="status"><?php echo ucfirst($order['status']); ?></span></p>
                        </div>
                        
                        <table>
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_items as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                    <td><?php echo formatRupiah($item['price']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td><?php echo formatRupiah($item['price'] * $item['quantity']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <div class="total-section">
                            <div class="total-row">
                                <strong>Total: <?php echo formatRupiah($order['total_amount']); ?></strong>
                            </div>
                        </div>
                    </body>
                    </html>
                `;
                
                const printWindow = window.open('', '_blank');
                printWindow.document.write(printContent);
                printWindow.document.close();
                printWindow.print();
            }
            
            // Attach print function to print button
            document.querySelector('button[onclick="window.print()"]').addEventListener('click', function(e) {
                e.preventDefault();
                printInvoice();
            });
        });
    </script>
</body>
</html>