<?php
// admin/orders.php
session_start();

// Database configuration - SESUAIKAN DENGAN dashboard.php
$host = 'localhost';
$dbname = 'online_store'; // Sama seperti di dashboard.php
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper functions - SESUAIKAN DENGAN dashboard.php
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

function getFileIcon($fileType) {
    if (strpos($fileType, 'image') !== false) return 'bi-file-image text-primary';
    if (strpos($fileType, 'pdf') !== false) return 'bi-file-pdf text-danger';
    return 'bi-file-earmark text-secondary';
}

function getPaymentProofPath($filename) {
    if (empty($filename)) return null;
    return '../uploads/payments/' . $filename;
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
    $_SESSION['redirect_url'] = 'orders.php';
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

// Search and filter parameters
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$payment_method = $_GET['payment_method'] ?? '';
$payment_status = $_GET['payment_status'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query dengan named parameters
$queryParams = [];

// Build WHERE clause dengan named parameters
$whereClauses = [];
if (!empty($search)) {
    $whereClauses[] = "(o.order_number LIKE :search OR u.fullname LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
    $queryParams[':search'] = "%$search%";
}

if (!empty($status) && $status != 'all') {
    $whereClauses[] = "o.status = :status";
    $queryParams[':status'] = $status;
}

if (!empty($payment_method) && $payment_method != 'all') {
    $whereClauses[] = "o.payment_method = :payment_method";
    $queryParams[':payment_method'] = $payment_method;
}

// Hanya tambahkan filter payment_proof jika kolom ada
try {
    $checkColumn = $pdo->query("SHOW COLUMNS FROM orders LIKE 'payment_proof'");
    $hasPaymentProofColumn = $checkColumn->rowCount() > 0;
    
    if ($hasPaymentProofColumn && !empty($payment_status) && $payment_status != 'all') {
        if ($payment_status == 'with_proof') {
            $whereClauses[] = "o.payment_proof IS NOT NULL AND o.payment_proof != ''";
        } elseif ($payment_status == 'no_proof') {
            $whereClauses[] = "(o.payment_proof IS NULL OR o.payment_proof = '')";
        }
    }
} catch (PDOException $e) {
    $hasPaymentProofColumn = false;
}

if (!empty($start_date)) {
    $whereClauses[] = "DATE(o.order_date) >= :start_date";
    $queryParams[':start_date'] = $start_date;
}

if (!empty($end_date)) {
    $whereClauses[] = "DATE(o.order_date) <= :end_date";
    $queryParams[':end_date'] = $end_date;
}

// Combine WHERE clauses
$where = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

// Get total count dengan named parameters
$countSql = "SELECT COUNT(*) as total FROM orders o LEFT JOIN users u ON o.user_id = u.id $where";
$stmt = $pdo->prepare($countSql);

foreach ($queryParams as $param => $value) {
    $stmt->bindValue($param, $value);
}

$stmt->execute();
$totalResult = $stmt->fetch();
$totalOrders = $totalResult['total'];
$totalPages = ceil($totalOrders / $limit);

// Get orders dengan named parameters
$sql = "SELECT o.*, 
               u.fullname, 
               u.email, 
               u.phone,
               u.address,
               (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count,
               (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) as total_items
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        $where
        ORDER BY o.order_date DESC 
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

// Bind semua parameters
foreach ($queryParams as $param => $value) {
    $stmt->bindValue($param, $value);
}

// Bind limit dan offset sebagai integer
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$orders = $stmt->fetchAll();

// Get order status counts for stats
$statusCounts = [];
$statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
foreach ($statuses as $statusType) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE status = ?");
    $stmt->execute([$statusType]);
    $result = $stmt->fetch();
    $statusCounts[$statusType] = $result['count'];
}

// Get payment proof counts - hanya jika kolom ada
$proofCounts = ['with_proof' => 0, 'no_proof' => 0];
if ($hasPaymentProofColumn) {
    try {
        $stmt = $pdo->prepare("SELECT 
            SUM(CASE WHEN payment_proof IS NOT NULL AND payment_proof != '' THEN 1 ELSE 0 END) as with_proof,
            SUM(CASE WHEN payment_proof IS NULL OR payment_proof = '' THEN 1 ELSE 0 END) as no_proof
            FROM orders");
        $stmt->execute();
        $proofCounts = $stmt->fetch();
    } catch (PDOException $e) {
        // Ignore error jika kolom belum ada
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Order - Admin Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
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
        
        .stat-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 14px;
        }
        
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
        
        /* Payment Proof Styles */
        .proof-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .proof-yes { background: #d1ecf1; color: #0c5460; }
        .proof-no { background: #f8d7da; color: #721c24; }
        
        .file-icon {
            font-size: 24px;
        }
        
        .file-preview {
            max-width: 200px;
            cursor: pointer;
        }
        
        .file-preview img {
            max-width: 100%;
            border-radius: 8px;
            border: 2px solid #dee2e6;
            transition: all 0.3s;
        }
        
        .file-preview img:hover {
            border-color: var(--primary);
            transform: scale(1.05);
        }
        
        .modal-preview {
            max-width: 90vw;
            max-height: 90vh;
        }
        
        /* Table Styles */
        .order-row:hover {
            background-color: rgba(67, 97, 238, 0.03) !important;
        }
        
        .customer-info {
            max-width: 200px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                height: auto;
                position: static;
            }
            
            .file-preview {
                max-width: 120px;
            }
        }
        
        /* Custom Styles */
        .btn-admin {
            background: var(--primary);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-admin:hover {
            background: var(--secondary);
            color: white;
        }
        
        .btn-outline-admin {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-outline-admin:hover {
            background: var(--primary);
            color: white;
        }
        
        .badge-status {
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 12px;
        }
        
        /* Filter Card */
        .filter-card .form-control,
        .filter-card .form-select {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 10px 15px;
        }
        
        .filter-card .btn-filter {
            height: 100%;
            min-height: 42px;
        }
        
        /* Payment Method Badges */
        .payment-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .payment-transfer { background: #e8f5e8; color: #2e7d32; }
        .payment-cod { background: #fff3e0; color: #ef6c00; }
        .payment-ewallet { background: #e3f2fd; color: #1565c0; }
        
        /* Database warning */
        .db-warning {
            border-left: 4px solid #ffc107;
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
                            <?php if ($statusCounts['pending'] > 0): ?>
                                <span class="badge bg-danger ms-auto"><?php echo $statusCounts['pending']; ?></span>
                            <?php endif; ?>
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
                            <h1 class="page-title">Manajemen Order</h1>
                            <p class="page-subtitle">Kelola semua order pelanggan</p>
                        </div>
                        <div>
                            <button type="button" class="btn btn-admin" onclick="window.location.href='orders_create.php'">
                                <i class="bi bi-plus-circle"></i> Buat Order Baru
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Database Warning -->
                <?php if (!$hasPaymentProofColumn): ?>
                <div class="alert alert-warning db-warning mb-4">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-exclamation-triangle fs-4 me-3"></i>
                        <div>
                            <h5 class="mb-1">Kolom Database Belum Lengkap</h5>
                            <p class="mb-0">Kolom <code>payment_proof</code> belum ada di tabel orders. 
                            <a href="#" data-bs-toggle="modal" data-bs-target="#dbModal">Klik di sini</a> untuk melihat instruksi menambahkan kolom.</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Flash Message -->
                <?php showFlashMessage(); ?>
                
                <!-- Order Stats -->
                <div class="row mb-4">
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-primary"><?php echo $totalOrders; ?></div>
                                <div class="stat-label">Total Order</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-warning"><?php echo $statusCounts['pending']; ?></div>
                                <div class="stat-label">Pending</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-info"><?php echo $statusCounts['processing']; ?></div>
                                <div class="stat-label">Diproses</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-primary"><?php echo $statusCounts['shipped']; ?></div>
                                <div class="stat-label">Dikirim</div>
                            </div>
                        </div>
                    </div>
                    <?php if ($hasPaymentProofColumn): ?>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-success"><?php echo $proofCounts['with_proof'] ?? 0; ?></div>
                                <div class="stat-label">Dengan Bukti TF</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-danger"><?php echo $proofCounts['no_proof'] ?? 0; ?></div>
                                <div class="stat-label">Tanpa Bukti TF</div>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-secondary">N/A</div>
                                <div class="stat-label">Bukti TF</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-secondary">N/A</div>
                                <div class="stat-label">Update DB</div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Search & Filter -->
                <div class="card mb-4 filter-card">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Cari Order</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                                    <input type="text" class="form-control" name="search" 
                                           value="<?php echo htmlspecialchars($search); ?>"
                                           placeholder="No. Order, nama, email...">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="all" <?php echo $status == 'all' || empty($status) ? 'selected' : ''; ?>>Semua Status</option>
                                    <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="processing" <?php echo $status == 'processing' ? 'selected' : ''; ?>>Diproses</option>
                                    <option value="shipped" <?php echo $status == 'shipped' ? 'selected' : ''; ?>>Dikirim</option>
                                    <option value="delivered" <?php echo $status == 'delivered' ? 'selected' : ''; ?>>Selesai</option>
                                    <option value="cancelled" <?php echo $status == 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Metode Bayar</label>
                                <select class="form-select" name="payment_method">
                                    <option value="all" <?php echo $payment_method == 'all' || empty($payment_method) ? 'selected' : ''; ?>>Semua</option>
                                    <option value="transfer" <?php echo $payment_method == 'transfer' ? 'selected' : ''; ?>>Transfer</option>
                                    <option value="cod" <?php echo $payment_method == 'cod' ? 'selected' : ''; ?>>COD</option>
                                </select>
                            </div>
                            <?php if ($hasPaymentProofColumn): ?>
                            <div class="col-md-2">
                                <label class="form-label">Bukti TF</label>
                                <select class="form-select" name="payment_status">
                                    <option value="all" <?php echo $payment_status == 'all' || empty($payment_status) ? 'selected' : ''; ?>>Semua</option>
                                    <option value="with_proof" <?php echo $payment_status == 'with_proof' ? 'selected' : ''; ?>>Dengan Bukti</option>
                                    <option value="no_proof" <?php echo $payment_status == 'no_proof' ? 'selected' : ''; ?>>Tanpa Bukti</option>
                                </select>
                            </div>
                            <?php else: ?>
                            <div class="col-md-2">
                                <label class="form-label">Bukti TF</label>
                                <select class="form-select" disabled>
                                    <option>Update DB Dulu</option>
                                </select>
                            </div>
                            <?php endif; ?>
                            <div class="col-md-3 d-flex align-items-end">
                                <div class="d-grid gap-2 d-md-flex w-100">
                                    <button type="submit" class="btn btn-admin btn-filter flex-grow-1">
                                        <i class="bi bi-filter"></i> Filter
                                    </button>
                                    <a href="orders.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Orders Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($orders)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-cart-x" style="font-size: 64px; color: #dee2e6;"></i>
                                <h4 class="mt-3">Tidak ada order ditemukan</h4>
                                <p class="text-muted">
                                    <?php if (!empty($search) || !empty($status) || !empty($payment_method) || !empty($payment_status) || !empty($start_date) || !empty($end_date)): ?>
                                        Coba ubah filter pencarian Anda.
                                    <?php else: ?>
                                        Belum ada order yang dibuat.
                                    <?php endif; ?>
                                </p>
                                <button type="button" class="btn btn-admin mt-2" onclick="window.location.href='orders_create.php'">
                                    <i class="bi bi-plus-circle"></i> Buat Order Pertama
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover" id="ordersTable">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Order ID</th>
                                            <th>Pelanggan</th>
                                            <th>Tanggal</th>
                                            <th>Items</th>
                                            <th>Total</th>
                                            <th>Pembayaran</th>
                                            <th>Status</th>
                                            <?php if ($hasPaymentProofColumn): ?>
                                            <th>Bukti Transfer</th>
                                            <?php endif; ?>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $counter = ($page - 1) * $limit + 1; ?>
                                        <?php foreach ($orders as $order): 
                                            if ($hasPaymentProofColumn) {
                                                $paymentProof = !empty($order['payment_proof']) ? getPaymentProofPath($order['payment_proof']) : null;
                                                $isImage = $paymentProof && file_exists($paymentProof) && in_array(strtolower(pathinfo($paymentProof, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif']);
                                            }
                                        ?>
                                        <tr class="order-row">
                                            <td><?php echo $counter++; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($order['order_number'] ?? 'ORD-' . str_pad($order['id'], 6, '0', STR_PAD_LEFT)); ?></strong>
                                            </td>
                                            <td class="customer-info">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($order['fullname'] ?? 'Customer'); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($order['email'] ?? ''); ?></small><br>
                                                    <?php if (!empty($order['phone'])): ?>
                                                        <small><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($order['phone']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php echo date('d/m/Y', strtotime($order['order_date'])); ?><br>
                                                <small class="text-muted"><?php echo date('H:i', strtotime($order['order_date'])); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    <?php echo $order['total_items'] ?? $order['item_count']; ?> items
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?php echo formatRupiah($order['total_amount']); ?></strong>
                                            </td>
                                            <td>
                                                <?php 
                                                $paymentMethod = $order['payment_method'] ?? '';
                                                $paymentClasses = [
                                                    'transfer' => 'payment-transfer',
                                                    'transfer_bca' => 'payment-transfer',
                                                    'transfer_mandiri' => 'payment-transfer',
                                                    'transfer_bni' => 'payment-transfer',
                                                    'cod' => 'payment-cod',
                                                    'ewallet' => 'payment-ewallet'
                                                ];
                                                $paymentText = [
                                                    'transfer' => 'Transfer',
                                                    'transfer_bca' => 'Transfer BCA',
                                                    'transfer_mandiri' => 'Transfer Mandiri',
                                                    'transfer_bni' => 'Transfer BNI',
                                                    'cod' => 'COD',
                                                    'ewallet' => 'E-Wallet'
                                                ];
                                                $paymentClass = $paymentClasses[$paymentMethod] ?? 'payment-transfer';
                                                ?>
                                                <span class="payment-badge <?php echo $paymentClass; ?>">
                                                    <?php echo $paymentText[$paymentMethod] ?? ucfirst($paymentMethod); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $statusText = [
                                                    'pending' => 'Pending',
                                                    'processing' => 'Diproses',
                                                    'shipped' => 'Dikirim',
                                                    'delivered' => 'Selesai',
                                                    'cancelled' => 'Dibatalkan'
                                                ];
                                                $orderStatus = $order['status'] ?? 'pending';
                                                ?>
                                                <span class="status-badge status-<?php echo $orderStatus; ?>">
                                                    <?php echo $statusText[$orderStatus] ?? 'Unknown'; ?>
                                                </span>
                                            </td>
                                            <?php if ($hasPaymentProofColumn): ?>
                                            <td>
                                                <?php if (!empty($order['payment_proof'])): ?>
                                                    <?php 
                                                    $paymentProofPath = getPaymentProofPath($order['payment_proof']);
                                                    $fileExists = file_exists($paymentProofPath);
                                                    $ext = strtolower(pathinfo($order['payment_proof'], PATHINFO_EXTENSION));
                                                    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                                    ?>
                                                    <div class="file-preview" onclick="viewProof('<?php echo $paymentProofPath; ?>', <?php echo $order['id']; ?>)">
                                                        <?php if ($fileExists && $isImage): ?>
                                                            <img src="<?php echo $paymentProofPath; ?>" 
                                                                 alt="Bukti Transfer" 
                                                                 style="max-width: 80px; max-height: 60px; object-fit: contain;">
                                                        <?php else: ?>
                                                            <div class="text-center p-1 border rounded bg-light">
                                                                <i class="bi <?php echo $isImage ? 'bi-image' : 'bi-file-earmark-pdf'; ?> h4"></i><br>
                                                                <small>Lihat Bukti</small>
                                                                <?php if (!$fileExists): ?>
                                                                    <br><small class="text-danger" style="font-size: 10px;">(File Not Found)</small>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php elseif (strpos($order['payment_method'] ?? '', 'transfer') !== false): ?>
                                                    <span class="badge bg-warning text-dark">
                                                        Belum Upload
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <?php endif; ?>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="orders_detail.php?id=<?php echo $order['id']; ?>" 
                                                       class="btn btn-outline-info" title="Detail">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <?php if ($hasPaymentProofColumn && !empty($paymentProof) && file_exists($paymentProof)): ?>
                                                        <a href="<?php echo $paymentProof; ?>" 
                                                           class="btn btn-outline-success" 
                                                           title="Download Bukti" 
                                                           target="_blank" 
                                                           download="bukti-transfer-<?php echo $order['order_number']; ?>">
                                                            <i class="bi bi-download"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <?php if ($totalPages > 1): ?>
                            <nav aria-label="Page navigation" class="mt-4">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <?php
                                            // Build URL with all parameters
                                            $prevParams = $_GET;
                                            $prevParams['page'] = $page - 1;
                                            ?>
                                            <a class="page-link" href="?<?php echo http_build_query($prevParams); ?>">
                                                <i class="bi bi-chevron-left"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $startPage = max(1, $page - 2);
                                    $endPage = min($totalPages, $page + 2);
                                    
                                    for ($i = $startPage; $i <= $endPage; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <?php
                                            $pageParams = $_GET;
                                            $pageParams['page'] = $i;
                                            ?>
                                            <a class="page-link" href="?<?php echo http_build_query($pageParams); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $totalPages): ?>
                                        <li class="page-item">
                                            <?php
                                            $nextParams = $_GET;
                                            $nextParams['page'] = $page + 1;
                                            ?>
                                            <a class="page-link" href="?<?php echo http_build_query($nextParams); ?>">
                                                <i class="bi bi-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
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
                                        <button onclick="location.href='orders_create.php'" class="btn btn-success w-100 py-3">
                                            <i class="bi bi-cart-plus"></i><br>
                                            Buat Order Baru
                                        </button>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <button onclick="exportOrders()" class="btn btn-info w-100 py-3">
                                            <i class="bi bi-download"></i><br>
                                            Export Excel
                                        </button>
                                    </div>
                                    <?php if ($hasPaymentProofColumn): ?>
                                    <div class="col-md-3 mb-3">
                                        <button onclick="location.href='orders.php?status=pending&payment_method=transfer&payment_status=no_proof'" class="btn btn-warning w-100 py-3">
                                            <i class="bi bi-clock"></i><br>
                                            Transfer Belum Dibayar
                                        </button>
                                    </div>
                                    <?php else: ?>
                                    <div class="col-md-3 mb-3">
                                        <button onclick="showDbModal()" class="btn btn-warning w-100 py-3">
                                            <i class="bi bi-database"></i><br>
                                            Update Database
                                        </button>
                                    </div>
                                    <?php endif; ?>
                                    <div class="col-md-3 mb-3">
                                        <button onclick="location.href='reports.php'" class="btn btn-primary w-100 py-3">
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
    
    <!-- Modal for viewing proof -->
    <?php if ($hasPaymentProofColumn): ?>
    <div class="modal fade" id="proofModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bukti Transfer - Order <span id="modalOrderNumber"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="proofContent"></div>
                </div>
                <div class="modal-footer">
                    <a href="#" id="downloadProof" class="btn btn-success">
                        <i class="bi bi-download"></i> Download
                    </a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Modal for database instructions -->
    <div class="modal fade" id="dbModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Database Instructions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Ikuti langkah-langkah berikut untuk menambahkan kolom payment_proof:
                    </div>
                    
                    <h6>Metode 1: Menggunakan phpMyAdmin</h6>
                    <ol>
                        <li>Buka phpMyAdmin</li>
                        <li>Pilih database <code>online_store</code></li>
                        <li>Pilih tabel <code>orders</code></li>
                        <li>Klik <strong>Structure</strong></li>
                        <li>Scroll ke bawah, klik <strong>Add column</strong></li>
                        <li>Isi form:
                            <ul>
                                <li>Name: <code>payment_proof</code></li>
                                <li>Type: <code>VARCHAR</code></li>
                                <li>Length/Values: <code>255</code></li>
                                <li>Null: ✅ CHECKED</li>
                                <li>After: <code>payment_method</code></li>
                            </ul>
                        </li>
                        <li>Klik <strong>Save</strong></li>
                    </ol>
                    
                    <h6>Metode 2: Menggunakan SQL Query</h6>
                    <pre class="bg-dark text-light p-3 rounded">
ALTER TABLE orders 
ADD COLUMN payment_proof VARCHAR(255) NULL DEFAULT NULL AFTER payment_method;</pre>
                    
                    <div class="alert alert-warning mt-3">
                        <i class="bi bi-exclamation-triangle"></i> 
                        <strong>Penting:</strong> Backup database Anda terlebih dahulu sebelum melakukan perubahan.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" onclick="copySql()">
                        <i class="bi bi-clipboard"></i> Copy SQL
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#ordersTable').DataTable({
                "language": {
                    "lengthMenu": "Tampilkan _MENU_ order per halaman",
                    "zeroRecords": "Tidak ada order ditemukan",
                    "info": "Menampilkan halaman _PAGE_ dari _PAGES_",
                    "infoEmpty": "Tidak ada data tersedia",
                    "infoFiltered": "(difilter dari _MAX_ total order)",
                    "search": "Cari:",
                    "paginate": {
                        "first": "Pertama",
                        "last": "Terakhir",
                        "next": "Berikutnya",
                        "previous": "Sebelumnya"
                    }
                },
                "pageLength": 25,
                "order": [[0, 'asc']],
                "columnDefs": [
                    { "orderable": false, "targets": [<?php echo $hasPaymentProofColumn ? 9 : 8; ?>] }
                ],
                "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>'
            });
        });
        
        <?php if ($hasPaymentProofColumn): ?>
        // View payment proof
        function viewProof(proofPath, orderId) {
            const modal = new bootstrap.Modal(document.getElementById('proofModal'));
            const extension = proofPath.split('.').pop().toLowerCase();
            const isImage = ['jpg', 'jpeg', 'png', 'gif'].includes(extension);
            
            // Set modal title
            document.getElementById('modalOrderNumber').textContent = '#' + orderId;
            
            // Set download link
            document.getElementById('downloadProof').href = proofPath;
            document.getElementById('downloadProof').download = `bukti-transfer-order-${orderId}.${extension}`;
            
            // Set proof content
            const proofContent = document.getElementById('proofContent');
            if (isImage) {
                proofContent.innerHTML = `<img src="${proofPath}" class="img-fluid modal-preview" alt="Bukti Transfer">`;
            } else if (extension === 'pdf') {
                proofContent.innerHTML = `
                    <div class="alert alert-info">
                        <i class="bi bi-file-pdf fs-1 text-danger"></i>
                        <p class="mt-2">File PDF - Klik Download untuk melihat</p>
                    </div>
                `;
            } else {
                proofContent.innerHTML = `
                    <div class="alert alert-warning">
                        <i class="bi bi-file-earmark fs-1 text-secondary"></i>
                        <p class="mt-2">File bukti transfer - Klik Download untuk melihat</p>
                    </div>
                `;
            }
            
            modal.show();
        }
        <?php endif; ?>
        
        // Show database modal
        function showDbModal() {
            const modal = new bootstrap.Modal(document.getElementById('dbModal'));
            modal.show();
        }
        
        // Copy SQL to clipboard
        function copySql() {
            const sql = "ALTER TABLE orders ADD COLUMN payment_proof VARCHAR(255) NULL DEFAULT NULL AFTER payment_method;";
            navigator.clipboard.writeText(sql).then(() => {
                alert('SQL telah disalin ke clipboard!');
            });
        }
        
        // Edit order
        function editOrder(orderId) {
            window.location.href = `orders_edit.php?id=${orderId}`;
        }
        
        // Update status
        function updateStatus(orderId) {
            window.location.href = `orders_update.php?id=${orderId}`;
        }
        
        // Export orders to Excel
        function exportOrders() {
            const params = new URLSearchParams({
                export: 'excel',
                search: '<?php echo $search; ?>',
                status: '<?php echo $status; ?>',
                payment_method: '<?php echo $payment_method; ?>',
                payment_status: '<?php echo $payment_status; ?>',
                start_date: '<?php echo $start_date; ?>',
                end_date: '<?php echo $end_date; ?>'
            });
            
            window.location.href = `orders_export.php?${params.toString()}`;
        }
        
        // Auto-refresh page every 60 seconds for new orders
        setTimeout(() => {
            location.reload();
        }, 60000);
    </script>
</body>
</html>