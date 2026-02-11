<?php
// File: orders-detail.php
session_start();

// Database configuration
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
    return 'Rp ' . number_format($number, 0, ',', '.');
}

function getStatusBadge($status) {
    $statuses = [
        'pending' => ['class' => 'warning', 'text' => 'Menunggu', 'icon' => 'bi-clock'],
        'processing' => ['class' => 'info', 'text' => 'Diproses', 'icon' => 'bi-gear'],
        'shipped' => ['class' => 'primary', 'text' => 'Dikirim', 'icon' => 'bi-truck'],
        'delivered' => ['class' => 'success', 'text' => 'Selesai', 'icon' => 'bi-check-circle'],
        'cancelled' => ['class' => 'danger', 'text' => 'Dibatalkan', 'icon' => 'bi-x-circle']
    ];
    
    $status = $statuses[$status] ?? $statuses['pending'];
    return '<span class="badge bg-' . $status['class'] . '"><i class="bi ' . $status['icon'] . '"></i> ' . $status['text'] . '</span>';
}

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php?redirect=orders-detail.php');
    exit();
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($order_id <= 0) {
    header('Location: orders.php');
    exit();
}

// Initialize variables
$order = null;
$order_items = [];
$status_history = [];
$error = '';

// Fetch order details
try {
    // Get order info
    $stmt = $pdo->prepare("
        SELECT o.*, u.fullname, u.email, u.phone, u.address
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.id = ? AND (o.user_id = ? OR ? = 1)
    ");
    
    $is_admin = isAdmin() ? 1 : 0;
    $stmt->execute([$order_id, $_SESSION['user_id'], $is_admin]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header('Location: orders.php?error=order_not_found');
        exit();
    }
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name, p.image, p.price as product_price
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();
    
    // Try to get order status history (table might not exist yet)
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM order_status_history 
            WHERE order_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$order_id]);
        $status_history = $stmt->fetchAll();
    } catch(Exception $e) {
        // Table doesn't exist yet, we'll create it later
        $status_history = [];
    }
    
} catch(Exception $e) {
    $error = "Error fetching order details: " . $e->getMessage();
}

// Handle status update (admin only)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status']) && isAdmin()) {
    $new_status = $_POST['status'] ?? '';
    $status_note = $_POST['status_note'] ?? '';
    
    if (!empty($new_status)) {
        try {
            $pdo->beginTransaction();
            
            // Update order status
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);
            
            // Try to add to status history (create table if not exists)
            try {
                // Create table if not exists
                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS order_status_history (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        order_id INT,
                        status VARCHAR(20),
                        note TEXT,
                        updated_by INT,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        INDEX idx_order_id (order_id)
                    )
                ");
                
                // Add to status history
                $stmt = $pdo->prepare("
                    INSERT INTO order_status_history (order_id, status, note, updated_by)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $order_id, 
                    $new_status, 
                    $status_note,
                    $_SESSION['user_id']
                ]);
            } catch(Exception $e) {
                // Couldn't create/insert to history table, but continue
                error_log("Failed to update status history: " . $e->getMessage());
            }
            
            $pdo->commit();
            
            // Refresh page
            header("Location: orders-detail.php?id=$order_id&success=status_updated");
            exit();
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Gagal update status: " . $e->getMessage();
        }
    }
}

// Handle order cancellation (customer only)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_order']) && !isAdmin()) {
    if ($order && $order['status'] == 'pending') {
        try {
            $pdo->beginTransaction();
            
            // Update order status to cancelled
            $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ?");
            $stmt->execute([$order_id, $_SESSION['user_id']]);
            
            // Try to add to status history
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO order_status_history (order_id, status, note, updated_by)
                    VALUES (?, 'cancelled', 'Dibatalkan oleh pelanggan', ?)
                ");
                $stmt->execute([$order_id, $_SESSION['user_id']]);
            } catch(Exception $e) {
                // Ignore if history table doesn't exist
            }
            
            $pdo->commit();
            
            // Refresh page
            header("Location: orders-detail.php?id=$order_id&success=order_cancelled");
            exit();
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Gagal membatalkan order: " . $e->getMessage();
        }
    } else {
        $error = "Order tidak dapat dibatalkan karena sudah diproses";
    }
}

// Generate display order number
$display_order_number = 'ORD-' . str_pad($order['id'] ?? 0, 6, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Order - FashionStore</title>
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            background: var(--light);
            border-radius: var(--border-radius);
        }
        
        /* ===== ORDER DETAIL STYLES ===== */
        .order-detail-container {
            max-width: 1000px;
            margin: 40px auto;
        }
        
        .page-header {
            background: white;
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }
        
        .order-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
            margin: 0;
        }
        
        .order-meta {
            display: flex;
            gap: 20px;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .order-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .card-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light);
        }
        
        .order-items-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .order-items-table th {
            background: var(--light);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #dee2e6;
        }
        
        .order-items-table td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: top;
        }
        
        .order-items-table tr:last-child td {
            border-bottom: none;
        }
        
        .product-cell {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .product-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }
        
        .product-info h4 {
            margin: 0 0 5px 0;
            font-size: 1.1rem;
        }
        
        .product-info p {
            margin: 0;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .amount-cell {
            font-weight: 600;
            color: var(--dark);
        }
        
        .order-summary {
            background: var(--light);
            padding: 25px;
            border-radius: var(--border-radius);
            margin-top: 20px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .summary-row:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.2rem;
            color: var(--primary);
        }
        
        .order-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid var(--light);
        }
        
        .status-timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .status-timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }
        
        .status-item {
            position: relative;
            padding: 15px 0;
        }
        
        .status-item::before {
            content: '';
            position: absolute;
            left: -27px;
            top: 20px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--gray);
            border: 3px solid white;
            box-shadow: 0 0 0 3px #dee2e6;
        }
        
        .status-item.completed::before {
            background: var(--success);
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.2);
        }
        
        .status-item.current::before {
            background: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(67, 97, 238, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(67, 97, 238, 0); }
            100% { box-shadow: 0 0 0 0 rgba(67, 97, 238, 0); }
        }
        
        .status-content h5 {
            margin: 0 0 5px 0;
            font-size: 1rem;
        }
        
        .status-content p {
            margin: 0;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .status-content small {
            color: var(--gray);
            font-size: 0.8rem;
        }
        
        .alert {
            border-radius: var(--border-radius);
            border: none;
            padding: 15px 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid var(--success);
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid var(--danger);
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid var(--accent);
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
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 20px;
            }
            
            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px;
            }
            
            .order-header {
                flex-direction: column;
                gap: 15px;
            }
            
            .order-items-table {
                display: block;
                overflow-x: auto;
            }
            
            .product-cell {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .order-actions {
                flex-direction: column;
            }
        }
        
        @media (max-width: 576px) {
            .container {
                padding: 0 15px;
            }
            
            .order-card, .page-header {
                padding: 20px;
            }
            
            .order-title {
                font-size: 1.5rem;
            }
        }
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
                    <li><a href="tracking.php"><i class="bi bi-truck"></i> Lacak Order</a></li>
                    <li><a href="contact.php"><i class="bi bi-envelope"></i> Kontak</a></li>
                    <?php if (isAdmin()): ?>
                        <li><a href="admin/dashboard.php"><i class="bi bi-speedometer2"></i> Admin</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            
            <div class="user-menu">
                <?php if (isLoggedIn()): ?>
                    <div class="user-info">
                        <i class="bi bi-person-circle"></i>
                        <span>
                            <?php echo htmlspecialchars($_SESSION['username'] ?? $_SESSION['user_email'] ?? 'User'); ?>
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

    <!-- ORDER DETAIL CONTENT -->
    <main class="container order-detail-container">
        <!-- Success/Error Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success mb-4">
                <i class="bi bi-check-circle"></i>
                <?php 
                $messages = [
                    'status_updated' => 'Status order berhasil diperbarui.',
                    'order_cancelled' => 'Order berhasil dibatalkan.'
                ];
                echo $messages[$_GET['success']] ?? 'Operasi berhasil.';
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-4">
                <i class="bi bi-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!$order): ?>
            <div class="alert alert-danger mb-4">
                <i class="bi bi-exclamation-triangle"></i>
                Order tidak ditemukan atau Anda tidak memiliki akses.
            </div>
            <div class="text-center">
                <a href="orders.php" class="btn btn-primary">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar Order
                </a>
            </div>
        <?php else: ?>
        
        <!-- Page Header -->
        <div class="page-header">
            <div class="order-header">
                <div>
                    <h1 class="order-title">Detail Order</h1>
                    <div class="order-meta">
                        <span><i class="bi bi-calendar"></i> <?php echo date('d F Y H:i', strtotime($order['order_date'])); ?></span>
                        <span><?php echo getStatusBadge($order['status']); ?></span>
                    </div>
                </div>
                <div class="text-end">
                    <h2 class="text-primary"><?php echo $display_order_number; ?></h2>
                    <p class="text-muted">Nomor Order</p>
                </div>
            </div>
            
            <div class="order-info-grid">
                <div class="row mt-4">
                    <div class="col-md-4">
                        <h5><i class="bi bi-person"></i> Informasi Pelanggan</h5>
                        <p class="mb-1"><strong><?php echo htmlspecialchars($order['fullname']); ?></strong></p>
                        <p class="mb-1"><?php echo htmlspecialchars($order['email']); ?></p>
                        <p class="mb-1"><?php echo htmlspecialchars($order['phone']); ?></p>
                        <p class="mb-0 text-muted"><?php echo nl2br(htmlspecialchars($order['address'])); ?></p>
                    </div>
                    <div class="col-md-4">
                        <h5><i class="bi bi-truck"></i> Pengiriman</h5>
                        <p class="mb-1"><strong>Alamat Pengiriman:</strong></p>
                        <p class="mb-1 text-muted"><?php echo nl2br(htmlspecialchars($order['shipping_address'] ?? $order['address'])); ?></p>
                        <p class="mb-0"><strong>Metode:</strong> <?php echo htmlspecialchars($order['shipping_method'] ?? 'Standard Delivery'); ?></p>
                    </div>
                    <div class="col-md-4">
                        <h5><i class="bi bi-credit-card"></i> Pembayaran</h5>
                        <p class="mb-1"><strong>Metode:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                        <p class="mb-1"><strong>Status Pembayaran:</strong> 
                            <span class="badge bg-<?php echo ($order['payment_status'] ?? 'pending') == 'paid' ? 'success' : 'warning'; ?>">
                                <?php echo ($order['payment_status'] ?? 'pending') == 'paid' ? 'Lunas' : 'Menunggu'; ?>
                            </span>
                        </p>
                        <?php if (!empty($order['payment_proof'])): ?>
                            <div class="mt-2">
                                <a href="uploads/payments/<?php echo $order['payment_proof']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-image"></i> Lihat Bukti Transfer
                                </a>
                            </div>
                        <?php elseif (stripos($order['payment_method'], 'transfer') !== false && $order['status'] == 'pending'): ?>
                            <div class="mt-2 text-danger" style="font-size: 13px;">
                                <i class="bi bi-info-circle"></i> Belum upload bukti. <br>
                                <a href="payment.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary mt-1">Upload Bukti</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Order Items -->
        <div class="order-card">
            <h3 class="card-title">Detail Pembelian</h3>
            
            <?php if (empty($order_items)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Tidak ada item dalam order ini.
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="order-items-table">
                    <thead>
                        <tr>
                            <th width="50%">Produk</th>
                            <th width="15%">Harga</th>
                            <th width="15%">Jumlah</th>
                            <th width="20%">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <div class="product-image">
                                        <i class="bi bi-tshirt"></i>
                                    </div>
                                    <div class="product-info">
                                        <h4><?php echo htmlspecialchars($item['product_name'] ?? 'Produk'); ?></h4>
                                        <p>SKU: <?php echo $item['product_id']; ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="amount-cell"><?php echo formatRupiah($item['price']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td class="amount-cell"><?php echo formatRupiah($item['price'] * $item['quantity']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Order Summary -->
            <div class="order-summary">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span><?php echo formatRupiah($order['total_amount']); ?></span>
                </div>
                <div class="summary-row">
                    <span>Biaya Pengiriman</span>
                    <span><?php echo formatRupiah($order['shipping_cost'] ?? 0); ?></span>
                </div>
                <div class="summary-row">
                    <span>Pajak</span>
                    <span><?php echo formatRupiah($order['tax'] ?? 0); ?></span>
                </div>
                <div class="summary-row">
                    <span>Diskon</span>
                    <span class="text-success">-<?php echo formatRupiah($order['discount'] ?? 0); ?></span>
                </div>
                <div class="summary-row">
                    <span>Total Pembayaran</span>
                    <span><?php echo formatRupiah($order['total_amount']); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Order Actions -->
            <div class="order-actions">
                <a href="orders.php" class="btn btn-outline">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar Order
                </a>
                
                <?php if (!isAdmin() && $order['status'] == 'pending'): ?>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin membatalkan order ini?');">
                        <button type="submit" name="cancel_order" class="btn btn-danger">
                            <i class="bi bi-x-circle"></i> Batalkan Order
                        </button>
                    </form>
                <?php endif; ?>
                
               
            </div>
        </div>
        
        <!-- Order Status -->
        <div class="order-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="card-title mb-0">Status Order</h3>
                <?php if (isAdmin()): ?>
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#updateStatusModal">
                        <i class="bi bi-pencil"></i> Update Status
                    </button>
                <?php endif; ?>
            </div>
            
            <div class="status-timeline">
                <?php 
                $statuses = [
                    'pending' => ['title' => 'Order Diterima', 'desc' => 'Order telah diterima dan menunggu konfirmasi'],
                    'processing' => ['title' => 'Sedang Diproses', 'desc' => 'Order sedang diproses dan dikemas'],
                    'shipped' => ['title' => 'Dikirim', 'desc' => 'Order telah dikirim ke alamat Anda'],
                    'delivered' => ['title' => 'Selesai', 'desc' => 'Order telah sampai dan diterima']
                ];
                
                $current_status = $order['status'];
                $status_keys = array_keys($statuses);
                $current_index = array_search($current_status, $status_keys);
                $current_index = $current_index !== false ? $current_index : 0;
                
                foreach ($statuses as $key => $status):
                    $is_completed = array_search($key, $status_keys) <= $current_index;
                    $is_current = $key == $current_status;
                ?>
                <div class="status-item <?php echo $is_completed ? 'completed' : ''; ?> <?php echo $is_current ? 'current' : ''; ?>">
                    <div class="status-content">
                        <h5><?php echo $status['title']; ?></h5>
                        <p><?php echo $status['desc']; ?></p>
                        <?php if ($is_current): ?>
                            <small><i class="bi bi-clock"></i> Saat ini</small>
                        <?php elseif ($is_completed): ?>
                            <small><i class="bi bi-check"></i> Selesai</small>
                        <?php else: ?>
                            <small><i class="bi bi-clock"></i> Menunggu</small>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Status History -->
        <?php if (!empty($status_history)): ?>
        <div class="order-card">
            <h3 class="card-title">Riwayat Status</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th width="25%">Tanggal</th>
                            <th width="25%">Status</th>
                            <th width="40%">Catatan</th>
                            <th width="10%">Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($status_history as $history): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($history['created_at'])); ?></td>
                            <td><?php echo getStatusBadge($history['status']); ?></td>
                            <td><?php echo htmlspecialchars($history['note'] ?? '-'); ?></td>
                            <td>
                                <?php 
                                if ($history['updated_by'] == $_SESSION['user_id']) {
                                    echo 'Anda';
                                } else {
                                    // Fetch user who updated
                                    try {
                                        $stmt = $pdo->prepare("SELECT fullname FROM users WHERE id = ?");
                                        $stmt->execute([$history['updated_by']]);
                                        $updater = $stmt->fetch();
                                        echo htmlspecialchars($updater['fullname'] ?? 'System');
                                    } catch(Exception $e) {
                                        echo 'System';
                                    }
                                }
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </main>

    <!-- Update Status Modal (Admin Only) -->
    <?php if (isAdmin() && $order): ?>
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Status Order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Status Baru</label>
                            <select name="status" class="form-select" required>
                                <option value="">Pilih Status</option>
                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Catatan (Opsional)</label>
                            <textarea name="status_note" class="form-control" rows="3" placeholder="Tambahkan catatan untuk status ini..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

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
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-dismiss alerts after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });
            
            // Print invoice
            document.getElementById('printInvoice')?.addEventListener('click', function() {
                window.print();
            });
            
            // Confirm order cancellation
            document.querySelector('form[onsubmit]')?.addEventListener('submit', function(e) {
                if (!confirm('Yakin ingin membatalkan order ini?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>