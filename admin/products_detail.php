<?php
// admin/products_detail.php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'online_store';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper functions (same as dashboard)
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
    $_SESSION['redirect_url'] = 'products_detail.php';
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

// Get product ID from URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    $_SESSION['flash_message'] = 'Product ID tidak valid!';
    $_SESSION['flash_type'] = 'danger';
    redirect('products.php');
}

// Fetch product details
$product = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $_SESSION['flash_message'] = 'Produk tidak ditemukan!';
        $_SESSION['flash_type'] = 'danger';
        redirect('products.php');
    }
} catch(Exception $e) {
    $_SESSION['flash_message'] = 'Gagal mengambil data produk!';
    $_SESSION['flash_type'] = 'danger';
    redirect('products.php');
}

// Fetch order history for this product
$orderHistory = [];
try {
    $stmt = $pdo->prepare("
        SELECT oi.order_id, oi.quantity, oi.price, o.order_number, o.order_date, o.status, u.fullname
        FROM order_items oi
        LEFT JOIN orders o ON oi.order_id = o.id
        LEFT JOIN users u ON o.user_id = u.id
        WHERE oi.product_id = ?
        ORDER BY o.order_date DESC
        LIMIT 10
    ");
    $stmt->execute([$product_id]);
    $orderHistory = $stmt->fetchAll();
} catch(Exception $e) {
    // Silently fail, order history is optional
}

// Fetch stock alerts
$stockAlerts = [];
try {
    $stmt = $pdo->query("
        SELECT COUNT(*) as low_stock FROM products WHERE stock < 10 AND stock > 0
        UNION ALL
        SELECT COUNT(*) as out_of_stock FROM products WHERE stock = 0
    ");
    $stockAlerts = $stmt->fetchAll();
} catch(Exception $e) {
    $stockAlerts = [['low_stock' => 0], ['out_of_stock' => 0]];
}

// Update product stock if form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_stock'])) {
        $new_stock = intval($_POST['stock']);
        $adjustment_note = trim($_POST['adjustment_note']);
        
        if ($new_stock >= 0) {
            try {
                $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
                $stmt->execute([$new_stock, $product_id]);
                
                // Log stock adjustment
                $stmt = $pdo->prepare("
                    INSERT INTO stock_adjustments (product_id, old_stock, new_stock, adjustment_note, adjusted_by, adjusted_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $product_id,
                    $product['stock'],
                    $new_stock,
                    $adjustment_note,
                    $_SESSION['admin_id']
                ]);
                
                $_SESSION['flash_message'] = 'Stok produk berhasil diperbarui!';
                $_SESSION['flash_type'] = 'success';
                
                // Refresh product data
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch();
                
            } catch(Exception $e) {
                $_SESSION['flash_message'] = 'Gagal memperbarui stok: ' . $e->getMessage();
                $_SESSION['flash_type'] = 'danger';
            }
        }
    }
    
    if (isset($_POST['delete_product'])) {
        // Soft delete or move to archive
        try {
            // First check if product has orders
            $stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM order_items WHERE product_id = ?");
            $stmt->execute([$product_id]);
            $hasOrders = $stmt->fetch()['order_count'] > 0;
            
            if ($hasOrders) {
                $_SESSION['flash_message'] = 'Tidak dapat menghapus produk yang sudah memiliki riwayat order!';
                $_SESSION['flash_type'] = 'danger';
            } else {
                // Delete product
                $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                $stmt->execute([$product_id]);
                
                $_SESSION['flash_message'] = 'Produk berhasil dihapus!';
                $_SESSION['flash_type'] = 'success';
                redirect('products.php');
            }
        } catch(Exception $e) {
            $_SESSION['flash_message'] = 'Gagal menghapus produk: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'danger';
        }
    }
}

// Get product image path or use default
$imagePath = !empty($product['image']) ? '../images/products/' . $product['image'] : 'https://via.placeholder.com/400x400/6c757d/ffffff?text=No+Image';

// Stock status
$stockStatus = '';
$statusClass = '';
if ($product['stock'] == 0) {
    $stockStatus = 'Habis';
    $statusClass = 'bg-danger';
} elseif ($product['stock'] < 10) {
    $stockStatus = 'Menipis';
    $statusClass = 'bg-warning';
} else {
    $stockStatus = 'Tersedia';
    $statusClass = 'bg-success';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Produk - Admin Toko Online</title>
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
        
        .product-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .detail-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
            margin-bottom: 20px;
        }
        
        .detail-card:hover {
            transform: translateY(-2px);
        }
        
        .info-label {
            font-weight: 600;
            color: var(--dark);
            width: 150px;
        }
        
        .info-value {
            color: #495057;
        }
        
        .stock-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
        }
        
        .price-tag {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
        }
        
        .action-btn {
            padding: 10px 25px;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-edit {
            background: var(--primary);
            color: white;
            border: none;
        }
        
        .btn-edit:hover {
            background: var(--secondary);
            color: white;
        }
        
        .btn-delete {
            background: var(--danger);
            color: white;
            border: none;
        }
        
        .btn-delete:hover {
            background: #dc3545;
            color: white;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
        }
        
        .btn-back:hover {
            background: #5a6268;
            color: white;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .order-table th {
            border-top: none;
            font-weight: 600;
            color: var(--dark);
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 1px;
            background: #f8f9fa;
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
        
        /* Header & Sidebar Styles (same as dashboard) */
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
        
        @media (max-width: 768px) {
            .product-image {
                height: 300px;
            }
            
            .sidebar {
                min-height: auto;
                height: auto;
                position: static;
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
                        <a href="dashboard.php">
                            <i class="bi bi-speedometer2"></i>
                            Dashboard
                        </a>
                    </li>
                    
                    <li class="menu-title">MANAGEMENT</li>
                    <li>
                        <a href="products.php" class="active">
                            <i class="bi bi-tshirt"></i>
                            Products
                            <?php if (($stockAlerts[0]['low_stock'] ?? 0) + ($stockAlerts[1]['out_of_stock'] ?? 0) > 0): ?>
                                <span class="badge bg-danger ms-auto">
                                    <?php echo ($stockAlerts[0]['low_stock'] ?? 0) + ($stockAlerts[1]['out_of_stock'] ?? 0); ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="orders.php">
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
                <!-- Flash Message -->
                <?php showFlashMessage(); ?>
                
                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-2">Detail Produk</h1>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                                <li class="breadcrumb-item"><a href="products.php">Products</a></li>
                                <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
                            </ol>
                        </nav>
                    </div>
                    <div>
                        <button onclick="history.back()" class="btn btn-back action-btn me-2">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </button>
                        <button onclick="location.href='products_edit.php?id=<?php echo $product_id; ?>'" 
                                class="btn btn-edit action-btn">
                            <i class="bi bi-pencil"></i> Edit Produk
                        </button>
                    </div>
                </div>
                
                <!-- Product Details -->
                <div class="row">
                    <!-- Product Image & Basic Info -->
                    <div class="col-lg-4 mb-4">
                        <div class="card detail-card">
                            <div class="card-body">
                                <img src="<?php echo $imagePath; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     class="product-image mb-4">
                                
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <span class="price-tag"><?php echo formatRupiah($product['price']); ?></span>
                                    <span class="stock-badge <?php echo $statusClass; ?> text-white">
                                        <?php echo $stockStatus; ?>
                                    </span>
                                </div>
                                
                                <h3 class="h4 mb-3"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="text-muted mb-4"><?php echo htmlspecialchars($product['description']); ?></p>
                                
                                <!-- Stock Update Form -->
                                <div class="mb-4">
                                    <h6 class="mb-3">Update Stok</h6>
                                    <form method="POST" class="row g-2">
                                        <div class="col-8">
                                            <input type="number" name="stock" class="form-control" 
                                                   value="<?php echo $product['stock']; ?>" min="0" required>
                                        </div>
                                        <div class="col-4">
                                            <button type="submit" name="update_stock" class="btn btn-primary w-100">
                                                Update
                                            </button>
                                        </div>
                                        <div class="col-12">
                                            <textarea name="adjustment_note" class="form-control form-control-sm" 
                                                      rows="2" placeholder="Catatan penyesuaian stok..."></textarea>
                                        </div>
                                    </form>
                                </div>
                                
                                <!-- Quick Stats -->
                                <div class="row text-center">
                                    <div class="col-6">
                                        <div class="p-3 border rounded">
                                            <h4 class="mb-1"><?php echo $product['stock']; ?></h4>
                                            <small class="text-muted">Stok Saat Ini</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-3 border rounded">
                                            <h4 class="mb-1"><?php echo count($orderHistory); ?></h4>
                                            <small class="text-muted">Total Order</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Detailed Information -->
                    <div class="col-lg-8">
                        <div class="card detail-card">
                            <div class="card-body">
                                <h5 class="section-title">Informasi Produk</h5>
                                
                                <table class="table table-borderless">
                                    <tr>
                                        <td class="info-label">ID Produk</td>
                                        <td class="info-value">#<?php echo str_pad($product['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="info-label">Nama Produk</td>
                                        <td class="info-value"><?php echo htmlspecialchars($product['name']); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="info-label">Kategori</td>
                                        <td class="info-value">
                                            <span class="badge bg-light text-dark">
                                                <?php echo htmlspecialchars($product['category'] ?? 'Uncategorized'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="info-label">Harga</td>
                                        <td class="info-value">
                                            <span class="fw-bold text-primary">
                                                <?php echo formatRupiah($product['price']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="info-label">Stok</td>
                                        <td class="info-value">
                                            <span class="fw-bold <?php echo $product['stock'] < 10 ? 'text-warning' : 'text-success'; ?>">
                                                <?php echo $product['stock']; ?> unit
                                            </span>
                                            <?php if ($product['stock'] < 10 && $product['stock'] > 0): ?>
                                                <small class="text-danger ms-2">(Stok menipis!)</small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="info-label">Deskripsi</td>
                                        <td class="info-value"><?php echo nl2br(htmlspecialchars($product['description'])); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="info-label">Tanggal Ditambahkan</td>
                                        <td class="info-value">
                                            <?php echo date('d F Y H:i', strtotime($product['created_at'])); ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="info-label">Gambar</td>
                                        <td class="info-value">
                                            <small><?php echo htmlspecialchars($product['image'] ?? 'default.jpg'); ?></small>
                                        </td>
                                    </tr>
                                </table>
                                
                                <!-- Action Buttons -->
                                <div class="d-flex gap-2 mt-4 pt-4 border-top">
                                    <button onclick="location.href='products_edit.php?id=<?php echo $product_id; ?>'" 
                                            class="btn btn-edit action-btn">
                                        <i class="bi bi-pencil"></i> Edit Produk
                                    </button>
                                    <button type="button" class="btn btn-danger action-btn" 
                                            data-bs-toggle="modal" data-bs-target="#deleteModal">
                                        <i class="bi bi-trash"></i> Hapus Produk
                                    </button>
                                    <button onclick="location.href='products_create.php?duplicate=<?php echo $product_id; ?>'" 
                                            class="btn btn-info action-btn">
                                        <i class="bi bi-files"></i> Duplikat
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Order History -->
                        <div class="card detail-card">
                            <div class="card-body">
                                <h5 class="section-title">Riwayat Order</h5>
                                
                                <?php if (empty($orderHistory)): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-cart-x" style="font-size: 48px; color: #dee2e6;"></i>
                                        <p class="text-muted mt-3">Belum ada riwayat order untuk produk ini</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover order-table">
                                            <thead>
                                                <tr>
                                                    <th>Order ID</th>
                                                    <th>Customer</th>
                                                    <th>Qty</th>
                                                    <th>Total</th>
                                                    <th>Status</th>
                                                    <th>Tanggal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($orderHistory as $order): ?>
                                                <tr>
                                                    <td>
                                                        <a href="orders_detail.php?id=<?php echo $order['order_id']; ?>" 
                                                           class="text-decoration-none">
                                                            #<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?>
                                                        </a>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($order['fullname'] ?? 'Customer'); ?></td>
                                                    <td><?php echo $order['quantity']; ?></td>
                                                    <td><?php echo formatRupiah($order['price'] * $order['quantity']); ?></td>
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
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus produk ini?</p>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Perhatian:</strong> Tindakan ini tidak dapat dibatalkan. 
                        <?php if (count($orderHistory) > 0): ?>
                            <br><small class="text-danger">Produk ini memiliki riwayat order dan tidak dapat dihapus!</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <?php if (count($orderHistory) == 0): ?>
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="delete_product" class="btn btn-danger">
                            Hapus Produk
                        </button>
                    </form>
                    <?php else: ?>
                    <button type="button" class="btn btn-danger" disabled>
                        Tidak Dapat Dihapus
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alert after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.classList.remove('show');
                    setTimeout(() => alert.remove(), 150);
                }, 5000);
            });
            
            // Confirm before deleting
            document.querySelector('button[name="delete_product"]')?.addEventListener('click', function(e) {
                if (!confirm('Anda yakin ingin menghapus produk ini? Tindakan ini tidak dapat dibatalkan.')) {
                    e.preventDefault();
                }
            });
            
            // Update stock input validation
            const stockInput = document.querySelector('input[name="stock"]');
            if (stockInput) {
                stockInput.addEventListener('change', function() {
                    if (this.value < 0) {
                        this.value = 0;
                    }
                });
            }
        });
    </script>
</body>
</html>