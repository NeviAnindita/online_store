<?php
// admin/orders_detail.php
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

// Get order ID
$order_id = $_GET['id'] ?? 0;
if (!$order_id) {
    header('Location: orders.php');
    exit();
}

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, u.fullname, u.email, u.phone, u.address as customer_address
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit();
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.name as product_name, p.image
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();

// Calculate subtotal
$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item['quantity'] * $item['price'];
}

// Update order status if form submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (in_array($new_status, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])) {
        // Jika status diubah ke processing/shipped/delivered, otomatis tandai lunas jika via transfer
        $payment_sql = "";
        if (in_array($new_status, ['processing', 'shipped', 'delivered'])) {
            $payment_sql = ", payment_status = 'paid'";
        }
        
        $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = NOW() $payment_sql WHERE id = ?");
        $stmt->execute([$new_status, $order_id]);
        
        // Add status history
        $stmt = $pdo->prepare("
            INSERT INTO order_status_history (order_id, status, notes, created_by) 
            VALUES (?, ?, ?, 'admin')
        ");
        $stmt->execute([$order_id, $new_status, $notes]);
        
        $_SESSION['flash_message'] = "Status order berhasil diperbarui!";
        $_SESSION['flash_type'] = 'success';
        header("Location: orders_detail.php?id=$order_id");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Order - Admin Toko Online</title>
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
        
        .order-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .order-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        
        .product-img {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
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
        
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline:before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e9ecef;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }
        
        .timeline-item:before {
            content: '';
            position: absolute;
            left: -24px;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--primary);
            border: 3px solid white;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Admin Panel
            </a>
            <div class="d-flex align-items-center">
                <a href="orders.php" class="btn btn-outline-primary me-2">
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
    
    <!-- Order Header -->
    <div class="order-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="mb-1">Order #<?php echo htmlspecialchars($order['order_number'] ?? str_pad($order['id'], 6, '0', STR_PAD_LEFT)); ?></h1>
                    <p class="mb-0 opacity-75">
                        <i class="bi bi-calendar"></i> <?php echo date('d F Y H:i', strtotime($order['order_date'])); ?>
                    </p>
                </div>
                <div>
                    <?php
                    $statusText = [
                        'pending' => 'Pending',
                        'processing' => 'Diproses',
                        'shipped' => 'Dikirim',
                        'delivered' => 'Selesai',
                        'cancelled' => 'Dibatalkan'
                    ];
                    $status = $order['status'] ?? 'pending';
                    ?>
                    <span class="status-badge status-<?php echo $status; ?>">
                        <?php echo $statusText[$status]; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container">
        <!-- Order Information -->
        <div class="row mb-4">
            <!-- Customer Info -->
            <div class="col-lg-4 mb-4">
                <div class="card order-card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-person"></i> Informasi Pelanggan</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Nama:</strong><br><?php echo htmlspecialchars($order['fullname'] ?? 'Customer'); ?></p>
                        <p><strong>Email:</strong><br><?php echo htmlspecialchars($order['email'] ?? '-'); ?></p>
                        <p><strong>Telepon:</strong><br><?php echo htmlspecialchars($order['phone'] ?? '-'); ?></p>
                        <p><strong>Alamat:</strong><br><?php echo nl2br(htmlspecialchars($order['customer_address'] ?? '-')); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Shipping Info -->
            <div class="col-lg-4 mb-4">
                <div class="card order-card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-truck"></i> Informasi Pengiriman</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Alamat Pengiriman:</strong><br><?php echo nl2br(htmlspecialchars($order['shipping_address'] ?? '-')); ?></p>
                        <p><strong>Metode Pembayaran:</strong><br>
                            <?php 
                            $paymentMethod = $order['payment_method'] ?? '';
                            $paymentText = [
                                'transfer' => 'Transfer Bank',
                                'transfer_bca' => 'Transfer BCA',
                                'transfer_mandiri' => 'Transfer Mandiri',
                                'transfer_bni' => 'Transfer BNI',
                                'cod' => 'COD (Bayar di Tempat)',
                                'ewallet' => 'E-Wallet',
                                'credit_card' => 'Kartu Kredit'
                            ];
                            echo $paymentText[$paymentMethod] ?? ucfirst($paymentMethod);
                            ?>
                        </p>
                        
                        <?php if (!empty($order['payment_proof'])): ?>
                            <div class="mt-3 p-3 border rounded bg-light">
                                <h6 class="mb-2"><i class="bi bi-camera"></i> Bukti Transfer:</h6>
                                <?php 
                                $proofPath = '../uploads/payments/' . $order['payment_proof'];
                                $isImg = in_array(strtolower(pathinfo($order['payment_proof'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                ?>
                                <?php if ($isImg): ?>
                                    <a href="<?php echo $proofPath; ?>" target="_blank">
                                        <img src="<?php echo $proofPath; ?>" class="img-thumbnail mb-2" style="max-height: 200px;">
                                    </a>
                                <?php endif; ?>
                                <br>
                                <a href="<?php echo $proofPath; ?>" target="_blank" class="btn btn-sm btn-primary">
                                    <i class="bi bi-eye"></i> Lihat Full Size
                                </a>
                            </div>
                        <?php elseif (stripos($order['payment_method'], 'transfer') !== false): ?>
                            <div class="alert alert-warning py-2 mt-2" style="font-size: 13px;">
                                <i class="bi bi-exclamation-triangle"></i> Belum ada bukti transfer.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Order Summary -->
            <div class="col-lg-4 mb-4">
                <div class="card order-card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-receipt"></i> Ringkasan Order</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span><?php echo formatRupiah($subtotal); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Ongkos Kirim:</span>
                            <span>Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Pajak:</span>
                            <span>Rp 0</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Total:</strong>
                            <strong><?php echo formatRupiah($order['total_amount']); ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Order Items -->
        <div class="card order-card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-cart-check"></i> Items dalam Order</h5>
                <span class="badge bg-primary"><?php echo count($order_items); ?> produk</span>
            </div>
            <div class="card-body">
                <?php if (empty($order_items)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-cart-x" style="font-size: 48px; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">Tidak ada items dalam order ini</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="product-img me-3">
                                                <?php if (!empty($item['image'])): ?>
                                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                                         style="width:100%; height:100%; object-fit:cover;">
                                                <?php else: ?>
                                                    <i class="bi bi-image" style="font-size: 24px;"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($item['product_name']); ?></strong><br>
                                                <small class="text-muted">ID: <?php echo $item['product_id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo formatRupiah($item['price']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td><strong><?php echo formatRupiah($item['quantity'] * $item['price']); ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Update Status Form -->
        <div class="card order-card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-arrow-clockwise"></i> Update Status Order</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status Baru</label>
                            <select class="form-select" name="status" required>
                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Diproses</option>
                                <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Dikirim</option>
                                <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Selesai</option>
                                <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Catatan (Opsional)</label>
                            <input type="text" class="form-control" name="notes" placeholder="Catatan untuk perubahan status...">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" name="update_status" class="btn btn-admin w-100">
                                <i class="bi bi-check-circle"></i> Update
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="d-flex justify-content-between mt-4">
            <div>
                <a href="orders_print.php?id=<?php echo $order_id; ?>" target="_blank" class="btn btn-outline-primary">
                    <i class="bi bi-printer"></i> Print Invoice
                </a>
                <a href="orders_edit.php?id=<?php echo $order_id; ?>" class="btn btn-outline-warning">
                    <i class="bi bi-pencil"></i> Edit Order
                </a>
            </div>
            <div>
                <a href="orders.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>