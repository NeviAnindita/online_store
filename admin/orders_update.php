<?php
// admin/orders_update.php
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
    $_SESSION['redirect_url'] = 'orders_update.php';
    header('Location: login.php');
    exit();
}

// Get order ID
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($order_id <= 0) {
    $_SESSION['flash_message'] = 'Order ID tidak valid';
    $_SESSION['flash_type'] = 'danger';
    redirect('orders.php');
}

// Get order details
try {
    $stmt = $pdo->prepare("
        SELECT o.*, 
               u.fullname, 
               u.email, 
               u.phone,
               u.address
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        $_SESSION['flash_message'] = 'Order tidak ditemukan';
        $_SESSION['flash_type'] = 'danger';
        redirect('orders.php');
    }
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name, p.image
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();
    
} catch(Exception $e) {
    $_SESSION['flash_message'] = 'Gagal mengambil data order: ' . $e->getMessage();
    $_SESSION['flash_type'] = 'danger';
    redirect('orders.php');
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    $allowed_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    
    if (in_array($new_status, $allowed_statuses)) {
        try {
            // Get current status
            $current_status = $order['status'];
            
            // Update order status
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);
            
            // Log status change
            $stmt = $pdo->prepare("
                INSERT INTO order_status_logs 
                (order_id, old_status, new_status, notes, changed_by, changed_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $order_id, 
                $current_status, 
                $new_status, 
                $notes, 
                $_SESSION['admin_id']
            ]);
            
            // Set success message
            $status_text = [
                'pending' => 'Pending',
                'processing' => 'Diproses',
                'shipped' => 'Dikirim',
                'delivered' => 'Selesai',
                'cancelled' => 'Dibatalkan'
            ];
            
            $_SESSION['flash_message'] = "Status order berhasil diubah menjadi <strong>{$status_text[$new_status]}</strong>";
            $_SESSION['flash_type'] = 'success';
            
            // Refresh order data
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch();
            
        } catch(Exception $e) {
            $_SESSION['flash_message'] = 'Gagal mengupdate status: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'danger';
        }
    } else {
        $_SESSION['flash_message'] = 'Status tidak valid';
        $_SESSION['flash_type'] = 'danger';
    }
}

// Get status history
try {
    $stmt = $pdo->prepare("
        SELECT osl.*, a.fullname as admin_name
        FROM order_status_logs osl
        LEFT JOIN users a ON osl.changed_by = a.id
        WHERE osl.order_id = ?
        ORDER BY osl.changed_at DESC
    ");
    $stmt->execute([$order_id]);
    $status_history = $stmt->fetchAll();
} catch(Exception $e) {
    $status_history = [];
}

// Set admin info if not set
if (!isset($_SESSION['admin_name'])) {
    $_SESSION['admin_name'] = 'Administrator';
    $_SESSION['admin_email'] = 'admin@toko.com';
    $_SESSION['admin_role'] = 'admin';
    $_SESSION['admin_id'] = 1;
}

$status_text = [
    'pending' => 'Pending',
    'processing' => 'Diproses',
    'shipped' => 'Dikirim',
    'delivered' => 'Selesai',
    'cancelled' => 'Dibatalkan'
];

$status_colors = [
    'pending' => 'warning',
    'processing' => 'info',
    'shipped' => 'primary',
    'delivered' => 'success',
    'cancelled' => 'danger'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Status Order - Admin Toko Online</title>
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
        
        .card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .page-subtitle {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .order-info-card {
            border-left: 5px solid var(--primary);
        }
        
        .customer-info-card {
            border-left: 5px solid var(--success);
        }
        
        .status-timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .status-timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: #e9ecef;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -25px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: var(--primary);
            border: 2px solid white;
            box-shadow: 0 0 0 3px var(--primary);
        }
        
        .btn-update {
            background: var(--success);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .btn-update:hover {
            background: #05c08d;
            transform: translateY(-2px);
            color: white;
        }
        
        .order-items-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: var(--dark);
        }
        
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="admin-header" style="background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 15px 0;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <a href="dashboard.php" class="text-decoration-none d-flex align-items-center gap-2">
                        <i class="bi bi-speedometer2" style="color: var(--primary); font-size: 24px;"></i>
                        <span style="font-size: 20px; font-weight: 700; color: var(--primary);">Admin Panel</span>
                    </a>
                    <span class="text-muted">/</span>
                    <a href="orders.php" class="text-decoration-none text-muted">Orders</a>
                    <span class="text-muted">/</span>
                    <span class="text-dark fw-500">Update Status</span>
                </div>
            </div>
        </div>
    </header>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Main Content -->
            <main class="col-12 px-md-4 py-4">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="page-title">Update Status Order</h1>
                            <p class="page-subtitle">Order #<?php echo htmlspecialchars($order['order_number'] ?? 'ORD-' . str_pad($order['id'], 6, '0', STR_PAD_LEFT)); ?></p>
                        </div>
                        <div>
                            <a href="orders.php" class="btn btn-light">
                                <i class="bi bi-arrow-left"></i> Kembali ke Orders
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Flash Message -->
                <?php if (isset($_SESSION['flash_message'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['flash_type']; ?> alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['flash_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php 
                    unset($_SESSION['flash_message']);
                    unset($_SESSION['flash_type']);
                    ?>
                <?php endif; ?>
                
                <div class="row">
                    <!-- Left Column: Order Details -->
                    <div class="col-lg-8">
                        <!-- Order Information -->
                        <div class="card order-info-card">
                            <div class="card-body">
                                <h5 class="card-title mb-4"><i class="bi bi-receipt"></i> Informasi Order</h5>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Order ID</label>
                                        <p class="mb-0"><?php echo htmlspecialchars($order['order_number'] ?? 'ORD-' . str_pad($order['id'], 6, '0', STR_PAD_LEFT)); ?></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Tanggal Order</label>
                                        <p class="mb-0"><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Total Amount</label>
                                        <p class="mb-0 text-success fw-bold"><?php echo formatRupiah($order['total_amount']); ?></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Metode Pembayaran</label>
                                        <p class="mb-0">
                                            <?php 
                                            $payment_methods = [
                                                'transfer' => 'Transfer Bank',
                                                'cod' => 'COD (Bayar di Tempat)',
                                                'ewallet' => 'E-Wallet',
                                                'credit_card' => 'Kartu Kredit'
                                            ];
                                            echo $payment_methods[$order['payment_method']] ?? 'Tidak diketahui';
                                            ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Status Saat Ini</label>
                                        <p class="mb-0">
                                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                                <?php echo $status_text[$order['status']] ?? 'Unknown'; ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label fw-bold">Alamat Pengiriman</label>
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Order Items -->
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title mb-4"><i class="bi bi-cart"></i> Item Order</h5>
                                
                                <div class="table-responsive">
                                    <table class="table order-items-table">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Produk</th>
                                                <th>Harga</th>
                                                <th>Qty</th>
                                                <th>Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($order_items)): ?>
                                                <tr>
                                                    <td colspan="5" class="text-center py-4">Tidak ada item</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php $item_counter = 1; ?>
                                                <?php foreach ($order_items as $item): ?>
                                                <tr>
                                                    <td><?php echo $item_counter++; ?></td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <?php if (!empty($item['image'])): ?>
                                                                <img src="../images/products/<?php echo htmlspecialchars($item['image']); ?>" 
                                                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                                     class="product-image me-3">
                                                            <?php else: ?>
                                                                <div class="product-image me-3 bg-light d-flex align-items-center justify-content-center">
                                                                    <i class="bi bi-image text-muted"></i>
                                                                </div>
                                                            <?php endif; ?>
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo formatRupiah($item['price']); ?></td>
                                                    <td><?php echo $item['quantity']; ?></td>
                                                    <td class="fw-bold"><?php echo formatRupiah($item['price'] * $item['quantity']); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                                <tr class="table-light">
                                                    <td colspan="4" class="text-end fw-bold">Total:</td>
                                                    <td class="fw-bold text-success"><?php echo formatRupiah($order['total_amount']); ?></td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Column: Update Status -->
                    <div class="col-lg-4">
                        <!-- Customer Information -->
                        <div class="card customer-info-card">
                            <div class="card-body">
                                <h5 class="card-title mb-4"><i class="bi bi-person"></i> Informasi Customer</h5>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Nama</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($order['fullname'] ?? 'Customer'); ?></p>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Email</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($order['email'] ?? ''); ?></p>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Telepon</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($order['phone'] ?? ''); ?></p>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Alamat</label>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($order['address'] ?? '')); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Update Status Form -->
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title mb-4"><i class="bi bi-arrow-clockwise"></i> Update Status</h5>
                                
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Status Saat Ini</label>
                                        <div class="alert alert-<?php echo $status_colors[$order['status']] ?? 'secondary'; ?>">
                                            <i class="bi bi-info-circle"></i>
                                            <strong><?php echo $status_text[$order['status']] ?? 'Unknown'; ?></strong>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Pilih Status Baru</label>
                                        <select class="form-select" name="status" required>
                                            <option value="">-- Pilih Status --</option>
                                            <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Diproses</option>
                                            <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Dikirim</option>
                                            <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Selesai</option>
                                            <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Catatan (Opsional)</label>
                                        <textarea class="form-control" name="notes" rows="3" 
                                                  placeholder="Tambahkan catatan tentang perubahan status..."></textarea>
                                        <small class="text-muted">Contoh: "Paket sudah dikirim via JNE", "Menunggu konfirmasi pembayaran", dll.</small>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" name="update_status" class="btn-update">
                                            <i class="bi bi-check-circle"></i> Update Status
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Status History -->
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title mb-4"><i class="bi bi-clock-history"></i> Riwayat Status</h5>
                                
                                <?php if (empty($status_history)): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-clock text-muted" style="font-size: 48px;"></i>
                                        <p class="text-muted mt-2">Belum ada riwayat perubahan status</p>
                                    </div>
                                <?php else: ?>
                                    <div class="status-timeline">
                                        <?php foreach ($status_history as $history): ?>
                                        <div class="timeline-item">
                                            <div class="card mb-2">
                                                <div class="card-body p-3">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <strong>
                                                                <?php echo $status_text[$history['new_status']] ?? 'Unknown'; ?>
                                                            </strong>
                                                            <div class="text-muted small mt-1">
                                                                <?php echo date('d/m/Y H:i', strtotime($history['changed_at'])); ?>
                                                            </div>
                                                            <?php if (!empty($history['notes'])): ?>
                                                                <div class="mt-2">
                                                                    <small><i class="bi bi-chat-left-text"></i> <?php echo htmlspecialchars($history['notes']); ?></small>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="text-end">
                                                            <small class="text-muted">Oleh: <?php echo htmlspecialchars($history['admin_name'] ?? 'System'); ?></small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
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
                                <h5 class="card-title mb-4">Quick Actions</h5>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="orders_detail.php?id=<?php echo $order_id; ?>" class="btn btn-outline-info">
                                        <i class="bi bi-eye"></i> Lihat Detail
                                    </a>
                                    <a href="orders_edit.php?id=<?php echo $order_id; ?>" class="btn btn-outline-warning">
                                        <i class="bi bi-pencil"></i> Edit Order
                                    </a>
                                    <a href="orders_print.php?id=<?php echo $order_id; ?>" target="_blank" class="btn btn-outline-primary">
                                        <i class="bi bi-printer"></i> Print Invoice
                                    </a>
                                    <a href="orders.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-left"></i> Kembali ke Daftar
                                    </a>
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
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alert after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.classList.remove('show');
                    setTimeout(() => alert.remove(), 150);
                }, 5000);
            });
            
            // Status change confirmation
            const statusForm = document.querySelector('form');
            if (statusForm) {
                statusForm.addEventListener('submit', function(e) {
                    const statusSelect = this.querySelector('select[name="status"]');
                    const currentStatus = "<?php echo $order['status']; ?>";
                    const newStatus = statusSelect.value;
                    
                    if (newStatus === currentStatus) {
                        e.preventDefault();
                        alert('Status sudah sama dengan status saat ini!');
                        return false;
                    }
                    
                    const statusNames = {
                        'pending': 'Pending',
                        'processing': 'Diproses',
                        'shipped': 'Dikirim',
                        'delivered': 'Selesai',
                        'cancelled': 'Dibatalkan'
                    };
                    
                    if (!confirm(`Apakah Anda yakin ingin mengubah status dari "${statusNames[currentStatus]}" menjadi "${statusNames[newStatus]}"?`)) {
                        e.preventDefault();
                        return false;
                    }
                });
            }
        });
    </script>
</body>
</html>