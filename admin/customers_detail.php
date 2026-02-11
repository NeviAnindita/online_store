<?php
// admin/customers_detail.php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'online_store';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper functions
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_role']) && $_SESSION['admin_role'] == 'admin';
}

function formatRupiah($number) {
    if (empty($number) || !is_numeric($number)) $number = 0;
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Get customer ID
$customer_id = $_GET['id'] ?? 0;
if (!$customer_id) {
    header('Location: customers.php');
    exit();
}

// Get customer details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'customer'");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    header('Location: customers.php');
    exit();
}

// Get customer orders
$stmt = $pdo->prepare("
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           SUM(oi.quantity * oi.price) as order_total
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.order_date DESC
");
$stmt->execute([$customer_id]);
$orders = $stmt->fetchAll();

// Get order statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed_orders,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
        SUM(total_amount) as total_spent,
        AVG(total_amount) as avg_order_value
    FROM orders 
    WHERE user_id = ?
");
$stmt->execute([$customer_id]);
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pelanggan - Admin FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a56d4;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .customer-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }
        
        .customer-avatar-lg {
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.2);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: 700;
            margin-right: 20px;
            border: 4px solid rgba(255,255,255,0.3);
        }
        
        .stat-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        
        .btn-admin {
            background: var(--primary);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .btn-admin:hover {
            background: var(--secondary);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> FashionStore Admin
            </a>
            <div class="d-flex align-items-center">
                <a href="customers.php" class="btn btn-outline-primary me-2">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Customer Header -->
    <div class="customer-header">
        <div class="container">
            <div class="d-flex align-items-center">
                <div class="customer-avatar-lg">
                    <?php echo strtoupper(substr($customer['fullname'] ?? $customer['email'], 0, 1)); ?>
                </div>
                <div>
                    <h1 class="mb-1"><?php echo htmlspecialchars($customer['fullname'] ?? 'Tanpa Nama'); ?></h1>
                    <p class="mb-0 opacity-75">
                        <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($customer['email']); ?>
                        <?php if (!empty($customer['phone'])): ?>
                            | <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($customer['phone']); ?>
                        <?php endif; ?>
                        | Bergabung: <?php echo date('d F Y', strtotime($customer['created_at'])); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container">
        <!-- Customer Stats -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <h2 class="text-primary"><?php echo $stats['total_orders'] ?? 0; ?></h2>
                        <p class="text-muted mb-0">Total Order</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <h2 class="text-success"><?php echo $stats['completed_orders'] ?? 0; ?></h2>
                        <p class="text-muted mb-0">Order Selesai</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <h2 class="text-warning"><?php echo $stats['pending_orders'] ?? 0; ?></h2>
                        <p class="text-muted mb-0">Order Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <h2 class="text-danger"><?php echo formatRupiah($stats['total_spent'] ?? 0); ?></h2>
                        <p class="text-muted mb-0">Total Belanja</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Customer Information & Actions -->
        <div class="row mb-4">
            <!-- Customer Info -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informasi Pelanggan</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">Nama Lengkap</label>
                                <p class="fs-5"><?php echo htmlspecialchars($customer['fullname'] ?? '-'); ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">Email</label>
                                <p class="fs-5"><?php echo htmlspecialchars($customer['email']); ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">Telepon</label>
                                <p class="fs-5"><?php echo htmlspecialchars($customer['phone'] ?? '-'); ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">Bergabung</label>
                                <p class="fs-5"><?php echo date('d F Y H:i', strtotime($customer['created_at'])); ?></p>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label text-muted">Alamat</label>
                                <p><?php echo nl2br(htmlspecialchars($customer['address'] ?? '-'));; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-lightning-charge"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="mailto:<?php echo htmlspecialchars($customer['email']); ?>" 
                               class="btn btn-outline-primary">
                                <i class="bi bi-envelope"></i> Kirim Email
                            </a>
                            <?php if (!empty($customer['phone'])): ?>
                                <a href="https://wa.me/62<?php echo substr(preg_replace('/[^0-9]/', '', $customer['phone']), 1); ?>" 
                                   target="_blank" class="btn btn-outline-success">
                                    <i class="bi bi-whatsapp"></i> WhatsApp
                                </a>
                            <?php endif; ?>
                            <a href="orders_create.php?customer_id=<?php echo $customer_id; ?>" 
                               class="btn btn-outline-info">
                                <i class="bi bi-cart-plus"></i> Buat Order
                            </a>
                            <button onclick="editCustomer()" class="btn btn-outline-warning">
                                <i class="bi bi-pencil"></i> Edit Data
                            </button>
                            <a href="customers.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Order History -->
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-receipt"></i> Riwayat Order</h5>
                <span class="badge bg-primary"><?php echo count($orders); ?> order</span>
            </div>
            <div class="card-body">
                <?php if (empty($orders)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-cart-x" style="font-size: 64px; color: #dee2e6;"></i>
                        <h4 class="mt-3">Belum ada order</h4>
                        <p class="text-muted">Pelanggan ini belum melakukan pembelian.</p>
                        <a href="orders_create.php?customer_id=<?php echo $customer_id; ?>" class="btn btn-admin">
                            <i class="bi bi-cart-plus"></i> Buat Order Pertama
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Tanggal</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Pembayaran</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><strong>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($order['order_date'])); ?></td>
                                    <td><?php echo $order['item_count']; ?> items</td>
                                    <td><?php echo formatRupiah($order['order_total']); ?></td>
                                    <td>
                                        <?php
                                        $statusClass = [
                                            'pending' => 'warning',
                                            'processing' => 'info',
                                            'shipped' => 'primary',
                                            'delivered' => 'success',
                                            'cancelled' => 'danger'
                                        ];
                                        $statusText = [
                                            'pending' => 'Pending',
                                            'processing' => 'Diproses',
                                            'shipped' => 'Dikirim',
                                            'delivered' => 'Selesai',
                                            'cancelled' => 'Batal'
                                        ];
                                        $status = $order['status'] ?? 'pending';
                                        ?>
                                        <span class="badge bg-<?php echo $statusClass[$status] ?? 'secondary'; ?>">
                                            <?php echo $statusText[$status] ?? 'Unknown'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo ucfirst($order['payment_method'] ?? '-'); ?></td>
                                    <td>
                                        <a href="../orders_detail.php?id=<?php echo $order['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editCustomer() {
            window.location.href = `customers_edit.php?id=<?php echo $customer_id; ?>`;
        }
    </script>
</body>
</html>