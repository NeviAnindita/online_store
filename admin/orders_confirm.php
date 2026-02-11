<?php
// admin/orders_confirm.php - VERSI DIPERBAIKI
error_reporting(E_ALL);
ini_set('display_errors', 1);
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

function formatRupiah($number) {
    if (empty($number) || !is_numeric($number)) $number = 0;
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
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

// Get order ID from URL dengan validasi yang lebih baik
$order_id = 0;
if (isset($_GET['id'])) {
    $order_id = intval($_GET['id']);
    
    // Validasi: ID harus angka positif
    if ($order_id <= 0) {
        $_SESSION['flash_message'] = "Order ID tidak valid. Harus angka positif.";
        $_SESSION['flash_type'] = 'danger';
        redirect("orders.php");
    }
} else {
    // Jika tidak ada parameter id
    $_SESSION['flash_message'] = "Parameter ID order tidak ditemukan.";
    $_SESSION['flash_type'] = 'danger';
    redirect("orders.php");
}

// Fetch order details
$order = null;
$order_items = [];
$customer = null;

try {
    // DEBUG: Cek apakah ada data di tabel orders
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $total_orders = $stmt->fetch()['total'];
    
    if ($total_orders == 0) {
        throw new Exception("Tidak ada data order di database");
    }
    
    // Get order details
    $stmt = $pdo->prepare("
        SELECT o.*, 
               COALESCE(u.fullname, 'Guest') as fullname,
               COALESCE(u.email, '') as email,
               COALESCE(u.phone, '') as phone,
               COALESCE(u.address, '') as address
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        $_SESSION['flash_message'] = "Order dengan ID #$order_id tidak ditemukan di database.";
        $_SESSION['flash_type'] = 'danger';
        redirect("orders.php");
    }
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, 
               COALESCE(p.name, 'Product Deleted') as product_name,
               p.image as product_image
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();
    
    // Customer info
    $customer = [
        'name' => $order['fullname'],
        'email' => $order['email'],
        'phone' => $order['phone'],
        'address' => $order['address']
    ];
    
} catch(PDOException $e) {
    die("Error database: " . $e->getMessage());
} catch(Exception $e) {
    die("Error: " . $e->getMessage());
}

// Process confirmation if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {
    $status = $_POST['status'] ?? '';
    $admin_notes = $_POST['admin_notes'] ?? '';
    
    // Validate status
    $valid_statuses = ['processing', 'shipped', 'delivered', 'cancelled'];
    if (in_array($status, $valid_statuses)) {
        try {
            // Update order status
            $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $order_id]);
            
            // If cancelled, restore stock
            if ($status === 'cancelled') {
                $stmt = $pdo->prepare("
                    UPDATE products p
                    JOIN order_items oi ON p.id = oi.product_id
                    SET p.stock = p.stock + oi.quantity
                    WHERE oi.order_id = ?
                ");
                $stmt->execute([$order_id]);
            }
            
            // If processing from pending, reduce stock
            if ($status === 'processing' && $order['status'] === 'pending') {
                $stmt = $pdo->prepare("
                    UPDATE products p
                    JOIN order_items oi ON p.id = oi.product_id
                    SET p.stock = p.stock - oi.quantity
                    WHERE oi.order_id = ? AND p.stock >= oi.quantity
                ");
                $stmt->execute([$order_id]);
            }
            
            $_SESSION['flash_message'] = "Order #" . ($order['order_number'] ?? $order_id) . " berhasil diupdate ke status: " . ucfirst($status);
            $_SESSION['flash_type'] = 'success';
            
            redirect("orders_detail.php?id=$order_id");
            
        } catch(PDOException $e) {
            $error = "Gagal mengupdate order: " . $e->getMessage();
        }
    } else {
        $error = "Status tidak valid";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Order - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a56d4;
            --success: #06d6a0;
            --warning: #ffd166;
            --danger: #ef476f;
            --dark: #2b2d42;
            --light: #f8f9fa;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .order-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .btn-admin {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
        }
        
        .btn-admin:hover {
            background: var(--secondary);
            color: white;
        }
        
        .product-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>
    <!-- Simple Header -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Admin Panel
            </a>
            <div class="d-flex align-items-center">
                <span class="me-3">Halo, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <!-- Error Message -->
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">Konfirmasi Order</h2>
                <p class="text-muted">
                    Order #<?php echo htmlspecialchars($order['order_number'] ?? 'ORD-' . str_pad($order['id'], 6, '0', STR_PAD_LEFT)); ?>
                    - Status: 
                    <span class="status-badge status-<?php echo $order['status']; ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </p>
            </div>
            <div>
                <a href="orders.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
        
        <div class="row">
            <!-- Left Column -->
            <div class="col-lg-8">
                <!-- Customer Info -->
                <div class="card order-card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-person"></i> Informasi Pelanggan</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($customer['name']); ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($customer['email']); ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Telepon</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($customer['phone']); ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Alamat</label>
                                <textarea class="form-control bg-light" rows="2" readonly><?php echo htmlspecialchars($order['shipping_address'] ?? $customer['address']); ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Order Items -->
                <div class="card order-card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-cart"></i> Items Order</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($order_items)): ?>
                            <p class="text-muted text-center">Tidak ada items</p>
                        <?php else: ?>
                            <?php foreach ($order_items as $item): ?>
                                <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                    <div class="product-image me-3">
                                        <?php if (!empty($item['product_image'])): ?>
                                            <img src="../uploads/products/<?php echo htmlspecialchars($item['product_image']); ?>" 
                                                 alt="Product" style="width:100%;height:100%;object-fit:cover;">
                                        <?php else: ?>
                                            <i class="bi bi-image text-muted"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                                        <small class="text-muted">Qty: <?php echo $item['quantity']; ?> × Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></small>
                                    </div>
                                    <div class="fw-bold">
                                        Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Right Column -->
            <div class="col-lg-4">
                <!-- Order Summary -->
                <div class="card order-card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-receipt"></i> Ringkasan Order</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Calculate totals
                        $subtotal = 0;
                        foreach ($order_items as $item) {
                            $subtotal += ($item['price'] * $item['quantity']);
                        }
                        $total = $order['total_amount'];
                        ?>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal</span>
                            <span><?php echo formatRupiah($subtotal); ?></span>
                        </div>
                        
                        <?php if (isset($order['shipping_cost']) && $order['shipping_cost'] > 0): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Pengiriman</span>
                                <span><?php echo formatRupiah($order['shipping_cost']); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($order['discount']) && $order['discount'] > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-success">
                                <span>Diskon</span>
                                <span>-<?php echo formatRupiah($order['discount']); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total</span>
                            <span class="text-primary"><?php echo formatRupiah($total); ?></span>
                        </div>
                        
                        <div class="mt-4">
                            <div class="mb-3">
                                <label class="form-label">Metode Pembayaran</label>
                                <input type="text" class="form-control bg-light" 
                                       value="<?php echo ucfirst($order['payment_method'] ?? 'Transfer'); ?>" readonly>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Tanggal Order</label>
                                <input type="text" class="form-control bg-light" 
                                       value="<?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?>" readonly>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Confirmation Form -->
                <?php if ($order['status'] !== 'cancelled' && $order['status'] !== 'delivered'): ?>
                    <div class="card order-card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="bi bi-check-circle"></i> Konfirmasi Status</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label">Status Baru</label>
                                    <select class="form-select" name="status" required>
                                        <option value="">Pilih Status</option>
                                        <?php if ($order['status'] === 'pending'): ?>
                                            <option value="processing">Diproses</option>
                                            <option value="cancelled" class="text-danger">Batalkan Order</option>
                                        <?php elseif ($order['status'] === 'processing'): ?>
                                            <option value="shipped">Dikirim</option>
                                            <option value="cancelled" class="text-danger">Batalkan Order</option>
                                        <?php elseif ($order['status'] === 'shipped'): ?>
                                            <option value="delivered">Selesai</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Catatan (Opsional)</label>
                                    <textarea class="form-control" name="admin_notes" rows="3" 
                                              placeholder="Catatan untuk pelanggan..."></textarea>
                                </div>
                                
                                <div class="alert alert-warning small">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    Pastikan order sudah dicek sebelum mengkonfirmasi.
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" name="confirm_order" class="btn btn-admin">
                                        <i class="bi bi-check-lg"></i> Konfirmasi Perubahan
                                    </button>
                                    <a href="orders_detail.php?id=<?php echo $order_id; ?>" 
                                       class="btn btn-outline-secondary">
                                        Batal
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card order-card">
                        <div class="card-body text-center">
                            <div class="alert <?php echo $order['status'] === 'delivered' ? 'alert-success' : 'alert-danger'; ?>">
                                <h5>
                                    <i class="bi <?php echo $order['status'] === 'delivered' ? 'bi-check-circle' : 'bi-x-circle'; ?>"></i>
                                    Order <?php echo $order['status'] === 'delivered' ? 'Telah Selesai' : 'Telah Dibatalkan'; ?>
                                </h5>
                                <p class="mb-0">Status tidak dapat diubah lagi.</p>
                            </div>
                            <a href="orders_detail.php?id=<?php echo $order_id; ?>" class="btn btn-admin w-100">
                                <i class="bi bi-eye"></i> Lihat Detail Order
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Confirm before cancelling
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const statusSelect = document.querySelector('select[name="status"]');
            if (statusSelect && statusSelect.value === 'cancelled') {
                if (!confirm('Yakin ingin membatalkan order ini?')) {
                    e.preventDefault();
                }
            }
        });
    </script>
</body>
</html>