<?php
// admin/dashboard.php - FIXED VERSION
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'online_store'; // SESUAIKAN DENGAN DATABASE ANDA
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // PERBAIKAN DI SINI
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Jika database tidak ada, buat database
    try {
        $pdo = new PDO("mysql:host=$host", $username, $password);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
        $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    } catch(PDOException $e2) {
        die("Database connection failed: " . $e2->getMessage());
    }
}

// Helper functions
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_role']) && $_SESSION['admin_role'] == 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function formatRupiah($number) {
    if (empty($number) || !is_numeric($number)) $number = 0;
    return 'Rp ' . number_format($number, 0, ',', '.');
}

function showFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'success';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        
        $alertClass = 'alert-' . $type;
        echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">
                ' . htmlspecialchars($message) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>';
    }
}

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    $_SESSION['redirect_url'] = 'dashboard.php';
    header('Location: login.php');
    exit();
}

// Ensure users table exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            fullname VARCHAR(100),
            email VARCHAR(100) UNIQUE,
            password VARCHAR(255),
            phone VARCHAR(20),
            address TEXT,
            role VARCHAR(20) DEFAULT 'customer',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
} catch(Exception $e) {
    // Table already exists
}

// Create necessary tables if they don't exist (simplified version)
$tablesSQL = [
    'products' => "
        CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(200) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) NOT NULL,
            stock INT DEFAULT 0,
            image VARCHAR(255),
            category VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ",
    'orders' => "
        CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            order_number VARCHAR(50),
            total_amount DECIMAL(10,2) NOT NULL,
            status VARCHAR(20) DEFAULT 'pending',
            payment_method VARCHAR(50),
            payment_proof VARCHAR(255),
            payment_date DATETIME,
            payment_status VARCHAR(20) DEFAULT 'pending',
            shipping_address TEXT,
            shipping_courier VARCHAR(50),
            tracking_number VARCHAR(100),
            notes TEXT,
            order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ",
    'order_items' => "
        CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT,
            product_id INT,
            quantity INT NOT NULL,
            price DECIMAL(10,2) NOT NULL
        )
    "
];

foreach ($tablesSQL as $table => $sql) {
    try {
        $pdo->exec($sql);
    } catch(Exception $e) {
        // Table already exists
    }
}

// Add sample data if empty for testing
try {
    // Check if products table is empty
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
    $productCount = $stmt->fetch()['count'];
    
    if ($productCount == 0) {
        // Add sample products
        $products = [
            ['Kaos Polos Premium', 'Kaos katun premium dengan bahan nyaman', 129000, 50, 'kaos-premium.jpg', 'T-Shirt'],
            ['Jaket Denim', 'Jaket denim klasik dengan potongan modern', 349000, 25, 'jaket-denim.jpg', 'Jacket'],
            ['Celana Chino', 'Celana chino pria untuk aktivitas sehari-hari', 229000, 35, 'celana-chino.jpg', 'Pants'],
            ['Dress Elegan', 'Dress wanita dengan bahan flowy', 279000, 20, 'dress-elegan.jpg', 'Dress'],
            ['Kemeja Flanel', 'Kemeja flanel hangat untuk musim dingin', 199000, 40, 'kemeja-flanel.jpg', 'Shirt']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, image, category) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($products as $product) {
            $stmt->execute($product);
        }
    }
} catch(Exception $e) {
    // Ignore errors for sample data
}

// Initialize all stats variables
$today = date('Y-m-d');
$firstDayMonth = date('Y-m-01');
$lastDayMonth = date('Y-m-t');

$todayStats = ['total_orders' => 0, 'total_revenue' => 0];
$monthStats = ['total_orders' => 0, 'total_revenue' => 0];
$productCount = 0;
$customerCount = 0;
$pendingOrders = 0;
$lowStock = 0;
$outOfStock = 0;
$recentOrders = [];
$bestSellers = [];

// Get all statistics with try-catch for each query
try {
    // Total penjualan hari ini
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_orders, 
               COALESCE(SUM(total_amount), 0) as total_revenue 
        FROM orders 
        WHERE DATE(order_date) = ? 
        AND status IN ('processing', 'shipped', 'delivered')
    ");
    $stmt->execute([$today]);
    $todayStats = $stmt->fetch();
} catch(Exception $e) {
    $todayStats = ['total_orders' => 0, 'total_revenue' => 0];
}

try {
    // Total penjualan bulan ini
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_orders, 
               COALESCE(SUM(total_amount), 0) as total_revenue 
        FROM orders 
        WHERE DATE(order_date) BETWEEN ? AND ? 
        AND status IN ('processing', 'shipped', 'delivered')
    ");
    $stmt->execute([$firstDayMonth, $lastDayMonth]);
    $monthStats = $stmt->fetch();
} catch(Exception $e) {
    $monthStats = ['total_orders' => 0, 'total_revenue' => 0];
}

try {
    // Total produk
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
    $productCount = $stmt->fetch()['total'];
} catch(Exception $e) {
    $productCount = 0;
}

try {
    // Total pelanggan
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
    $customerCount = $stmt->fetch()['total'];
} catch(Exception $e) {
    $customerCount = 0;
}

try {
    // Order pending
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE status = 'pending'");
    $pendingOrders = $stmt->fetch()['total'];
} catch(Exception $e) {
    $pendingOrders = 0;
}

try {
    // Produk stok menipis (< 10)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock < 10 AND stock > 0");
    $lowStock = $stmt->fetch()['total'];
} catch(Exception $e) {
    $lowStock = 0;
}

try {
    // Produk habis
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock = 0");
    $outOfStock = $stmt->fetch()['total'];
} catch(Exception $e) {
    $outOfStock = 0;
}

try {
    // Order terbaru
    $stmt = $pdo->query("
        SELECT o.*, u.fullname 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.order_date DESC 
        LIMIT 5
    ");
    $recentOrders = $stmt->fetchAll();
} catch(Exception $e) {
    $recentOrders = [];
}

try {
    // Produk terlaris
    $stmt = $pdo->query("
        SELECT p.name, COALESCE(SUM(oi.quantity), 0) as total_sold
        FROM products p
        LEFT JOIN order_items oi ON p.id = oi.product_id
        LEFT JOIN orders o ON oi.order_id = o.id AND o.status IN ('delivered', 'shipped')
        GROUP BY p.id
        ORDER BY total_sold DESC
        LIMIT 5
    ");
    $bestSellers = $stmt->fetchAll();
} catch(Exception $e) {
    $bestSellers = [];
}

// Set default admin info if not set
if (!isset($_SESSION['admin_name'])) {
    $_SESSION['admin_name'] = 'Administrator';
    $_SESSION['admin_email'] = 'admin@toko.com';
    $_SESSION['admin_role'] = 'admin';
    $_SESSION['admin_id'] = 1;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a56d4;
            --success: #06d6a0;
            --warning: #ffd166;
            --danger: #ef476f;
            --info: #118ab2;
            --dark: #2b2d42;
            --light: #f8f9fa;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--dark);
        }
        
        .stat-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .card-primary .stat-icon { background: rgba(67, 97, 238, 0.1); color: var(--primary); }
        .card-success .stat-icon { background: rgba(6, 214, 160, 0.1); color: var(--success); }
        .card-warning .stat-icon { background: rgba(255, 209, 102, 0.1); color: var(--warning); }
        .card-danger .stat-icon { background: rgba(239, 71, 111, 0.1); color: var(--danger); }
        .card-info .stat-icon { background: rgba(17, 138, 178, 0.1); color: var(--info); }
        .card-dark .stat-icon { background: rgba(43, 45, 66, 0.1); color: var(--dark); }
        
        .recent-table th {
            border-top: none;
            font-weight: 600;
            color: var(--dark);
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 1px;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .best-seller-img {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .welcome-card {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .welcome-text {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .welcome-subtext {
            opacity: 0.9;
        }
        
        .btn-admin {
            background: var(--primary);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-admin:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-admin-outline {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 6px 15px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-admin-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        /* Header Styles */
        .admin-header {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .admin-logo {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .admin-logo i {
            font-size: 24px;
        }
        
        /* Sidebar Styles */
        .sidebar {
            background: white;
            min-height: calc(100vh - 70px);
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            padding: 20px 0;
            position: sticky;
            top: 70px;
            height: calc(100vh - 70px);
            overflow-y: auto;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--dark);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu a:hover {
            background: rgba(67, 97, 238, 0.05);
            color: var(--primary);
            border-left-color: var(--primary);
        }
        
        .sidebar-menu a.active {
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary);
            border-left-color: var(--primary);
        }
        
        .sidebar-menu i {
            width: 24px;
            margin-right: 10px;
            font-size: 18px;
        }
        
        .menu-title {
            padding: 15px 20px 10px;
            color: #6c757d;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                height: auto;
                position: static;
            }
            
            .stat-value {
                font-size: 22px;
            }
            
            .welcome-text {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="admin-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <a href="dashboard.php" class="admin-logo">
                        <i class="bi bi-speedometer2"></i>
                        <span>Admin Panel</span>
                    </a>
                </div>
                
                <div class="d-flex align-items-center gap-3">
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle d-flex align-items-center" type="button" 
                                data-bs-toggle="dropdown">
                            <div class="me-2">
                                <i class="bi bi-person-circle" style="font-size: 24px;"></i>
                            </div>
                            <div class="text-start">
                                <small>Halo,</small>
                                <div class="fw-bold"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></div>
                            </div>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#"><i class="bi bi-person"></i> Profile</a></li>
                            <li><a class="dropdown-item" href="#"><i class="bi bi-gear"></i> Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </header>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar">
                <ul class="sidebar-menu">
                    <li class="menu-title">MAIN MENU</li>
                    <li>
                        <a href="dashboard.php" class="active">
                            <i class="bi bi-speedometer2"></i>
                            Dashboard
                        </a>
                    </li>
                    
                    <li class="menu-title">MANAGEMENT</li>
                    <li>
                        <a href="products.php">
                            <i class="bi bi-tshirt"></i>
                            Products
                            <?php if (($lowStock + $outOfStock) > 0): ?>
                                <span class="badge bg-danger ms-auto"><?php echo $lowStock + $outOfStock; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="orders.php">
                            <i class="bi bi-cart-check"></i>
                            Orders
                            <?php if ($pendingOrders > 0): ?>
                                <span class="badge bg-danger ms-auto"><?php echo $pendingOrders; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="customers.php">
                            <i class="bi bi-people"></i>
                            Customers
                            <?php if ($customerCount > 0): ?>
                                <span class="badge bg-info ms-auto"><?php echo $customerCount; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    
                    <li class="menu-title">SYSTEM</li>
                    <li>
                        <a href="settings.php">
                            <i class="bi bi-gear"></i>
                            Settings
                        </a>
                    </li>
                    <li>
                        <a href="logout.php">
                            <i class="bi bi-box-arrow-right text-danger"></i>
                            <span class="text-danger">Logout</span>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <!-- Welcome Card -->
                <div class="welcome-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="welcome-text">Selamat Datang, <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!</h1>
                            <p class="welcome-subtext mb-0"><?php echo date('l, d F Y H:i'); ?></p>
                        </div>
                        <div>
                            <button onclick="location.href='products_create.php'" class="btn btn-light">
                                <i class="bi bi-plus-circle"></i> Tambah Produk Baru
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Flash Message -->
                <?php showFlashMessage(); ?>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-6 col-lg-3 mb-4">
                        <div class="card card-primary stat-card">
                            <div class="card-body">
                                <div class="stat-icon">
                                    <i class="bi bi-currency-exchange"></i>
                                </div>
                                <h3 class="stat-value"><?php echo formatRupiah($todayStats['total_revenue']); ?></h3>
                                <p class="stat-label">Penjualan Hari Ini</p>
                                <small class="text-muted"><?php echo $todayStats['total_orders']; ?> order</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-3 mb-4">
                        <div class="card card-success stat-card">
                            <div class="card-body">
                                <div class="stat-icon">
                                    <i class="bi bi-calendar-check"></i>
                                </div>
                                <h3 class="stat-value"><?php echo formatRupiah($monthStats['total_revenue']); ?></h3>
                                <p class="stat-label">Penjualan Bulan Ini</p>
                                <small class="text-muted"><?php echo $monthStats['total_orders']; ?> order</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-3 mb-4">
                        <div class="card card-warning stat-card">
                            <div class="card-body">
                                <div class="stat-icon">
                                    <i class="bi bi-clock-history"></i>
                                </div>
                                <h3 class="stat-value"><?php echo $pendingOrders; ?></h3>
                                <p class="stat-label">Order Pending</p>
                                <small class="text-muted">Menunggu konfirmasi</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-3 mb-4">
                        <div class="card card-danger stat-card">
                            <div class="card-body">
                                <div class="stat-icon">
                                    <i class="bi bi-exclamation-triangle"></i>
                                </div>
                                <h3 class="stat-value"><?php echo $lowStock; ?></h3>
                                <p class="stat-label">Stok Menipis</p>
                                <small class="text-muted"><?php echo $outOfStock; ?> produk habis</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Row 2: Products & Customers -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-4">
                        <div class="card card-info stat-card">
                            <div class="card-body">
                                <div class="stat-icon">
                                    <i class="bi bi-tshirt"></i>
                                </div>
                                <h3 class="stat-value"><?php echo $productCount; ?></h3>
                                <p class="stat-label">Total Produk</p>
                                <small class="text-muted"> Tersedia di katalog</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-4">
                        <div class="card card-dark stat-card">
                            <div class="card-body">
                                <div class="stat-icon">
                                    <i class="bi bi-people"></i>
                                </div>
                                <h3 class="stat-value"><?php echo $customerCount; ?></h3>
                                <p class="stat-label">Total Pelanggan</p>
                                <small class="text-muted">Registered users</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Orders & Best Sellers -->
                <div class="row">
                    <!-- Recent Orders -->
                    <div class="col-lg-8 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="section-title">Order Terbaru</h5>
                                
                                <?php if (empty($recentOrders)): ?>
                                    <div class="text-center py-5">
                                        <i class="bi bi-inbox" style="font-size: 48px; color: #dee2e6;"></i>
                                        <p class="text-muted mt-3">Belum ada order</p>
                                        <button onclick="location.href='admin/products/products_create.php'  " class="btn btn-admin">
                                            <i class="bi bi-plus-circle"></i> Buat Order Test
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover recent-table">
                                            <thead>
                                                <tr>
                                                    <th>Order ID</th>
                                                    <th>Customer</th>
                                                    <th>Total</th>
                                                    <th>Status</th>
                                                    <th>Tanggal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recentOrders as $order): ?>
                                                <tr>
                                                    <td>
                                                        <strong>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($order['fullname'] ?? 'Customer'); ?></td>
                                                    <td><?php echo formatRupiah($order['total_amount'] ?? 0); ?></td>
                                                    <td>
                                                        <span class="status-badge status-<?php echo $order['status'] ?? 'pending'; ?>">
                                                            <?php 
                                                            $statusText = [
                                                                'pending' => 'Pending',
                                                                'processing' => 'Diproses',
                                                                'shipped' => 'Dikirim',
                                                                'delivered' => 'Selesai',
                                                                'cancelled' => 'Batal'
                                                            ];
                                                            echo $statusText[$order['status']] ?? 'Pending';
                                                            ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('d/m/Y', strtotime($order['order_date'])); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="text-end mt-3">
                                        <button onclick="location.href='orders.php'" class="btn btn-admin">
                                            Lihat Semua Order <i class="bi bi-arrow-right"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Best Sellers -->
                    <div class="col-lg-4 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="section-title">Produk Terlaris</h5>
                                
                                <?php if (empty($bestSellers)): ?>
                                    <div class="text-center py-5">
                                        <i class="bi bi-graph-up" style="font-size: 48px; color: #dee2e6;"></i>
                                        <p class="text-muted mt-3">Belum ada penjualan</p>
                                        <button onclick="location.href='products_create.php'" class="btn btn-admin-outline">
                                            <i class="bi bi-plus-circle"></i> Tambah Produk
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($bestSellers as $index => $product): ?>
                                        <div class="list-group-item border-0 px-0 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="best-seller-img me-3">
                                                    <span class="fw-bold">#<?php echo $index + 1; ?></span>
                                                </div>
                                                
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                                                    <small class="text-muted">Terjual: <?php echo $product['total_sold']; ?> pcs</small>
                                                </div>
                                                <div class="badge bg-success rounded-pill">
                                                    Best
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="text-center mt-3">
                                        <button onclick="location.href='products.php'" class="btn btn-admin-outline btn-sm">
                                            <i class="bi bi-list"></i> Lihat Semua Produk
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="section-title">Quick Actions</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <button onclick="location.href='products/products_create.php'" class="btn btn-admin w-100 py-3">
                                            <i class="bi bi-plus-lg"></i><br>
                                            Tambah Produk
                                        </button> 
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <button onclick="location.href='orders_create.php'" class="btn btn-success w-100 py-3">
                                            <i class="bi bi-cart-plus"></i><br>
                                            Buat Order
                                        </button>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <button onclick="location.href='customers.php'" class="btn btn-info w-100 py-3">
                                            <i class="bi bi-person-plus"></i><br>
                                            Tambah Customer
                                        </button>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <button onclick="location.href='reports.php'" class="btn btn-warning w-100 py-3">
                                            <i class="bi bi-graph-up"></i><br>
                                            Lihat Report
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide alert after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.classList.remove('show');
                    setTimeout(() => alert.remove(), 150);
                }, 5000);
            });
            
            // Update time every minute
            function updateTime() {
                const now = new Date();
                const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                
                const day = days[now.getDay()];
                const date = now.getDate();
                const month = months[now.getMonth()];
                const year = now.getFullYear();
                const hours = now.getHours().toString().padStart(2, '0');
                const minutes = now.getMinutes().toString().padStart(2, '0');
                
                document.querySelector('.welcome-subtext').textContent = 
                    `${day}, ${date} ${month} ${year} ${hours}:${minutes}`;
            }
            
            updateTime();
            setInterval(updateTime, 60000);
        });
    </script>
</body>
</html>