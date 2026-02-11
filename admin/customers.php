<?php
// admin/customers.php - Menu utama customers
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
    $_SESSION['redirect_url'] = 'customers.php';
    header('Location: login.php');
    exit();
}

// Check if a customer was just created (from customers_create.php)
if (isset($_GET['created'])) {
    $created_id = $_GET['created'];
    $_SESSION['flash_message'] = "Customer berhasil dibuat dengan ID: $created_id";
    $_SESSION['flash_type'] = 'success';
    
    // Redirect to remove query string
    header('Location: customers.php');
    exit();
}

// Check for flash messages
$flash_message = $_SESSION['flash_message'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';
if (isset($_SESSION['flash_message'])) {
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
}

// Search and filter parameters
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query for total count
$where = "WHERE role = 'user'";
$params = [];

if (!empty($search)) {
    $where .= " AND (fullname LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Get total count
$countSql = "SELECT COUNT(*) as total FROM users $where";
$stmt = $pdo->prepare($countSql);

if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}
$totalResult = $stmt->fetch();
$totalCustomers = $totalResult['total'];
$totalPages = ceil($totalCustomers / $limit);

// Get customers with stats - PERBAIKAN QUERY
$sql = "SELECT u.*, 
               COUNT(o.id) as order_count,
               COALESCE(SUM(o.total_amount), 0) as total_spent,
               MAX(o.order_date) as last_order
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id AND o.status IN ('delivered', 'shipped')
        $where
        GROUP BY u.id
        ORDER BY u.created_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

// Bind parameters untuk kondisi pencarian
if (!empty($search)) {
    $searchTerm = "%$search%";
    $stmt->bindValue(':search1', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search2', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search3', $searchTerm, PDO::PARAM_STR);
}

// Bind limit dan offset
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

// Execute query
$stmt->execute();
$customers = $stmt->fetchAll();

// Set admin info if not set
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
    <title>Manajemen Pelanggan - Admin FashionStore</title>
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
        
        /* Table Styles */
        .customer-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 16px;
        }
        
        .customer-row:hover {
            background-color: rgba(67, 97, 238, 0.03) !important;
        }
        
        .highlight-new {
            animation: highlightFade 3s ease-out;
            background-color: rgba(6, 214, 160, 0.1) !important;
        }
        
        @keyframes highlightFade {
            0% {
                background-color: rgba(6, 214, 160, 0.3);
            }
            100% {
                background-color: rgba(6, 214, 160, 0.1);
            }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                height: auto;
                position: static;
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
        
        /* DataTables Custom */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 20px;
        }
        
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 5px 10px;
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
                        <span>FashionStore Admin</span>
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
                        <a href="orders.php">
                            <i class="bi bi-cart-check"></i>
                            Orders
                        </a>
                    </li>
                    <li>
                        <a href="customers.php" class="active">
                            <i class="bi bi-people"></i>
                            Customers
                            <?php if ($totalCustomers > 0): ?>
                                <span class="badge bg-primary ms-auto"><?php echo $totalCustomers; ?></span>
                            <?php endif; ?>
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
                            <h1 class="page-title">Manajemen Pelanggan</h1>
                            <p class="page-subtitle">Kelola data pelanggan FashionStore</p>
                        </div>
                        <div>
                            <a href="customers_create.php" class="btn btn-admin">
                                <i class="bi bi-person-plus"></i> Tambah Pelanggan
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Flash Message -->
                <?php if ($flash_message): ?>
                    <div class="alert alert-<?php echo $flash_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($flash_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Quick Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="stat-value text-primary"><?php echo $totalCustomers; ?></div>
                                <div class="stat-label">Total Pelanggan</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="stat-value text-success">
                                    <?php 
                                        $activeCustomers = 0;
                                        foreach ($customers as $customer) {
                                            if ($customer['order_count'] > 0) $activeCustomers++;
                                        }
                                        echo $activeCustomers;
                                    ?>
                                </div>
                                <div class="stat-label">Pelanggan Aktif</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="stat-value text-info">
                                    <?php 
                                        $newCustomers = 0;
                                        $thirtyDaysAgo = date('Y-m-d', strtotime('-30 days'));
                                        foreach ($customers as $customer) {
                                            if (strtotime($customer['created_at']) >= strtotime($thirtyDaysAgo)) {
                                                $newCustomers++;
                                            }
                                        }
                                        echo $newCustomers;
                                    ?>
                                </div>
                                <div class="stat-label">Baru (30 hari)</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="stat-value text-warning">
                                    <?php 
                                        $totalRevenue = 0;
                                        foreach ($customers as $customer) {
                                            $totalRevenue += $customer['total_spent'];
                                        }
                                        echo formatRupiah($totalRevenue);
                                    ?>
                                </div>
                                <div class="stat-label">Total Belanja</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Search & Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-10">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                                    <input type="text" class="form-control" name="search" 
                                           value="<?php echo htmlspecialchars($search); ?>"
                                           placeholder="Cari berdasarkan nama, email, atau telepon...">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-admin">
                                        <i class="bi bi-search"></i> Cari
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Customers Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($customers)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-people" style="font-size: 64px; color: #dee2e6;"></i>
                                <h4 class="mt-3">Tidak ada pelanggan ditemukan</h4>
                                <p class="text-muted">
                                    <?php if (!empty($search)): ?>
                                        Coba gunakan kata kunci pencarian yang berbeda.
                                    <?php else: ?>
                                        Belum ada pelanggan yang terdaftar.
                                    <?php endif; ?>
                                </p>
                                <a href="customers_create.php" class="btn btn-admin mt-2">
                                    <i class="bi bi-person-plus"></i> Tambah Pelanggan Pertama
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover" id="customersTable">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Pelanggan</th>
                                            <th>Kontak</th>
                                            <th>Bergabung</th>
                                            <th>Order</th>
                                            <th>Total Belanja</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $counter = ($page - 1) * $limit + 1;
                                        $sevenDaysAgo = date('Y-m-d', strtotime('-7 days'));
                                        ?>
                                        <?php foreach ($customers as $customer): ?>
                                        <?php 
                                        $isNew = strtotime($customer['created_at']) >= strtotime($sevenDaysAgo);
                                        $rowClass = $isNew ? 'highlight-new' : '';
                                        ?>
                                        <tr class="customer-row <?php echo $rowClass; ?>" id="customer-<?php echo $customer['id']; ?>">
                                            <td>
                                                <?php echo $counter++; ?>
                                                <?php if ($isNew): ?>
                                                    <span class="badge bg-success ms-1">New</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="customer-avatar me-3">
                                                        <?php 
                                                        $initial = !empty($customer['fullname']) 
                                                            ? strtoupper(substr($customer['fullname'], 0, 1))
                                                            : strtoupper(substr($customer['email'], 0, 1));
                                                        echo $initial;
                                                        ?>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($customer['fullname'] ?? 'Tanpa Nama'); ?></h6>
                                                        <small class="text-muted">ID: <?php echo $customer['id']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <div><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($customer['email']); ?></div>
                                                    <?php if (!empty($customer['phone'])): ?>
                                                        <div><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($customer['phone']); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php echo date('d/m/Y', strtotime($customer['created_at'])); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary rounded-pill">
                                                    <?php echo $customer['order_count']; ?> order
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?php echo formatRupiah($customer['total_spent']); ?></strong>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="customers_detail.php?id=<?php echo $customer['id']; ?>" 
                                                       class="btn btn-outline-info" title="Detail">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="mailto:<?php echo htmlspecialchars($customer['email']); ?>" 
                                                       class="btn btn-outline-primary" title="Email">
                                                        <i class="bi bi-envelope"></i>
                                                    </a>
                                                    <?php if (!empty($customer['phone'])): ?>
                                                        <a href="https://wa.me/62<?php echo substr(preg_replace('/[^0-9]/', '', $customer['phone']), 1); ?>" 
                                                           target="_blank" class="btn btn-outline-success" title="WhatsApp">
                                                            <i class="bi bi-whatsapp"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="customers_edit.php?id=<?php echo $customer['id']; ?>"
                                                       class="btn btn-outline-warning" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-outline-danger delete-customer" 
                                                            data-id="<?php echo $customer['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($customer['fullname'] ?? $customer['email']); ?>"
                                                            title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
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
                                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">
                                                <i class="bi bi-chevron-left"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $startPage = max(1, $page - 2);
                                    $endPage = min($totalPages, $page + 2);
                                    
                                    for ($i = $startPage; $i <= $endPage; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $totalPages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">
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
            </main>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus customer <strong id="customerName"></strong>?</p>
                    <p class="text-danger">Tindakan ini tidak dapat dibatalkan!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="confirmDelete">Hapus</button>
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
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alert after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.classList.remove('show');
                    setTimeout(() => alert.remove(), 150);
                }, 5000);
            });
            
            // Initialize DataTable
            $('#customersTable').DataTable({
                "language": {
                    "lengthMenu": "Tampilkan _MENU_ pelanggan per halaman",
                    "zeroRecords": "Tidak ada pelanggan ditemukan",
                    "info": "Menampilkan halaman _PAGE_ dari _PAGES_",
                    "infoEmpty": "Tidak ada data tersedia",
                    "infoFiltered": "(difilter dari _MAX_ total pelanggan)",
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
                    { "orderable": false, "targets": [6] }
                ]
            });
            
            // Handle delete button clicks
            const deleteButtons = document.querySelectorAll('.delete-customer');
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
            let customerIdToDelete = null;
            
            deleteButtons.forEach(button => {
                button.addEventListener('click', function() {
                    customerIdToDelete = this.getAttribute('data-id');
                    const customerName = this.getAttribute('data-name');
                    
                    document.getElementById('customerName').textContent = customerName;
                    deleteModal.show();
                });
            });
            
            // Handle delete confirmation
            document.getElementById('confirmDelete').addEventListener('click', function() {
                if (customerIdToDelete) {
                    fetch('customers_delete.php?id=' + customerIdToDelete, {
                        method: 'GET'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Remove row from table
                            const row = document.getElementById('customer-' + customerIdToDelete);
                            if (row) {
                                row.remove();
                            }
                            
                            // Show success message
                            alert('Customer berhasil dihapus!');
                        } else {
                            alert('Gagal menghapus customer: ' + data.message);
                        }
                        deleteModal.hide();
                    })
                    .catch(error => {
                        alert('Terjadi kesalahan: ' + error);
                        deleteModal.hide();
                    });
                }
            });
            
            // Check if there's a newly created customer in URL
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('highlight')) {
                const customerId = urlParams.get('highlight');
                const row = document.getElementById('customer-' + customerId);
                if (row) {
                    row.classList.add('highlight-new');
                    
                    // Scroll to the row
                    setTimeout(() => {
                        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }, 500);
                    
                    // Remove highlight after 5 seconds
                    setTimeout(() => {
                        row.classList.remove('highlight-new');
                    }, 5000);
                }
            }
        });
    </script>
</body>
</html>