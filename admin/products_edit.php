<?php
// admin/products_edit.php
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
    $_SESSION['redirect_url'] = 'products_edit.php' . (!empty($_GET['id']) ? '?id=' . $_GET['id'] : '');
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
$is_edit = $product_id > 0;
$product = null;
$page_title = $is_edit ? 'Edit Produk' : 'Tambah Produk Baru';

// Create necessary tables if they don't exist
$additionalTables = [
    'product_sizes' => "
        CREATE TABLE IF NOT EXISTS product_sizes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT,
            size_name VARCHAR(20),
            additional_price DECIMAL(10,2) DEFAULT 0,
            stock INT DEFAULT 0,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )
    ",
    'product_colors' => "
        CREATE TABLE IF NOT EXISTS product_colors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT,
            color_name VARCHAR(50),
            color_code VARCHAR(7),
            additional_price DECIMAL(10,2) DEFAULT 0,
            stock INT DEFAULT 0,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )
    ",
    'product_categories' => "
        CREATE TABLE IF NOT EXISTS product_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) UNIQUE,
            description TEXT,
            parent_id INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    "
];

foreach ($additionalTables as $table => $sql) {
    try {
        $pdo->exec($sql);
    } catch(Exception $e) {
        // Table already exists
    }
}

// Insert default categories if empty
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM product_categories");
    $categoryCount = $stmt->fetch()['count'];
    
    if ($categoryCount == 0) {
        $defaultCategories = [
            ['Pakaian Pria', 'Pakaian untuk pria dewasa', NULL],
            ['Pakaian Wanita', 'Pakaian untuk wanita dewasa', NULL],
            ['Pakaian Anak', 'Pakaian untuk anak-anak', NULL],
            ['Aksesoris', 'Aksesoris fashion', NULL],
            ['Gaun', 'Gaun untuk wanita', NULL]
        ];
        
        $stmt = $pdo->prepare("INSERT INTO product_categories (name, description, parent_id) VALUES (?, ?, ?)");
        foreach ($defaultCategories as $category) {
            $stmt->execute($category);
        }
    }
} catch(Exception $e) {
    // Ignore errors
}

// Fetch product details if editing
if ($is_edit) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if (!$product) {
            $_SESSION['flash_message'] = 'Produk tidak ditemukan!';
            $_SESSION['flash_type'] = 'danger';
            redirect('products.php');
        }
        
        // Fetch product sizes
        $productSizes = [];
        $stmt = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $productSizes = $stmt->fetchAll();
        
        // Fetch product colors
        $productColors = [];
        $stmt = $pdo->prepare("SELECT * FROM product_colors WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $productColors = $stmt->fetchAll();
        
    } catch(Exception $e) {
        $_SESSION['flash_message'] = 'Gagal mengambil data produk!';
        $_SESSION['flash_type'] = 'danger';
        redirect('products.php');
    }
}

// Fetch stock alerts for sidebar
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

// Handle form submission
$errors = [];
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect form data
    $form_data = [
        'name' => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'price' => trim($_POST['price'] ?? '0'),
        'stock' => intval($_POST['stock'] ?? 0),
        'category' => trim($_POST['category'] ?? ''),
        'category_id' => intval($_POST['category_id'] ?? 0),
        'weight' => floatval($_POST['weight'] ?? 0),
        'dimensions' => trim($_POST['dimensions'] ?? ''),
        'brand' => trim($_POST['brand'] ?? ''),
        'sku' => trim($_POST['sku'] ?? ''),
        'image' => $_FILES['image'] ?? null
    ];
    
    // Sizes and Colors data
    $sizes = $_POST['sizes'] ?? [];
    $size_prices = $_POST['size_prices'] ?? [];
    $size_stocks = $_POST['size_stocks'] ?? [];
    
    $colors = $_POST['colors'] ?? [];
    $color_codes = $_POST['color_codes'] ?? [];
    $color_prices = $_POST['color_prices'] ?? [];
    $color_stocks = $_POST['color_stocks'] ?? [];
    
    // Validation
    if (empty($form_data['name'])) {
        $errors[] = 'Nama produk wajib diisi';
    } elseif (strlen($form_data['name']) < 3) {
        $errors[] = 'Nama produk minimal 3 karakter';
    }
    
    if (empty($form_data['description'])) {
        $errors[] = 'Deskripsi produk wajib diisi';
    }
    
    if (!is_numeric($form_data['price']) || $form_data['price'] <= 0) {
        $errors[] = 'Harga harus berupa angka positif';
    }
    
    if ($form_data['stock'] < 0) {
        $errors[] = 'Stok tidak boleh negatif';
    }
    
    if (empty($form_data['category_id']) && empty($form_data['category'])) {
        $errors[] = 'Kategori wajib diisi';
    }
    
    // Handle file upload
    $image_filename = $is_edit ? ($product['image'] ?? '') : '';
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_info = pathinfo($_FILES['image']['name']);
        $extension = strtolower($file_info['extension'] ?? '');
        
        if (!in_array($extension, $allowed_extensions)) {
            $errors[] = 'Format file tidak didukung. Gunakan JPG, PNG, atau GIF';
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) { // 5MB
            $errors[] = 'Ukuran file terlalu besar. Maksimal 5MB';
        } else {
            // Generate unique filename
            $image_filename = 'product_' . time() . '_' . uniqid() . '.' . $extension;
            $upload_dir = '../images/products/';
            
            // Create directory if not exists
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $upload_path = $upload_dir . $image_filename;
            
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $errors[] = 'Gagal mengupload gambar';
                $image_filename = $is_edit ? ($product['image'] ?? '') : '';
            }
        }
    } elseif ($_FILES['image']['error'] == UPLOAD_ERR_NO_FILE && !$is_edit) {
        $errors[] = 'Gambar produk wajib diupload';
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Handle category (use existing or create new)
            $category_id = $form_data['category_id'];
            if (!$category_id && !empty($form_data['category'])) {
                // Check if category exists
                $stmt = $pdo->prepare("SELECT id FROM product_categories WHERE name = ?");
                $stmt->execute([$form_data['category']]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    $category_id = $existing['id'];
                } else {
                    // Create new category
                    $stmt = $pdo->prepare("INSERT INTO product_categories (name) VALUES (?)");
                    $stmt->execute([$form_data['category']]);
                    $category_id = $pdo->lastInsertId();
                }
            }
            
            if ($is_edit) {
                // Update existing product
                $stmt = $pdo->prepare("
                    UPDATE products 
                    SET name = ?, description = ?, price = ?, stock = ?, 
                        category = ?, category_id = ?, weight = ?, dimensions = ?,
                        brand = ?, sku = ?, image = COALESCE(?, image)
                    WHERE id = ?
                ");
                $params = [
                    $form_data['name'],
                    $form_data['description'],
                    $form_data['price'],
                    $form_data['stock'],
                    $form_data['category'],
                    $category_id,
                    $form_data['weight'],
                    $form_data['dimensions'],
                    $form_data['brand'],
                    $form_data['sku'],
                    !empty($image_filename) ? $image_filename : null,
                    $product_id
                ];
                $stmt->execute($params);
                
                $_SESSION['flash_message'] = 'Produk berhasil diperbarui!';
                $_SESSION['flash_type'] = 'success';
            } else {
                // Insert new product
                $stmt = $pdo->prepare("
                    INSERT INTO products (name, description, price, stock, category, category_id, 
                                         weight, dimensions, brand, sku, image)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $form_data['name'],
                    $form_data['description'],
                    $form_data['price'],
                    $form_data['stock'],
                    $form_data['category'],
                    $category_id,
                    $form_data['weight'],
                    $form_data['dimensions'],
                    $form_data['brand'],
                    $form_data['sku'],
                    $image_filename
                ]);
                
                $product_id = $pdo->lastInsertId();
                
                $_SESSION['flash_message'] = 'Produk baru berhasil ditambahkan!';
                $_SESSION['flash_type'] = 'success';
            }
            
            // Handle sizes
            if ($is_edit) {
                // Delete existing sizes
                $stmt = $pdo->prepare("DELETE FROM product_sizes WHERE product_id = ?");
                $stmt->execute([$product_id]);
            }
            
            if (!empty($sizes)) {
                $stmt = $pdo->prepare("
                    INSERT INTO product_sizes (product_id, size_name, additional_price, stock)
                    VALUES (?, ?, ?, ?)
                ");
                
                foreach ($sizes as $index => $size) {
                    if (!empty($size)) {
                        $stmt->execute([
                            $product_id,
                            $size,
                            floatval($size_prices[$index] ?? 0),
                            intval($size_stocks[$index] ?? 0)
                        ]);
                    }
                }
            }
            
            // Handle colors
            if ($is_edit) {
                // Delete existing colors
                $stmt = $pdo->prepare("DELETE FROM product_colors WHERE product_id = ?");
                $stmt->execute([$product_id]);
            }
            
            if (!empty($colors)) {
                $stmt = $pdo->prepare("
                    INSERT INTO product_colors (product_id, color_name, color_code, additional_price, stock)
                    VALUES (?, ?, ?, ?, ?)
                ");
                
                foreach ($colors as $index => $color) {
                    if (!empty($color)) {
                        $stmt->execute([
                            $product_id,
                            $color,
                            $color_codes[$index] ?? '#000000',
                            floatval($color_prices[$index] ?? 0),
                            intval($color_stocks[$index] ?? 0)
                        ]);
                    }
                }
            }
            
            $pdo->commit();
            
            // Redirect to product detail page
            redirect('products_detail.php?id=' . $product_id);
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}

// If editing, pre-fill form data
if ($is_edit && empty($form_data) && $product) {
    $form_data = [
        'name' => $product['name'],
        'description' => $product['description'],
        'price' => $product['price'],
        'stock' => $product['stock'],
        'category' => $product['category'] ?? '',
        'category_id' => $product['category_id'] ?? 0,
        'weight' => $product['weight'] ?? 0,
        'dimensions' => $product['dimensions'] ?? '',
        'brand' => $product['brand'] ?? '',
        'sku' => $product['sku'] ?? '',
        'image' => null
    ];
}

// Get categories for dropdown
$categories = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM product_categories ORDER BY name");
    $categories = $stmt->fetchAll();
} catch(Exception $e) {
    $categories = [];
}

// Get image path
$image_path = '';
if ($is_edit && !empty($product['image'])) {
    $image_path = '../images/products/' . $product['image'];
    if (!file_exists($image_path)) {
        $image_path = 'https://via.placeholder.com/400x400/6c757d/ffffff?text=No+Image';
    }
} else {
    $image_path = 'https://via.placeholder.com/400x400/6c757d/ffffff?text=Upload+Image';
}

// Default sizes and colors
$defaultSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
$defaultColors = [
    ['Merah', '#dc3545'],
    ['Biru', '#0d6efd'],
    ['Hijau', '#198754'],
    ['Kuning', '#ffc107'],
    ['Hitam', '#212529'],
    ['Putih', '#f8f9fa'],
    ['Abu-abu', '#6c757d'],
    ['Coklat', '#8B4513']
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Admin Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/3.4.0/css/bootstrap-colorpicker.min.css" rel="stylesheet">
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
        
        .form-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        
        .form-card:hover {
            transform: translateY(-2px);
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #dee2e6;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        .image-upload-container {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f8f9fa;
            min-height: 300px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .image-upload-container:hover {
            border-color: var(--primary);
            background: rgba(67, 97, 238, 0.05);
        }
        
        .image-upload-container.dragover {
            border-color: var(--success);
            background: rgba(6, 214, 160, 0.1);
        }
        
        .image-preview {
            max-width: 100%;
            max-height: 250px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .btn-submit {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            color: white;
        }
        
        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-cancel:hover {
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
        
        .error-message {
            color: var(--danger);
            font-size: 14px;
            margin-top: 5px;
        }
        
        .price-input {
            position: relative;
        }
        
        .price-input .input-group-text {
            background: #e9ecef;
            border-radius: 10px 0 0 10px;
            font-weight: 600;
        }
        
        .size-color-table th {
            background: #f8f9fa;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .color-preview {
            width: 24px;
            height: 24px;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            display: inline-block;
            margin-right: 8px;
            vertical-align: middle;
        }
        
        .attribute-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .badge-size {
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: 500;
            background: #e9ecef;
            color: #495057;
        }
        
        .badge-color {
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: 500;
        }
        
        /* Header & Sidebar Styles */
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
            .sidebar {
                min-height: auto;
                height: auto;
                position: static;
            }
            
            .image-upload-container {
                min-height: 200px;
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
                        <h1 class="h3 mb-2"><?php echo $page_title; ?></h1>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                                <li class="breadcrumb-item"><a href="products.php">Products</a></li>
                                <?php if ($is_edit): ?>
                                    <li class="breadcrumb-item"><a href="products_detail.php?id=<?php echo $product_id; ?>">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </a></li>
                                    <li class="breadcrumb-item active">Edit</li>
                                <?php else: ?>
                                    <li class="breadcrumb-item active">Tambah Baru</li>
                                <?php endif; ?>
                            </ol>
                        </nav>
                    </div>
                    <div>
                        <button onclick="history.back()" class="btn btn-cancel">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </button>
                    </div>
                </div>
                
                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <h5 class="alert-heading">Terjadi kesalahan:</h5>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <!-- Product Form -->
                <form method="POST" enctype="multipart/form-data" id="productForm">
                    <!-- Basic Information -->
                    <div class="card form-card mb-4">
                        <div class="card-body">
                            <h5 class="section-title">Informasi Dasar Produk</h5>
                            
                            <div class="row">
                                <!-- Left Column -->
                                <div class="col-lg-8">
                                    <!-- Product Name -->
                                    <div class="mb-4">
                                        <label for="name" class="form-label">Nama Produk *</label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo htmlspecialchars($form_data['name'] ?? ''); ?>" 
                                               placeholder="Contoh: Kaos Polos Premium" required>
                                    </div>
                                    
                                    <!-- Description -->
                                    <div class="mb-4">
                                        <label for="description" class="form-label">Deskripsi Produk *</label>
                                        <textarea class="form-control" id="description" name="description" 
                                                  rows="4" placeholder="Deskripsi detail produk..." 
                                                  required><?php echo htmlspecialchars($form_data['description'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <!-- SKU & Brand -->
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <label for="sku" class="form-label">SKU (Kode Produk)</label>
                                            <input type="text" class="form-control" id="sku" name="sku" 
                                                   value="<?php echo htmlspecialchars($form_data['sku'] ?? ''); ?>" 
                                                   placeholder="PROD-001">
                                        </div>
                                        <div class="col-md-6">
                                            <label for="brand" class="form-label">Merek/Brand</label>
                                            <input type="text" class="form-control" id="brand" name="brand" 
                                                   value="<?php echo htmlspecialchars($form_data['brand'] ?? ''); ?>" 
                                                   placeholder="Nama brand produk">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Right Column: Image Upload -->
                                <div class="col-lg-4">
                                    <div class="image-upload-container mb-4" id="imageUploadContainer">
                                        <input type="file" id="image" name="image" accept="image/*" 
                                               class="d-none" onchange="previewImage(event)">
                                        <div id="imagePreview">
                                            <img src="<?php echo $image_path; ?>" 
                                                 alt="Preview" class="image-preview mb-3" 
                                                 id="previewImage">
                                        </div>
                                        <div id="uploadPlaceholder" 
                                             <?php if ($is_edit && !empty($product['image'])) echo 'style="display: none;"'; ?>>
                                            <i class="bi bi-cloud-upload" style="font-size: 48px; color: #6c757d;"></i>
                                            <p class="mt-3 mb-1">Klik atau drop gambar di sini</p>
                                            <small class="text-muted">JPG, PNG, GIF • Maks 5MB</small>
                                        </div>
                                        <div class="mt-3">
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    onclick="document.getElementById('image').click()">
                                                <i class="bi bi-upload"></i> Pilih Gambar
                                            </button>
                                            <?php if ($is_edit && !empty($product['image'])): ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger ms-2" 
                                                        onclick="removeImage()">
                                                    <i class="bi bi-trash"></i> Hapus
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pricing & Stock -->
                    <div class="card form-card mb-4">
                        <div class="card-body">
                            <h5 class="section-title">Harga & Stok</h5>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <label for="price" class="form-label">Harga Dasar (Rp) *</label>
                                    <div class="price-input">
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" class="form-control" id="price" name="price" 
                                                   value="<?php echo htmlspecialchars($form_data['price'] ?? ''); ?>" 
                                                   min="0" step="1000" placeholder="129000" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label for="stock" class="form-label">Stok Dasar *</label>
                                    <input type="number" class="form-control" id="stock" name="stock" 
                                           value="<?php echo htmlspecialchars($form_data['stock'] ?? '0'); ?>" 
                                           min="0" placeholder="50" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="weight" class="form-label">Berat (gram)</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="weight" name="weight" 
                                               value="<?php echo htmlspecialchars($form_data['weight'] ?? '0'); ?>" 
                                               min="0" step="10" placeholder="200">
                                        <span class="input-group-text">g</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <label for="dimensions" class="form-label">Dimensi (P x L x T)</label>
                                    <input type="text" class="form-control" id="dimensions" name="dimensions" 
                                           value="<?php echo htmlspecialchars($form_data['dimensions'] ?? ''); ?>" 
                                           placeholder="30 x 20 x 5 cm">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Categories -->
                    <div class="card form-card mb-4">
                        <div class="card-body">
                            <h5 class="section-title">Kategori</h5>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="category_id" class="form-label">Pilih Kategori</label>
                                    <select class="form-select" id="category_id" name="category_id">
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                <?php echo (isset($form_data['category_id']) && $form_data['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="category" class="form-label">Atau Buat Kategori Baru</label>
                                    <input type="text" class="form-control" id="category" name="category" 
                                           value="<?php echo htmlspecialchars($form_data['category'] ?? ''); ?>" 
                                           placeholder="Masukkan nama kategori baru">
                                    <small class="text-muted">Jika kategori tidak ada di dropdown, masukkan nama kategori baru</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sizes -->
                    <div class="card form-card mb-4">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="section-title mb-0">Ukuran</h5>
                                <button type="button" class="btn btn-sm btn-primary" onclick="addSizeRow()">
                                    <i class="bi bi-plus"></i> Tambah Ukuran
                                </button>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover size-color-table" id="sizesTable">
                                    <thead>
                                        <tr>
                                            <th width="30%">Nama Ukuran</th>
                                            <th width="25%">Harga Tambahan</th>
                                            <th width="25%">Stok</th>
                                            <th width="20%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="sizesBody">
                                        <?php if ($is_edit && !empty($productSizes)): ?>
                                            <?php foreach ($productSizes as $size): ?>
                                            <tr>
                                                <td>
                                                    <input type="text" class="form-control" name="sizes[]" 
                                                           value="<?php echo htmlspecialchars($size['size_name']); ?>" 
                                                           placeholder="S, M, L, XL">
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <span class="input-group-text">Rp</span>
                                                        <input type="number" class="form-control" name="size_prices[]" 
                                                               value="<?php echo $size['additional_price']; ?>" 
                                                               min="0" step="1000">
                                                    </div>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control" name="size_stocks[]" 
                                                           value="<?php echo $size['stock']; ?>" 
                                                           min="0">
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-danger" onclick="removeSizeRow(this)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <!-- Default empty row -->
                                            <tr>
                                                <td>
                                                    <input type="text" class="form-control" name="sizes[]" 
                                                           placeholder="S, M, L, XL">
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <span class="input-group-text">Rp</span>
                                                        <input type="number" class="form-control" name="size_prices[]" 
                                                               value="0" min="0" step="1000">
                                                    </div>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control" name="size_stocks[]" 
                                                           value="0" min="0">
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-danger" onclick="removeSizeRow(this)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-3">
                                <small class="text-muted">Tips: Kosongkan jika produk tidak memiliki variasi ukuran</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Colors -->
                    <div class="card form-card mb-4">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="section-title mb-0">Warna</h5>
                                <button type="button" class="btn btn-sm btn-primary" onclick="addColorRow()">
                                    <i class="bi bi-plus"></i> Tambah Warna
                                </button>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover size-color-table" id="colorsTable">
                                    <thead>
                                        <tr>
                                            <th width="25%">Nama Warna</th>
                                            <th width="20%">Kode Warna</th>
                                            <th width="25%">Harga Tambahan</th>
                                            <th width="20%">Stok</th>
                                            <th width="10%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="colorsBody">
                                        <?php if ($is_edit && !empty($productColors)): ?>
                                            <?php foreach ($productColors as $color): ?>
                                            <tr>
                                                <td>
                                                    <input type="text" class="form-control" name="colors[]" 
                                                           value="<?php echo htmlspecialchars($color['color_name']); ?>" 
                                                           placeholder="Merah, Biru, Hitam">
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control color-picker" 
                                                               name="color_codes[]" 
                                                               value="<?php echo htmlspecialchars($color['color_code']); ?>">
                                                        <span class="input-group-text color-preview" 
                                                              style="background-color: <?php echo $color['color_code']; ?>">
                                                        </span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <span class="input-group-text">Rp</span>
                                                        <input type="number" class="form-control" name="color_prices[]" 
                                                               value="<?php echo $color['additional_price']; ?>" 
                                                               min="0" step="1000">
                                                    </div>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control" name="color_stocks[]" 
                                                           value="<?php echo $color['stock']; ?>" 
                                                           min="0">
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-danger" onclick="removeColorRow(this)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <!-- Default empty row -->
                                            <tr>
                                                <td>
                                                    <input type="text" class="form-control" name="colors[]" 
                                                           placeholder="Merah, Biru, Hitam">
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control color-picker" 
                                                               name="color_codes[]" value="#000000">
                                                        <span class="input-group-text color-preview" 
                                                              style="background-color: #000000">
                                                        </span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <span class="input-group-text">Rp</span>
                                                        <input type="number" class="form-control" name="color_prices[]" 
                                                               value="0" min="0" step="1000">
                                                    </div>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control" name="color_stocks[]" 
                                                           value="0" min="0">
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-danger" onclick="removeColorRow(this)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-3">
                                <small class="text-muted">Tips: Kosongkan jika produk tidak memiliki variasi warna</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="card form-card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12 d-flex justify-content-between">
                                    <div>
                                        <button type="reset" class="btn btn-cancel me-2">
                                            <i class="bi bi-arrow-clockwise"></i> Reset
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" 
                                                onclick="previewProduct()">
                                            <i class="bi bi-eye"></i> Preview
                                        </button>
                                    </div>
                                    <div>
                                        <button type="submit" class="btn btn-submit">
                                            <?php if ($is_edit): ?>
                                                <i class="bi bi-check-circle"></i> Update Produk
                                            <?php else: ?>
                                                <i class="bi bi-plus-circle"></i> Tambah Produk
                                            <?php endif; ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
                
                <!-- Quick Stats -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="section-title">Statistik Produk</h5>
                                <div class="row text-center">
                                    <div class="col-md-3 mb-3">
                                        <div class="p-3 border rounded">
                                            <h4 class="mb-1">
                                                <?php 
                                                try {
                                                    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
                                                    echo $stmt->fetchColumn();
                                                } catch(Exception $e) {
                                                    echo '0';
                                                }
                                                ?>
                                            </h4>
                                            <small class="text-muted">Total Produk</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <div class="p-3 border rounded">
                                            <h4 class="mb-1">
                                                <?php 
                                                try {
                                                    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE stock < 10");
                                                    echo $stmt->fetchColumn();
                                                } catch(Exception $e) {
                                                    echo '0';
                                                }
                                                ?>
                                            </h4>
                                            <small class="text-muted">Stok Menipis</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <div class="p-3 border rounded">
                                            <h4 class="mb-1">
                                                <?php 
                                                try {
                                                    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE stock = 0");
                                                    echo $stmt->fetchColumn();
                                                } catch(Exception $e) {
                                                    echo '0';
                                                }
                                                ?>
                                            </h4>
                                            <small class="text-muted">Stok Habis</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <div class="p-3 border rounded">
                                            <h4 class="mb-1">
                                                <?php 
                                                try {
                                                    $stmt = $pdo->query("SELECT COUNT(DISTINCT category) FROM products");
                                                    echo $stmt->fetchColumn();
                                                } catch(Exception $e) {
                                                    echo '0';
                                                }
                                                ?>
                                            </h4>
                                            <small class="text-muted">Kategori</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/3.4.0/js/bootstrap-colorpicker.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alert
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.classList.remove('show');
                    setTimeout(() => alert.remove(), 150);
                }, 5000);
            });
            
            // Initialize color pickers
            document.querySelectorAll('.color-picker').forEach(function(input) {
                $(input).colorpicker();
            });
            
            // Drag and drop image upload
            const uploadContainer = document.getElementById('imageUploadContainer');
            const fileInput = document.getElementById('image');
            
            uploadContainer.addEventListener('dragover', function(e) {
                e.preventDefault();
                this.classList.add('dragover');
            });
            
            uploadContainer.addEventListener('dragleave', function(e) {
                this.classList.remove('dragover');
            });
            
            uploadContainer.addEventListener('drop', function(e) {
                e.preventDefault();
                this.classList.remove('dragover');
                
                if (e.dataTransfer.files.length) {
                    fileInput.files = e.dataTransfer.files;
                    previewImage({ target: fileInput });
                }
            });
            
            // Click to upload
            uploadContainer.addEventListener('click', function(e) {
                if (e.target !== fileInput) {
                    fileInput.click();
                }
            });
            
            // Form validation
            const form = document.getElementById('productForm');
            form.addEventListener('submit', function(e) {
                const name = document.getElementById('name').value.trim();
                const price = document.getElementById('price').value;
                const stock = document.getElementById('stock').value;
                const categoryId = document.getElementById('category_id').value;
                const category = document.getElementById('category').value.trim();
                
                if (name.length < 3) {
                    e.preventDefault();
                    alert('Nama produk minimal 3 karakter');
                    return false;
                }
                
                if (price <= 0) {
                    e.preventDefault();
                    alert('Harga harus lebih dari 0');
                    return false;
                }
                
                if (stock < 0) {
                    e.preventDefault();
                    alert('Stok tidak boleh negatif');
                    return false;
                }
                
                if (!categoryId && !category) {
                    e.preventDefault();
                    alert('Pilih kategori atau masukkan kategori baru');
                    return false;
                }
                
                return true;
            });
            
            // Update color previews when color changes
            document.addEventListener('input', function(e) {
                if (e.target.classList.contains('color-picker')) {
                    const preview = e.target.parentNode.querySelector('.color-preview');
                    preview.style.backgroundColor = e.target.value;
                }
            });
        });
        
        // Image preview function
        function previewImage(event) {
            const input = event.target;
            const preview = document.getElementById('previewImage');
            const placeholder = document.getElementById('uploadPlaceholder');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    if (placeholder) placeholder.style.display = 'none';
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Remove image
        function removeImage() {
            const preview = document.getElementById('previewImage');
            const placeholder = document.getElementById('uploadPlaceholder');
            const fileInput = document.getElementById('image');
            
            preview.src = 'https://via.placeholder.com/400x400/6c757d/ffffff?text=Upload+Image';
            if (placeholder) placeholder.style.display = 'block';
            fileInput.value = '';
            
            // Add hidden input to indicate image removal
            if (!document.getElementById('removeImageFlag')) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'remove_image';
                input.id = 'removeImageFlag';
                input.value = '1';
                document.getElementById('productForm').appendChild(input);
            }
        }
        
        // Add new size row
        function addSizeRow() {
            const tbody = document.getElementById('sizesBody');
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>
                    <input type="text" class="form-control" name="sizes[]" placeholder="S, M, L, XL">
                </td>
                <td>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="number" class="form-control" name="size_prices[]" value="0" min="0" step="1000">
                    </div>
                </td>
                <td>
                    <input type="number" class="form-control" name="size_stocks[]" value="0" min="0">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger" onclick="removeSizeRow(this)">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
        }
        
        // Remove size row
        function removeSizeRow(button) {
            const row = button.closest('tr');
            row.remove();
        }
        
        // Add new color row
        function addColorRow() {
            const tbody = document.getElementById('colorsBody');
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>
                    <input type="text" class="form-control" name="colors[]" placeholder="Merah, Biru, Hitam">
                </td>
                <td>
                    <div class="input-group">
                        <input type="text" class="form-control color-picker" name="color_codes[]" value="#000000">
                        <span class="input-group-text color-preview" style="background-color: #000000"></span>
                    </div>
                </td>
                <td>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="number" class="form-control" name="color_prices[]" value="0" min="0" step="1000">
                    </div>
                </td>
                <td>
                    <input type="number" class="form-control" name="color_stocks[]" value="0" min="0">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger" onclick="removeColorRow(this)">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
            
            // Initialize color picker for new row
            $(row.querySelector('.color-picker')).colorpicker();
        }
        
        // Remove color row
        function removeColorRow(button) {
            const row = button.closest('tr');
            row.remove();
        }
        
        // Preview product
        function previewProduct() {
            const name = document.getElementById('name').value;
            const price = document.getElementById('price').value;
            const description = document.getElementById('description').value;
            
            if (!name || !price || !description) {
                alert('Harap isi semua field wajib terlebih dahulu sebelum preview');
                return;
            }
            
            const previewWindow = window.open('', '_blank');
            previewWindow.document.write(`
                <html>
                <head>
                    <title>Preview Produk: ${name}</title>
                    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
                </head>
                <body class="p-4">
                    <div class="container">
                        <h2>Preview Produk</h2>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <img src="${document.getElementById('previewImage').src}" 
                                     class="img-fluid rounded mb-3" alt="${name}">
                            </div>
                            <div class="col-md-6">
                                <h3>${name}</h3>
                                <h4 class="text-primary">Rp ${parseInt(price).toLocaleString('id-ID')}</h4>
                                <p class="text-muted mt-4">${description.replace(/\n/g, '<br>')}</p>
                                <div class="mt-4">
                                    <span class="badge bg-secondary">${document.getElementById('category').value || document.querySelector('#category_id option:selected').textContent}</span>
                                    <span class="badge bg-info ms-2">Stok: ${document.getElementById('stock').value}</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4 alert alert-info">
                            <strong>Catatan:</strong> Ini hanya preview. Produk belum disimpan.
                        </div>
                    </div>
                </body>
                </html>
            `);
        }
        
        // Quick add sizes from default list
        function addDefaultSizes() {
            const defaultSizes = <?php echo json_encode($defaultSizes); ?>;
            defaultSizes.forEach(size => {
                const tbody = document.getElementById('sizesBody');
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>
                        <input type="text" class="form-control" name="sizes[]" value="${size}">
                    </td>
                    <td>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" name="size_prices[]" value="0" min="0" step="1000">
                        </div>
                    </td>
                    <td>
                        <input type="number" class="form-control" name="size_stocks[]" value="0" min="0">
                    </td>
                    <td>
                        <button type="button" class="btn btn-sm btn-danger" onclick="removeSizeRow(this)">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }
        
        // Quick add colors from default list
        function addDefaultColors() {
            const defaultColors = <?php echo json_encode($defaultColors); ?>;
            defaultColors.forEach(color => {
                const tbody = document.getElementById('colorsBody');
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>
                        <input type="text" class="form-control" name="colors[]" value="${color[0]}">
                    </td>
                    <td>
                        <div class="input-group">
                            <input type="text" class="form-control color-picker" name="color_codes[]" value="${color[1]}">
                            <span class="input-group-text color-preview" style="background-color: ${color[1]}"></span>
                        </div>
                    </td>
                    <td>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" name="color_prices[]" value="0" min="0" step="1000">
                        </div>
                    </td>
                    <td>
                        <input type="number" class="form-control" name="color_stocks[]" value="0" min="0">
                    </td>
                    <td>
                        <button type="button" class="btn btn-sm btn-danger" onclick="removeColorRow(this)">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
                
                // Initialize color picker
                $(row.querySelector('.color-picker')).colorpicker();
            });
        }
    </script>
</body>
</html>