<?php
// admin/products.php
session_start();

// Database configuration - SESUAIKAN DENGAN dashboard.php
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
    $_SESSION['redirect_url'] = 'products.php';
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
$category = $_GET['category'] ?? '';
$stock_filter = $_GET['stock'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (name LIKE ? OR description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($category) && $category != 'all') {
    $where .= " AND category = ?";
    $params[] = $category;
}

if (!empty($stock_filter)) {
    if ($stock_filter == 'low') {
        $where .= " AND stock < 10 AND stock > 0";
    } elseif ($stock_filter == 'out') {
        $where .= " AND stock = 0";
    } elseif ($stock_filter == 'in') {
        $where .= " AND stock >= 10";
    }
}

// Sorting
$orderBy = "ORDER BY ";
switch ($sort) {
    case 'name_asc':
        $orderBy .= "name ASC";
        break;
    case 'name_desc':
        $orderBy .= "name DESC";
        break;
    case 'price_asc':
        $orderBy .= "price ASC";
        break;
    case 'price_desc':
        $orderBy .= "price DESC";
        break;
    case 'stock_asc':
        $orderBy .= "stock ASC";
        break;
    case 'stock_desc':
        $orderBy .= "stock DESC";
        break;
    default: // 'newest'
        $orderBy .= "created_at DESC";
        break;
}

// Get total count
$countSql = "SELECT COUNT(*) as total FROM products $where";
$stmt = $pdo->prepare($countSql);

if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}
$totalResult = $stmt->fetch();
$totalProducts = $totalResult['total'];
$totalPages = ceil($totalProducts / $limit);

// Get products
$sql = "SELECT * FROM products $where $orderBy LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

// Bind search parameters if any
$paramIndex = 1;
if (!empty($search)) {
    $searchTerm = "%$search%";
    $stmt->bindValue($paramIndex++, $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue($paramIndex++, $searchTerm, PDO::PARAM_STR);
}

if (!empty($category) && $category != 'all') {
    $stmt->bindValue($paramIndex++, $category, PDO::PARAM_STR);
}

// Bind limit and offset
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$products = $stmt->fetchAll();

// Get product statistics
$stats = [];
try {
    // Get categories
    $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != ''");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get stock stats
    $stmt = $pdo->query("SELECT COUNT(*) as low_stock FROM products WHERE stock < 10 AND stock > 0");
    $stats['low_stock'] = $stmt->fetch()['low_stock'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as out_of_stock FROM products WHERE stock = 0");
    $stats['out_of_stock'] = $stmt->fetch()['out_of_stock'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as in_stock FROM products WHERE stock >= 10");
    $stats['in_stock'] = $stmt->fetch()['in_stock'];
    
} catch(Exception $e) {
    $categories = [];
    $stats = ['low_stock' => 0, 'out_of_stock' => 0, 'in_stock' => 0];
}

// Process delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $product_id = $_GET['delete'];
    
    // Check if product exists in any order
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM order_items WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $order_count = $stmt->fetch()['count'];
    
    if ($order_count > 0) {
        $_SESSION['flash_message'] = "Produk tidak dapat dihapus karena sudah pernah dipesan!";
        $_SESSION['flash_type'] = 'danger';
    } else {
        // Delete product
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        if ($stmt->execute([$product_id])) {
            $_SESSION['flash_message'] = "Produk berhasil dihapus!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = "Gagal menghapus produk!";
            $_SESSION['flash_type'] = 'danger';
        }
    }
    
    redirect('products.php');
    exit();
}

// Bulk actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action']) && isset($_POST['selected_products'])) {
    $bulk_action = $_POST['bulk_action'];
    $selected_products = $_POST['selected_products'];
    
    if (!empty($selected_products)) {
        $placeholders = implode(',', array_fill(0, count($selected_products), '?'));
        
        switch ($bulk_action) {
            case 'delete':
                // Check if any product is in orders
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM order_items WHERE product_id IN ($placeholders)");
                $stmt->execute($selected_products);
                $order_count = $stmt->fetch()['count'];
                
                if ($order_count > 0) {
                    $_SESSION['flash_message'] = "Beberapa produk tidak dapat dihapus karena sudah pernah dipesan!";
                    $_SESSION['flash_type'] = 'danger';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM products WHERE id IN ($placeholders)");
                    if ($stmt->execute($selected_products)) {
                        $_SESSION['flash_message'] = count($selected_products) . " produk berhasil dihapus!";
                        $_SESSION['flash_type'] = 'success';
                    }
                }
                break;
                
            case 'update_stock':
                $new_stock = $_POST['bulk_stock'] ?? 0;
                if (is_numeric($new_stock)) {
                    $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id IN ($placeholders)");
                    $execute_params = array_merge([$new_stock], $selected_products);
                    if ($stmt->execute($execute_params)) {
                        $_SESSION['flash_message'] = "Stok " . count($selected_products) . " produk berhasil diperbarui!";
                        $_SESSION['flash_type'] = 'success';
                    }
                }
                break;
        }
        
        redirect('products.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - Admin Toko Online</title>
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
        
        .stock-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .stock-low { background: #ffedd5; color: #9a3412; }
        .stock-out { background: #fee2e2; color: #dc2626; }
        .stock-good { background: #dcfce7; color: #16a34a; }
        
        /* Table Styles */
        .product-img {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            overflow: hidden;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .product-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .product-row:hover {
            background-color: rgba(67, 97, 238, 0.03) !important;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                height: auto;
                position: static;
            }
            
            .product-img {
                width: 50px;
                height: 50px;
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
        
        /* Filter Card */
        .filter-card .form-control,
        .filter-card .form-select {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 10px 15px;
        }
        
        /* Bulk Actions */
        .bulk-actions {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #e9ecef;
        }
        
        .bulk-actions select,
        .bulk-actions input {
            max-width: 200px;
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
                        <a href="products.php" class="active">
                            <i class="bi bi-tshirt"></i>
                            Products
                            <?php if (($stats['low_stock'] + $stats['out_of_stock']) > 0): ?>
                                <span class="badge bg-danger ms-auto"><?php echo $stats['low_stock'] + $stats['out_of_stock']; ?></span>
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
                            <h1 class="page-title">Manajemen Produk</h1>
                            <p class="page-subtitle">Kelola semua produk toko Anda</p>
                        </div>
                        <div>
                            <button type="button" class="btn btn-admin" onclick="window.location.href='products_create.php'">
                                <i class="bi bi-plus-circle"></i> Tambah Produk Baru
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Flash Message -->
                <?php showFlashMessage(); ?>
                
                <!-- Product Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-primary"><?php echo $totalProducts; ?></div>
                                <div class="stat-label">Total Produk</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-success"><?php echo $stats['in_stock']; ?></div>
                                <div class="stat-label">Stok Tersedia</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-warning"><?php echo $stats['low_stock']; ?></div>
                                <div class="stat-label">Stok Menipis</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-danger"><?php echo $stats['out_of_stock']; ?></div>
                                <div class="stat-label">Stok Habis</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Bulk Actions -->
                <form method="POST" id="bulkForm" class="bulk-actions">
                    <div class="row align-items-center">
                        <div class="col-md-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="selectAll">
                                <label class="form-check-label" for="selectAll">
                                    Pilih Semua
                                </label>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="bulk_action" id="bulkAction">
                                <option value="">Aksi Massal</option>
                                <option value="delete">Hapus</option>
                                <option value="update_stock">Update Stok</option>
                            </select>
                        </div>
                        <div class="col-md-3" id="stockInputContainer" style="display: none;">
                            <input type="number" class="form-control" name="bulk_stock" placeholder="Jumlah stok baru" min="0">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-outline-danger" id="applyBulk">
                                <i class="bi bi-check-circle"></i> Terapkan
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="clearSelection()">
                                <i class="bi bi-x-circle"></i> Batal
                            </button>
                        </div>
                    </div>
                </form>
                
                <!-- Search & Filter -->
                <div class="card mb-4 filter-card">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Cari Produk</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                                    <input type="text" class="form-control" name="search" 
                                           value="<?php echo htmlspecialchars($search); ?>"
                                           placeholder="Nama atau deskripsi...">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Kategori</label>
                                <select class="form-select" name="category">
                                    <option value="all" <?php echo $category == 'all' || empty($category) ? 'selected' : ''; ?>>Semua Kategori</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat); ?>" 
                                                <?php echo $category == $cat ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Stok</label>
                                <select class="form-select" name="stock">
                                    <option value="" <?php echo empty($stock_filter) ? 'selected' : ''; ?>>Semua Stok</option>
                                    <option value="in" <?php echo $stock_filter == 'in' ? 'selected' : ''; ?>>Tersedia (≥10)</option>
                                    <option value="low" <?php echo $stock_filter == 'low' ? 'selected' : ''; ?>>Menipis (<10)</option>
                                    <option value="out" <?php echo $stock_filter == 'out' ? 'selected' : ''; ?>>Habis</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Urutkan</label>
                                <select class="form-select" name="sort">
                                    <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Terbaru</option>
                                    <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>Nama A-Z</option>
                                    <option value="name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>Nama Z-A</option>
                                    <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Harga: Rendah-Tinggi</option>
                                    <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Harga: Tinggi-Rendah</option>
                                    <option value="stock_asc" <?php echo $sort == 'stock_asc' ? 'selected' : ''; ?>>Stok: Sedikit-Banyak</option>
                                    <option value="stock_desc" <?php echo $sort == 'stock_desc' ? 'selected' : ''; ?>>Stok: Banyak-Sedikit</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <div class="d-grid gap-2 d-md-flex w-100">
                                    <button type="submit" class="btn btn-admin flex-grow-1">
                                        <i class="bi bi-filter"></i> Filter
                                    </button>
                                    <a href="products.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </a>
                                    <a href="products_export.php?search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&stock=<?php echo $stock_filter; ?>" 
                                       class="btn btn-outline-success">
                                        <i class="bi bi-download"></i>
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Products Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($products)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-tshirt" style="font-size: 64px; color: #dee2e6;"></i>
                                <h4 class="mt-3">Tidak ada produk ditemukan</h4>
                                <p class="text-muted">
                                    <?php if (!empty($search) || !empty($category) || !empty($stock_filter)): ?>
                                        Coba ubah filter pencarian Anda.
                                    <?php else: ?>
                                        Belum ada produk yang ditambahkan.
                                    <?php endif; ?>
                                </p>
                                <button type="button" class="btn btn-admin mt-2" onclick="window.location.href='products_create.php'">
                                    <i class="bi bi-plus-circle"></i> Tambah Produk Pertama
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover" id="productsTable">
                                    <thead>
                                        <tr>
                                            <th width="40">#</th>
                                            <th width="60"></th>
                                            <th>Produk</th>
                                            <th width="100">Harga</th>
                                            <th width="100">Stok</th>
                                            <th width="120">Kategori</th>
                                            <th width="120">Ditambahkan</th>
                                            <th width="140">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $counter = ($page - 1) * $limit + 1; ?>
                                        <?php foreach ($products as $product): ?>
                                        <tr class="product-row">
                                            <td>
                                                <div class="form-check">
                                                    <input class="form-check-input product-check" type="checkbox" 
                                                           name="selected_products[]" value="<?php echo $product['id']; ?>">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="product-img">
                                                    <?php if (!empty($product['image'])): ?>
                                                        <img src="../<?php echo htmlspecialchars($product['image']); ?>" 
                                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                             onerror="this.src='https://via.placeholder.com/100x100/ccc/fff?text=Produk'">
                                                    <?php else: ?>
                                                        <i class="bi bi-image" style="font-size: 20px; color: #6c757d;"></i>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                                                    <p class="text-muted mb-0" style="font-size: 13px;">
                                                        <?php 
                                                        $description = $product['description'] ?? '';
                                                        echo strlen($description) > 80 ? substr($description, 0, 80) . '...' : $description;
                                                        ?>
                                                    </p>
                                                    <small class="text-muted">ID: <?php echo $product['id']; ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <strong><?php echo formatRupiah($product['price']); ?></strong>
                                            </td>
                                            <td>
                                                <?php 
                                                $stock = $product['stock'] ?? 0;
                                                $stock_class = 'stock-good';
                                                $stock_text = 'Tersedia';
                                                
                                                if ($stock == 0) {
                                                    $stock_class = 'stock-out';
                                                    $stock_text = 'Habis';
                                                } elseif ($stock < 10) {
                                                    $stock_class = 'stock-low';
                                                    $stock_text = 'Menipis';
                                                }
                                                ?>
                                                <span class="stock-badge <?php echo $stock_class; ?>">
                                                    <?php echo $stock; ?> <?php echo $stock_text; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (!empty($product['category'])): ?>
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($product['category']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo date('d/m/Y', strtotime($product['created_at'])); ?><br>
                                                <small class="text-muted"><?php echo date('H:i', strtotime($product['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="products_edit.php?id=<?php echo $product['id']; ?>" 
                                                       class="btn btn-outline-warning" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="products_detail.php?id=<?php echo $product['id']; ?>" 
                                                       class="btn btn-outline-info" title="Detail">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-outline-success" 
                                                            onclick="updateStock(<?php echo $product['id']; ?>)" 
                                                            title="Update Stok">
                                                        <i class="bi bi-box"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger" 
                                                            onclick="confirmDelete(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars(addslashes($product['name'])); ?>')" 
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
                                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&stock=<?php echo $stock_filter; ?>&sort=<?php echo $sort; ?>">
                                                <i class="bi bi-chevron-left"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $startPage = max(1, $page - 2);
                                    $endPage = min($totalPages, $page + 2);
                                    
                                    for ($i = $startPage; $i <= $endPage; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&stock=<?php echo $stock_filter; ?>&sort=<?php echo $sort; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $totalPages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&stock=<?php echo $stock_filter; ?>&sort=<?php echo $sort; ?>">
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
                                        <button onclick="location.href='products_create.php'" class="btn btn-success w-100 py-3">
                                            <i class="bi bi-plus-circle"></i><br>
                                            Tambah Produk
                                        </button>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <button onclick="location.href='products.php?stock=low'" class="btn btn-warning w-100 py-3">
                                            <i class="bi bi-exclamation-triangle"></i><br>
                                            Lihat Stok Menipis
                                        </button>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <button onclick="location.href='products.php?stock=out'" class="btn btn-danger w-100 py-3">
                                            <i class="bi bi-x-circle"></i><br>
                                            Lihat Stok Habis
                                        </button>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <button onclick="location.href='products_export.php'" class="btn btn-primary w-100 py-3">
                                            <i class="bi bi-download"></i><br>
                                            Export Produk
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
    
    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Anda yakin ingin menghapus produk <strong id="productName"></strong>?</p>
                    <p class="text-danger"><small>Tindakan ini tidak dapat dibatalkan!</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <a href="#" id="deleteLink" class="btn btn-danger">Hapus</a>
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
            $('#productsTable').DataTable({
                "language": {
                    "lengthMenu": "Tampilkan _MENU_ produk per halaman",
                    "zeroRecords": "Tidak ada produk ditemukan",
                    "info": "Menampilkan halaman _PAGE_ dari _PAGES_",
                    "infoEmpty": "Tidak ada data tersedia",
                    "infoFiltered": "(difilter dari _MAX_ total produk)",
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
                    { "orderable": false, "targets": [0, 1, 7] }
                ],
                "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>'
            });
            
            // Select all checkbox
            $('#selectAll').change(function() {
                $('.product-check').prop('checked', this.checked);
                updateBulkButton();
            });
            
            // Individual checkbox change
            $('.product-check').change(function() {
                if (!this.checked) {
                    $('#selectAll').prop('checked', false);
                }
                updateBulkButton();
            });
            
            // Bulk action change
            $('#bulkAction').change(function() {
                if (this.value === 'update_stock') {
                    $('#stockInputContainer').show();
                    $('#stockInputContainer input').focus();
                } else {
                    $('#stockInputContainer').hide();
                }
                updateBulkButton();
            });
            
            // Bulk form validation
            $('#bulkForm').submit(function(e) {
                const selectedCount = $('.product-check:checked').length;
                const bulkAction = $('#bulkAction').val();
                
                if (selectedCount === 0) {
                    e.preventDefault();
                    alert('Pilih setidaknya satu produk!');
                    return false;
                }
                
                if (!bulkAction) {
                    e.preventDefault();
                    alert('Pilih aksi yang akan dilakukan!');
                    return false;
                }
                
                if (bulkAction === 'delete') {
                    if (!confirm(`Anda yakin ingin menghapus ${selectedCount} produk?`)) {
                        e.preventDefault();
                        return false;
                    }
                }
                
                if (bulkAction === 'update_stock') {
                    const newStock = $('input[name="bulk_stock"]').val();
                    if (!newStock || newStock < 0) {
                        e.preventDefault();
                        alert('Masukkan jumlah stok yang valid!');
                        return false;
                    }
                    
                    if (!confirm(`Update stok ${selectedCount} produk menjadi ${newStock}?`)) {
                        e.preventDefault();
                        return false;
                    }
                }
                
                return true;
            });
        });
        
        // Update bulk button state
        function updateBulkButton() {
            const selectedCount = $('.product-check:checked').length;
            const bulkAction = $('#bulkAction').val();
            
            if (selectedCount > 0 && bulkAction) {
                $('#applyBulk').removeClass('btn-outline-danger').addClass('btn-danger');
                $('#applyBulk').prop('disabled', false);
            } else {
                $('#applyBulk').removeClass('btn-danger').addClass('btn-outline-danger');
                $('#applyBulk').prop('disabled', true);
            }
        }
        
        // Clear selection
        function clearSelection() {
            $('.product-check').prop('checked', false);
            $('#selectAll').prop('checked', false);
            $('#bulkAction').val('');
            $('#stockInputContainer').hide();
            updateBulkButton();
        }
        
        // Confirm delete
        function confirmDelete(productId, productName) {
            document.getElementById('productName').textContent = productName;
            document.getElementById('deleteLink').href = `products.php?delete=${productId}`;
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
            deleteModal.show();
        }
        
        // Update stock
        function updateStock(productId) {
            const newStock = prompt('Masukkan jumlah stok baru:', '0');
            if (newStock !== null && !isNaN(newStock) && newStock >= 0) {
                // Send AJAX request
                fetch(`products_update_stock.php?id=${productId}&stock=${newStock}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Stok berhasil diperbarui!');
                            location.reload();
                        } else {
                            alert('Gagal memperbarui stok: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Terjadi kesalahan saat memperbarui stok');
                    });
            }
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + N for new product
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                window.location.href = 'products_create.php';
            }
            // Ctrl + F for focus search
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.querySelector('input[name="search"]').focus();
            }
        });
    </script>
</body>
</html>