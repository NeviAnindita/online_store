<?php
// admin/orders_edit.php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

// Helper functions - SESUAIKAN DENGAN orders.php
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
    $_SESSION['redirect_url'] = 'orders_edit.php';
    header('Location: login.php');
    exit();
}

// Set default admin info if not set
if (!isset($_SESSION['admin_name'])) {
    $_SESSION['admin_name'] = 'Administrator';
    $_SESSION['admin_email'] = 'admin@toko.com';
    $_SESSION['admin_role'] = 'admin';
    $_SESSION['admin_id'] = 1;
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id <= 0) {
    $_SESSION['flash_message'] = "Order ID tidak valid";
    $_SESSION['flash_type'] = 'danger';
    redirect("orders.php");
}

// Initialize variables
$error = '';
$success = '';
$order = null;
$order_items = [];
$customers = [];
$products = [];

// Fetch order details
try {
    // Get order details
    $stmt = $pdo->prepare("
        SELECT o.*, u.fullname, u.email, u.phone, u.address 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        $_SESSION['flash_message'] = "Order tidak ditemukan";
        $_SESSION['flash_type'] = 'danger';
        redirect("orders.php");
    }
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name, p.stock as product_stock,
               p.price as product_current_price
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();
    
    // Fetch all customers for dropdown
    $stmt = $pdo->query("SELECT id, fullname, email FROM users WHERE role = 'customer' ORDER BY fullname");
    $customers = $stmt->fetchAll();
    
    // Fetch all products for dropdown
    $stmt = $pdo->query("SELECT id, name, price, stock FROM products ORDER BY name");
    $products = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_order'])) {
        $user_id = $_POST['user_id'] ?? '';
        $status = $_POST['status'] ?? '';
        $payment_method = $_POST['payment_method'] ?? '';
        $shipping_address = trim($_POST['shipping_address'] ?? '');
        
        // Validate required fields
        if (empty($user_id)) {
            $error = "Pelanggan harus dipilih";
        } elseif (empty($status)) {
            $error = "Status harus dipilih";
        } elseif (empty($payment_method)) {
            $error = "Metode pembayaran harus dipilih";
        } elseif (empty($shipping_address)) {
            $error = "Alamat pengiriman harus diisi";
        } else {
            try {
                // Start transaction
                $pdo->beginTransaction();
                
                // Update order
                $stmt = $pdo->prepare("
                    UPDATE orders 
                    SET user_id = ?, 
                        status = ?, 
                        payment_method = ?, 
                        shipping_address = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $user_id,
                    $status,
                    $payment_method,
                    $shipping_address,
                    $order_id
                ]);
                
                // Handle order items updates
                if (isset($_POST['product_id'])) {
                    $product_ids = $_POST['product_id'] ?? [];
                    $quantities = $_POST['quantity'] ?? [];
                    $prices = $_POST['price'] ?? [];
                    
                    // Delete existing order items
                    $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
                    $stmt->execute([$order_id]);
                    
                    // Insert new order items
                    $total_amount = 0;
                    $stmt = $pdo->prepare("
                        INSERT INTO order_items (order_id, product_id, quantity, price) 
                        VALUES (?, ?, ?, ?)
                    ");
                    
                    for ($i = 0; $i < count($product_ids); $i++) {
                        $product_id = intval($product_ids[$i]);
                        $quantity = intval($quantities[$i]);
                        $price = floatval($prices[$i]);
                        
                        if ($product_id > 0 && $quantity > 0 && $price > 0) {
                            $stmt->execute([$order_id, $product_id, $quantity, $price]);
                            $total_amount += ($quantity * $price);
                        }
                    }
                    
                    // Update total amount
                    $stmt = $pdo->prepare("UPDATE orders SET total_amount = ? WHERE id = ?");
                    $stmt->execute([$total_amount, $order_id]);
                }
                
                // Commit transaction
                $pdo->commit();
                
                $_SESSION['flash_message'] = "Order berhasil diperbarui";
                $_SESSION['flash_type'] = 'success';
                redirect("orders_detail.php?id=$order_id");
                
            } catch(PDOException $e) {
                // Rollback transaction
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = "Gagal memperbarui order: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Order - Admin Toko Online</title>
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
        
        /* Main Content */
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .page-subtitle {
            color: #6c757d;
            font-size: 14px;
        }
        
        /* Order Card */
        .order-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .order-card .card-header {
            background: white;
            border-bottom: 1px solid #eee;
            font-weight: 600;
            font-size: 18px;
            padding: 20px;
            border-radius: 15px 15px 0 0;
        }
        
        .order-card .card-body {
            padding: 25px;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        /* Form Styles */
        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            padding: 10px 15px;
            border: 1px solid #dee2e6;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        /* Button Styles */
        .btn-admin {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-admin:hover {
            background: var(--secondary);
            color: white;
            transform: translateY(-2px);
        }
        
        .btn-outline-admin {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-outline-admin:hover {
            background: var(--primary);
            color: white;
        }
        
        /* Order Items Table */
        .table-items th {
            background: #f8f9fa;
            font-weight: 600;
        }
        
        .table-items .form-control-sm {
            width: 80px;
        }
        
        .product-select {
            min-width: 250px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                height: auto;
                position: static;
            }
            
            .order-card .card-body {
                padding: 15px;
            }
            
            .product-select {
                min-width: 200px;
            }
        }
        
        /* Alert Custom */
        .alert-custom {
            border-radius: 10px;
            border: none;
        }
        
        /* Required field */
        .required::after {
            content: " *";
            color: var(--danger);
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
                            <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person"></i> Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear"></i> Settings</a></li>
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
                        <a href="dashboard.php">
                            <i class="bi bi-speedometer2"></i>
                            Dashboard
                        </a>
                    </li>
                    
                    <li class="menu-title">MANAGEMENT</li>
                    <li>
                        <a href="products.php">
                            <i class="bi bi-tshirt"></i>
                            Products
                        </a>
                    </li>
                    <li>
                        <a href="orders.php" class="active">
                            <i class="bi bi-cart-check"></i>
                            Orders
                        </a>
                    </li>
                    <li>
                        <a href="customers.php">
                            <i class="bi bi-people"></i>
                            Customers
                        </a>
                    </li>
                    
                    <li class="menu-title">SYSTEM</li>
                    <li>
                        <a href="reports.php">
                            <i class="bi bi-graph-up"></i>
                            Reports
                        </a>
                    </li>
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
                <!-- Page Header -->
                <div class="page-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="page-title">Edit Order</h1>
                            <p class="page-subtitle">
                                Order #<?php echo htmlspecialchars($order['order_number'] ?? 'ORD-' . str_pad($order['id'], 6, '0', STR_PAD_LEFT)); ?>
                            </p>
                        </div>
                        <div>
                            <button type="button" class="btn btn-outline-admin" onclick="window.history.back()">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Flash Message -->
                <?php showFlashMessage(); ?>
                
                <!-- Error Message -->
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Success Message -->
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="orderForm">
                    <div class="row">
                        <!-- Left Column: Order Information -->
                        <div class="col-lg-6">
                            <!-- Order Basic Info -->
                            <div class="card order-card">
                                <div class="card-header">
                                    <i class="bi bi-info-circle"></i> Informasi Order
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label required">Nomor Order</label>
                                            <input type="text" class="form-control bg-light" 
                                                   value="<?php echo htmlspecialchars($order['order_number'] ?? 'ORD-' . str_pad($order['id'], 6, '0', STR_PAD_LEFT)); ?>" 
                                                   readonly>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label required">Tanggal Order</label>
                                            <input type="text" class="form-control bg-light" 
                                                   value="<?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?>" 
                                                   readonly>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label required">Status Order</label>
                                        <select class="form-select" name="status" required>
                                            <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Diproses</option>
                                            <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Dikirim</option>
                                            <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Selesai</option>
                                            <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label required">Metode Pembayaran</label>
                                        <select class="form-select" name="payment_method" required>
                                            <option value="transfer" <?php echo $order['payment_method'] == 'transfer' ? 'selected' : ''; ?>>Transfer Bank</option>
                                            <option value="cod" <?php echo $order['payment_method'] == 'cod' ? 'selected' : ''; ?>>Cash on Delivery (COD)</option>
                                            <option value="ewallet" <?php echo $order['payment_method'] == 'ewallet' ? 'selected' : ''; ?>>E-Wallet</option>
                                            <option value="credit_card" <?php echo $order['payment_method'] == 'credit_card' ? 'selected' : ''; ?>>Kartu Kredit</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Customer Information -->
                            <div class="card order-card">
                                <div class="card-header">
                                    <i class="bi bi-person"></i> Informasi Pelanggan
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label required">Pilih Pelanggan</label>
                                        <select class="form-select" name="user_id" required>
                                            <option value="">-- Pilih Pelanggan --</option>
                                            <?php foreach ($customers as $customer): ?>
                                                <option value="<?php echo $customer['id']; ?>" 
                                                        <?php echo $order['user_id'] == $customer['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($customer['fullname'] . ' - ' . $customer['email']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label required">Alamat Pengiriman</label>
                                        <textarea class="form-control" name="shipping_address" rows="4" required><?php echo htmlspecialchars($order['shipping_address'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column: Order Items -->
                        <div class="col-lg-6">
                            <!-- Order Items -->
                            <div class="card order-card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="bi bi-cart"></i> Items Order
                                    </div>
                                    <button type="button" class="btn btn-sm btn-admin" onclick="addOrderItem()">
                                        <i class="bi bi-plus"></i> Tambah Item
                                    </button>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-items" id="orderItemsTable">
                                            <thead>
                                                <tr>
                                                    <th width="40%">Produk</th>
                                                    <th width="20%">Harga</th>
                                                    <th width="20%">Jumlah</th>
                                                    <th width="15%">Subtotal</th>
                                                    <th width="5%"></th>
                                                </tr>
                                            </thead>
                                            <tbody id="orderItemsBody">
                                                <!-- Order items will be added here -->
                                                <?php if (empty($order_items)): ?>
                                                    <tr id="noItemsRow">
                                                        <td colspan="5" class="text-center text-muted py-4">
                                                            <i class="bi bi-cart-x"></i> Belum ada item
                                                        </td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php $item_counter = 0; ?>
                                                    <?php foreach ($order_items as $item): ?>
                                                        <tr class="order-item-row">
                                                            <td>
                                                                <select class="form-select form-select-sm product-select" 
                                                                        name="product_id[]" required>
                                                                    <option value="">-- Pilih Produk --</option>
                                                                    <?php foreach ($products as $product): ?>
                                                                        <option value="<?php echo $product['id']; ?>" 
                                                                                data-price="<?php echo $product['price']; ?>"
                                                                                data-stock="<?php echo $product['stock']; ?>"
                                                                                <?php echo $item['product_id'] == $product['id'] ? 'selected' : ''; ?>>
                                                                            <?php echo htmlspecialchars($product['name'] . ' (Stok: ' . $product['stock'] . ')'); ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </td>
                                                            <td>
                                                                <input type="number" class="form-control form-control-sm price-input" 
                                                                       name="price[]" value="<?php echo $item['price']; ?>" 
                                                                       step="100" min="0" required>
                                                            </td>
                                                            <td>
                                                                <input type="number" class="form-control form-control-sm quantity-input" 
                                                                       name="quantity[]" value="<?php echo $item['quantity']; ?>" 
                                                                       min="1" required>
                                                            </td>
                                                            <td>
                                                                <span class="subtotal-display">
                                                                    <?php echo formatRupiah($item['price'] * $item['quantity']); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeOrderItem(this)">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                        <?php $item_counter++; ?>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                            <tfoot id="orderSummary" <?php echo empty($order_items) ? 'style="display:none;"' : ''; ?>>
                                                <tr>
                                                    <td colspan="3" class="text-end fw-bold">Total:</td>
                                                    <td class="fw-bold text-primary" id="totalAmount">
                                                        <?php echo formatRupiah($order['total_amount'] ?? 0); ?>
                                                    </td>
                                                    <td></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                    
                                    <div class="alert alert-info alert-custom mt-3">
                                        <small>
                                            <i class="bi bi-info-circle"></i> 
                                            <strong>Info:</strong> Pastikan harga dan jumlah sudah benar. 
                                            Total order akan otomatis dihitung.
                                        </small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Submit Button -->
                            <div class="card order-card">
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="update_order" class="btn btn-admin btn-lg">
                                            <i class="bi bi-check-circle"></i> Update Order
                                        </button>
                                        <a href="orders_detail.php?id=<?php echo $order_id; ?>" class="btn btn-outline-secondary">
                                            Batal
                                        </a>
                                    </div>
                                    <div class="text-center mt-3">
                                        <small class="text-muted">
                                            <i class="bi bi-exclamation-triangle"></i> 
                                            Pastikan semua data sudah benar sebelum menyimpan perubahan.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
                
                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="section-title" style="border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 20px;">
                                    <i class="bi bi-lightning-charge"></i> Quick Actions
                                </h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <a href="orders_detail.php?id=<?php echo $order_id; ?>" 
                                           class="btn btn-info w-100 py-3 text-white">
                                            <i class="bi bi-eye"></i><br>
                                            Lihat Detail
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="orders_confirm.php?id=<?php echo $order_id; ?>" 
                                           class="btn btn-success w-100 py-3 text-white">
                                            <i class="bi bi-check-circle"></i><br>
                                            Konfirmasi
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="orders_print.php?id=<?php echo $order_id; ?>" 
                                           target="_blank" class="btn btn-primary w-100 py-3 text-white">
                                            <i class="bi bi-printer"></i><br>
                                            Cetak Invoice
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="orders.php" 
                                           class="btn btn-warning w-100 py-3 text-white">
                                            <i class="bi bi-arrow-left"></i><br>
                                            Kembali ke Daftar
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Initialize item counter
        let itemCounter = <?php echo isset($item_counter) ? $item_counter : 0; ?>;
        
        // Function to add new order item row
        function addOrderItem() {
            itemCounter++;
            
            // Hide "no items" row if it exists
            const noItemsRow = document.getElementById('noItemsRow');
            if (noItemsRow) {
                noItemsRow.remove();
            }
            
            // Show order summary
            document.getElementById('orderSummary').style.display = '';
            
            // Create new row HTML
            const newRow = `
                <tr class="order-item-row">
                    <td>
                        <select class="form-select form-select-sm product-select" 
                                name="product_id[]" required>
                            <option value="">-- Pilih Produk --</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['id']; ?>" 
                                        data-price="<?php echo $product['price']; ?>"
                                        data-stock="<?php echo $product['stock']; ?>">
                                    <?php echo htmlspecialchars($product['name'] . ' (Stok: ' . $product['stock'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm price-input" 
                               name="price[]" value="0" 
                               step="100" min="0" required>
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm quantity-input" 
                               name="quantity[]" value="1" 
                               min="1" required>
                    </td>
                    <td>
                        <span class="subtotal-display">Rp 0</span>
                    </td>
                    <td>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeOrderItem(this)">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            
            // Add new row to table
            document.getElementById('orderItemsBody').insertAdjacentHTML('beforeend', newRow);
            
            // Add event listeners to new row
            const newRowElement = document.querySelector('#orderItemsBody tr:last-child');
            addEventListenersToRow(newRowElement);
            
            // Update total
            updateTotal();
        }
        
        // Function to remove order item
        function removeOrderItem(button) {
            const row = button.closest('tr');
            row.remove();
            
            // If no items left, show "no items" message
            const itemRows = document.querySelectorAll('.order-item-row');
            if (itemRows.length === 0) {
                const tbody = document.getElementById('orderItemsBody');
                tbody.innerHTML = `
                    <tr id="noItemsRow">
                        <td colspan="5" class="text-center text-muted py-4">
                            <i class="bi bi-cart-x"></i> Belum ada item
                        </td>
                    </tr>
                `;
                document.getElementById('orderSummary').style.display = 'none';
            }
            
            // Update total
            updateTotal();
        }
        
        // Function to add event listeners to a row
        function addEventListenersToRow(row) {
            const productSelect = row.querySelector('.product-select');
            const priceInput = row.querySelector('.price-input');
            const quantityInput = row.querySelector('.quantity-input');
            
            // When product changes, update price
            productSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const price = selectedOption.dataset.price || 0;
                priceInput.value = price;
                updateRowSubtotal(row);
                updateTotal();
            });
            
            // When price or quantity changes
            priceInput.addEventListener('input', function() {
                updateRowSubtotal(row);
                updateTotal();
            });
            
            quantityInput.addEventListener('input', function() {
                // Check stock if product is selected
                if (productSelect.value) {
                    const selectedOption = productSelect.options[productSelect.selectedIndex];
                    const stock = parseInt(selectedOption.dataset.stock || 0);
                    const quantity = parseInt(this.value);
                    
                    if (quantity > stock) {
                        alert(`Stok tidak mencukupi. Stok tersedia: ${stock}`);
                        this.value = stock;
                    }
                }
                
                updateRowSubtotal(row);
                updateTotal();
            });
        }
        
        // Function to update row subtotal
        function updateRowSubtotal(row) {
            const priceInput = row.querySelector('.price-input');
            const quantityInput = row.querySelector('.quantity-input');
            const subtotalDisplay = row.querySelector('.subtotal-display');
            
            const price = parseFloat(priceInput.value) || 0;
            const quantity = parseInt(quantityInput.value) || 0;
            const subtotal = price * quantity;
            
            subtotalDisplay.textContent = formatRupiah(subtotal);
        }
        
        // Function to update total amount
        function updateTotal() {
            let total = 0;
            
            document.querySelectorAll('.order-item-row').forEach(row => {
                const priceInput = row.querySelector('.price-input');
                const quantityInput = row.querySelector('.quantity-input');
                
                const price = parseFloat(priceInput.value) || 0;
                const quantity = parseInt(quantityInput.value) || 0;
                
                total += price * quantity;
            });
            
            document.getElementById('totalAmount').textContent = formatRupiah(total);
        }
        
        // Function to format Rupiah
        function formatRupiah(number) {
            return 'Rp ' + number.toLocaleString('id-ID');
        }
        
        // Add event listeners to existing rows
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.order-item-row').forEach(row => {
                addEventListenersToRow(row);
            });
            
            // Form validation
            document.getElementById('orderForm').addEventListener('submit', function(e) {
                const itemRows = document.querySelectorAll('.order-item-row');
                if (itemRows.length === 0) {
                    e.preventDefault();
                    alert('Tambahkan minimal 1 item ke order');
                    return false;
                }
                
                // Validate each product has been selected
                let valid = true;
                document.querySelectorAll('.product-select').forEach(select => {
                    if (!select.value) {
                        valid = false;
                        select.focus();
                    }
                });
                
                if (!valid) {
                    e.preventDefault();
                    alert('Pilih produk untuk semua item');
                    return false;
                }
                
                // Validate quantities
                let quantityValid = true;
                document.querySelectorAll('.quantity-input').forEach(input => {
                    if (parseInt(input.value) < 1) {
                        quantityValid = false;
                        input.focus();
                    }
                });
                
                if (!quantityValid) {
                    e.preventDefault();
                    alert('Jumlah minimal 1 untuk setiap item');
                    return false;
                }
                
                return true;
            });
        });
    </script>
</body>
</html>