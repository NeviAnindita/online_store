<?php
// admin/reports.php
session_start();

// Database configuration (sama seperti dashboard.php)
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

function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '-';
    return date($format, strtotime($date));
}

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    $_SESSION['redirect_url'] = 'reports.php';
    header('Location: login.php');
    exit();
}

// Set default date range (last 30 days)
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));

// Initialize variables
$totalRevenue = 0;
$totalOrders = 0;
$totalCustomers = 0;
$averageOrderValue = 0;
$salesByCategory = [];
$salesTrend = [];
$topProducts = [];
$topCustomers = [];
$monthlyComparison = [];
$paymentMethods = [];

try {
    // Total Revenue
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total_amount), 0) as total_revenue 
        FROM orders 
        WHERE DATE(order_date) BETWEEN ? AND ? 
        AND status IN ('processing', 'shipped', 'delivered')
    ");
    $stmt->execute([$start_date, $end_date]);
    $totalRevenue = $stmt->fetch()['total_revenue'];

    // Total Orders
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_orders 
        FROM orders 
        WHERE DATE(order_date) BETWEEN ? AND ?
        AND status IN ('processing', 'shipped', 'delivered')
    ");
    $stmt->execute([$start_date, $end_date]);
    $totalOrders = $stmt->fetch()['total_orders'];

    // Total Customers
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT user_id) as total_customers 
        FROM orders 
        WHERE DATE(order_date) BETWEEN ? AND ?
        AND status IN ('processing', 'shipped', 'delivered')
    ");
    $stmt->execute([$start_date, $end_date]);
    $totalCustomers = $stmt->fetch()['total_customers'];

    // Average Order Value
    if ($totalOrders > 0) {
        $averageOrderValue = $totalRevenue / $totalOrders;
    }

    // Sales by Category
    $stmt = $pdo->prepare("
        SELECT 
            p.category,
            COUNT(o.id) as order_count,
            COALESCE(SUM(o.total_amount), 0) as total_amount,
            COALESCE(SUM(oi.quantity), 0) as total_quantity
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE DATE(o.order_date) BETWEEN ? AND ?
        AND o.status IN ('processing', 'shipped', 'delivered')
        GROUP BY p.category
        ORDER BY total_amount DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    $salesByCategory = $stmt->fetchAll();

    // Sales Trend (Last 7 days)
    $stmt = $pdo->prepare("
        SELECT 
            DATE(order_date) as date,
            COUNT(*) as order_count,
            COALESCE(SUM(total_amount), 0) as daily_revenue
        FROM orders
        WHERE DATE(order_date) BETWEEN DATE_SUB(?, INTERVAL 6 DAY) AND ?
        AND status IN ('processing', 'shipped', 'delivered')
        GROUP BY DATE(order_date)
        ORDER BY date
    ");
    $stmt->execute([$end_date, $end_date]);
    $salesTrend = $stmt->fetchAll();

    // Top Products
    $stmt = $pdo->prepare("
        SELECT 
            p.name,
            p.category,
            SUM(oi.quantity) as total_sold,
            SUM(oi.quantity * oi.price) as total_revenue
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        JOIN orders o ON oi.order_id = o.id
        WHERE DATE(o.order_date) BETWEEN ? AND ?
        AND o.status IN ('processing', 'shipped', 'delivered')
        GROUP BY p.id
        ORDER BY total_sold DESC
        LIMIT 10
    ");
    $stmt->execute([$start_date, $end_date]);
    $topProducts = $stmt->fetchAll();

    // Top Customers
    $stmt = $pdo->prepare("
        SELECT 
            u.fullname,
            u.email,
            COUNT(o.id) as total_orders,
            COALESCE(SUM(o.total_amount), 0) as total_spent
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE DATE(o.order_date) BETWEEN ? AND ?
        AND o.status IN ('processing', 'shipped', 'delivered')
        GROUP BY u.id
        ORDER BY total_spent DESC
        LIMIT 10
    ");
    $stmt->execute([$start_date, $end_date]);
    $topCustomers = $stmt->fetchAll();

    // Monthly Comparison
    $stmt = $pdo->prepare("
        SELECT 
            YEAR(order_date) as year,
            MONTH(order_date) as month,
            COUNT(*) as order_count,
            COALESCE(SUM(total_amount), 0) as monthly_revenue
        FROM orders
        WHERE status IN ('processing', 'shipped', 'delivered')
        GROUP BY YEAR(order_date), MONTH(order_date)
        ORDER BY year DESC, month DESC
        LIMIT 6
    ");
    $stmt->execute();
    $monthlyComparison = $stmt->fetchAll();

    // Payment Methods
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(payment_method, 'Unknown') as payment_method,
            COUNT(*) as count,
            COALESCE(SUM(total_amount), 0) as total_amount
        FROM orders
        WHERE DATE(order_date) BETWEEN ? AND ?
        AND status IN ('processing', 'shipped', 'delivered')
        GROUP BY payment_method
    ");
    $stmt->execute([$start_date, $end_date]);
    $paymentMethods = $stmt->fetchAll();

} catch(Exception $e) {
    // Handle error silently or log it
    error_log("Error in reports: " . $e->getMessage());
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
    <title>Laporan & Analytics - Admin Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .report-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
        }
        
        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
        }
        
        .card-primary { border-left: 5px solid var(--primary); }
        .card-success { border-left: 5px solid var(--success); }
        .card-warning { border-left: 5px solid var(--warning); }
        .card-danger { border-left: 5px solid var(--danger); }
        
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
        
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .badge-primary { background-color: var(--primary); }
        .badge-success { background-color: var(--success); }
        .badge-warning { background-color: var(--warning); }
        .badge-danger { background-color: var(--danger); }
        .badge-info { background-color: var(--info); }
        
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
            
            .chart-container {
                height: 250px;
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
                        <a href="products.php">
                            <i class="bi bi-tshirt"></i>
                            Products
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
                    
                    <li class="menu-title">ANALYTICS</li>
                    <li>
                        <a href="reports.php" class="active">
                            <i class="bi bi-graph-up"></i>
                            Reports & Analytics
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">Laporan & Analytics</h1>
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="bi bi-printer"></i> Print Report
                    </button>
                </div>
                
                <!-- Date Filter -->
                <div class="filter-card">
                    <h5 class="mb-3">Filter Periode</h5>
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-4">
                            <label for="start_date" class="form-label">Dari Tanggal</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo htmlspecialchars($start_date); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="end_date" class="form-label">Sampai Tanggal</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                   value="<?php echo htmlspecialchars($end_date); ?>" required>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="bi bi-filter"></i> Terapkan Filter
                            </button>
                            <a href="reports.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-clockwise"></i> Reset
                            </a>
                        </div>
                    </form>
                    <div class="mt-3">
                        <small class="text-muted">
                            Periode: <?php echo formatDate($start_date); ?> - <?php echo formatDate($end_date); ?>
                        </small>
                    </div>
                </div>
                
                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card card-primary report-card">
                            <div class="card-body">
                                <h3 class="stat-value"><?php echo formatRupiah($totalRevenue); ?></h3>
                                <p class="stat-label">Total Pendapatan</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted"><?php echo $totalOrders; ?> transaksi</small>
                                    <i class="bi bi-currency-exchange text-primary"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card card-success report-card">
                            <div class="card-body">
                                <h3 class="stat-value"><?php echo number_format($totalOrders); ?></h3>
                                <p class="stat-label">Total Transaksi</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted"><?php echo $totalCustomers; ?> customer</small>
                                    <i class="bi bi-cart-check text-success"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card card-warning report-card">
                            <div class="card-body">
                                <h3 class="stat-value"><?php echo formatRupiah($averageOrderValue); ?></h3>
                                <p class="stat-label">Rata-rata per Transaksi</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Nilai transaksi rata-rata</small>
                                    <i class="bi bi-calculator text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card card-danger report-card">
                            <div class="card-body">
                                <h3 class="stat-value"><?php echo number_format($totalCustomers); ?></h3>
                                <p class="stat-label">Total Pelanggan</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Customer aktif</small>
                                    <i class="bi bi-people text-danger"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Charts Row -->
                <div class="row mb-4">
                    <!-- Sales Trend Chart -->
                    <div class="col-lg-8 mb-4">
                        <div class="card report-card">
                            <div class="card-body">
                                <h5 class="section-title">Trend Penjualan (7 Hari Terakhir)</h5>
                                <div class="chart-container">
                                    <canvas id="salesTrendChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sales by Category -->
                    <div class="col-lg-4 mb-4">
                        <div class="card report-card">
                            <div class="card-body">
                                <h5 class="section-title">Penjualan per Kategori</h5>
                                <div class="chart-container">
                                    <canvas id="categoryChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tables Row -->
                <div class="row">
                    <!-- Top Products -->
                    <div class="col-lg-6 mb-4">
                        <div class="card report-card">
                            <div class="card-body">
                                <h5 class="section-title">Produk Terlaris</h5>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Produk</th>
                                                <th>Kategori</th>
                                                <th>Terjual</th>
                                                <th>Pendapatan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($topProducts)): ?>
                                                <tr>
                                                    <td colspan="5" class="text-center py-4">
                                                        <i class="bi bi-graph-up text-muted" style="font-size: 48px;"></i>
                                                        <p class="text-muted mt-2">Belum ada data penjualan</p>
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($topProducts as $index => $product): ?>
                                                <tr>
                                                    <td>
                                                        <span class="badge bg-primary rounded-pill"><?php echo $index + 1; ?></span>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo htmlspecialchars($product['category']); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php echo number_format($product['total_sold']); ?> pcs
                                                    </td>
                                                    <td class="text-success fw-bold">
                                                        <?php echo formatRupiah($product['total_revenue']); ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Top Customers -->
                    <div class="col-lg-6 mb-4">
                        <div class="card report-card">
                            <div class="card-body">
                                <h5 class="section-title">Pelanggan Terbaik</h5>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Nama</th>
                                                <th>Email</th>
                                                <th>Transaksi</th>
                                                <th>Total Belanja</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($topCustomers)): ?>
                                                <tr>
                                                    <td colspan="5" class="text-center py-4">
                                                        <i class="bi bi-people text-muted" style="font-size: 48px;"></i>
                                                        <p class="text-muted mt-2">Belum ada data pelanggan</p>
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($topCustomers as $index => $customer): ?>
                                                <tr>
                                                    <td>
                                                        <span class="badge bg-success rounded-pill"><?php echo $index + 1; ?></span>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($customer['fullname']); ?></strong>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                                    <td>
                                                        <?php echo number_format($customer['total_orders']); ?> order
                                                    </td>
                                                    <td class="text-primary fw-bold">
                                                        <?php echo formatRupiah($customer['total_spent']); ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Additional Data -->
                <div class="row">
                    <!-- Monthly Comparison -->
                    <div class="col-lg-6 mb-4">
                        <div class="card report-card">
                            <div class="card-body">
                                <h5 class="section-title">Perbandingan Bulanan</h5>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Bulan</th>
                                                <th>Transaksi</th>
                                                <th>Pendapatan</th>
                                                <th>Trend</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            $prevRevenue = 0;
                                            foreach ($monthlyComparison as $data): 
                                                $monthName = date('F Y', mktime(0, 0, 0, $data['month'], 1, $data['year']));
                                                $trend = $prevRevenue > 0 ? 
                                                    (($data['monthly_revenue'] - $prevRevenue) / $prevRevenue) * 100 : 0;
                                                $prevRevenue = $data['monthly_revenue'];
                                            ?>
                                            <tr>
                                                <td><?php echo $monthName; ?></td>
                                                <td><?php echo number_format($data['order_count']); ?></td>
                                                <td class="fw-bold"><?php echo formatRupiah($data['monthly_revenue']); ?></td>
                                                <td>
                                                    <?php if ($trend > 0): ?>
                                                        <span class="badge bg-success">
                                                            <i class="bi bi-arrow-up"></i> <?php echo number_format($trend, 1); ?>%
                                                        </span>
                                                    <?php elseif ($trend < 0): ?>
                                                        <span class="badge bg-danger">
                                                            <i class="bi bi-arrow-down"></i> <?php echo number_format(abs($trend), 1); ?>%
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">0%</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Methods -->
                    <div class="col-lg-6 mb-4">
                        <div class="card report-card">
                            <div class="card-body">
                                <h5 class="section-title">Metode Pembayaran</h5>
                                <div class="chart-container">
                                    <canvas id="paymentMethodChart"></canvas>
                                </div>
                                <div class="mt-3">
                                    <div class="row">
                                        <?php foreach ($paymentMethods as $method): ?>
                                        <div class="col-6 mb-2">
                                            <small><?php echo htmlspecialchars($method['payment_method']); ?></small>
                                            <div class="progress" style="height: 8px;">
                                                <?php 
                                                $percentage = $totalRevenue > 0 ? ($method['total_amount'] / $totalRevenue) * 100 : 0;
                                                ?>
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: <?php echo $percentage; ?>%;"></div>
                                            </div>
                                            <small class="text-muted">
                                                <?php echo formatRupiah($method['total_amount']); ?> 
                                                (<?php echo number_format($percentage, 1); ?>%)
                                            </small>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Export Options -->
                <div class="card report-card mt-4">
                    <div class="card-body">
                        <h5 class="section-title">Ekspor Laporan</h5>
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <button onclick="exportToExcel()" class="btn btn-success w-100">
                                    <i class="bi bi-file-earmark-excel"></i> Excel
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button onclick="exportToPDF()" class="btn btn-danger w-100">
                                    <i class="bi bi-file-earmark-pdf"></i> PDF
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button onclick="window.print()" class="btn btn-primary w-100">
                                    <i class="bi bi-printer"></i> Print
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="reports.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                                   class="btn btn-outline-secondary w-100">
                                    <i class="bi bi-arrow-clockwise"></i> Refresh
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Sales Trend Chart
        const salesTrendCtx = document.getElementById('salesTrendChart').getContext('2d');
        const salesTrendData = {
            labels: [
                <?php 
                $dates = [];
                foreach ($salesTrend as $trend) {
                    $dates[] = "'" . date('d/m', strtotime($trend['date'])) . "'";
                }
                echo implode(', ', $dates);
                ?>
            ],
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: [
                    <?php 
                    $revenues = [];
                    foreach ($salesTrend as $trend) {
                        $revenues[] = $trend['daily_revenue'];
                    }
                    echo implode(', ', $revenues);
                    ?>
                ],
                borderColor: '#4361ee',
                backgroundColor: 'rgba(67, 97, 238, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        };
        
        new Chart(salesTrendCtx, {
            type: 'line',
            data: salesTrendData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
        
        // Category Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryData = {
            labels: [
                <?php 
                $categories = [];
                $amounts = [];
                foreach ($salesByCategory as $category) {
                    $categories[] = "'" . htmlspecialchars($category['category']) . "'";
                    $amounts[] = $category['total_amount'];
                }
                echo implode(', ', $categories);
                ?>
            ],
            datasets: [{
                data: [<?php echo implode(', ', $amounts); ?>],
                backgroundColor: [
                    '#4361ee', '#06d6a0', '#ffd166', '#ef476f', '#118ab2',
                    '#7209b7', '#f72585', '#4cc9f0', '#3a0ca3', '#ff9e00'
                ]
            }]
        };
        
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: categoryData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
        
        // Payment Method Chart
        const paymentCtx = document.getElementById('paymentMethodChart').getContext('2d');
        const paymentData = {
            labels: [
                <?php 
                $methods = [];
                $methodCounts = [];
                foreach ($paymentMethods as $method) {
                    $methods[] = "'" . htmlspecialchars($method['payment_method']) . "'";
                    $methodCounts[] = $method['count'];
                }
                echo implode(', ', $methods);
                ?>
            ],
            datasets: [{
                data: [<?php echo implode(', ', $methodCounts); ?>],
                backgroundColor: [
                    '#4361ee', '#06d6a0', '#ffd166', '#ef476f', '#118ab2'
                ]
            }]
        };
        
        new Chart(paymentCtx, {
            type: 'pie',
            data: paymentData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Export functions
        function exportToExcel() {
            alert('Fitur ekspor ke Excel akan segera tersedia!');
            // Implementasi ekspor Excel menggunakan library seperti SheetJS
        }
        
        function exportToPDF() {
            alert('Fitur ekspor ke PDF akan segera tersedia!');
            // Implementasi ekspor PDF menggunakan library seperti jsPDF
        }
        
        // Set max date to today for end_date
        document.getElementById('end_date').max = new Date().toISOString().split('T')[0];
        
        // Auto-update start_date when end_date changes
        document.getElementById('end_date').addEventListener('change', function() {
            const endDate = new Date(this.value);
            const startDate = new Date(endDate);
            startDate.setDate(startDate.getDate() - 30);
            document.getElementById('start_date').value = startDate.toISOString().split('T')[0];
        });
        
        // Print styles
        const printStyles = `
            @media print {
                .sidebar, .admin-header, .filter-card, .btn {
                    display: none !important;
                }
                
                .col-md-9 {
                    width: 100% !important;
                    margin-left: 0 !important;
                }
                
                body {
                    background: white !important;
                }
                
                .card {
                    box-shadow: none !important;
                    border: 1px solid #ddd !important;
                }
            }
        `;
        
        const styleSheet = document.createElement("style");
        styleSheet.innerText = printStyles;
        document.head.appendChild(styleSheet);
    </script>
</body>
</html>