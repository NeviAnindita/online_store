<?php
// ===============================
// products.php
// ===============================
require_once 'config.php';

// Helper function untuk cek admin
if (!function_exists('isAdmin')) {
    function isAdmin() {
        return isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
    }
}

// Ambil parameter filter
$search   = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

// Query dasar
$sql = "SELECT * FROM products WHERE 1=1";
$params = [];

// Search
if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Category
if (!empty($category)) {
    $sql .= " AND category = ?";
    $params[] = $category;
}

// Urutkan terbaru
$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Produk | FashionStore</title>
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <style>
    /* ===== VARIABLES CSS - Sama dengan Index dan Product Detail ===== */
    :root {
        --primary: #0056b3;       
        --primary-light: #3a7bd5;  
        --secondary: #343a40;      
        --accent: #ff6b35;         
        --accent-dark: #e55a2b;    
        --dark: #212529;           
        --light: #f8f9fa;          
        --light-bg: #ffffff;       
        --success: #28a745;        
        --warning: #ffc107;        
        --danger: #dc3545;         
        --info: #17a2b8;           
        --gray: #6c757d;           
        --gray-light: #e9ecef;     
        --border-radius: 10px;
        --shadow: 0 4px 12px rgba(0,0,0,0.1);
        --shadow-strong: 0 6px 20px rgba(0,0,0,0.15);
        --transition: all 0.3s ease;
    }

    /* ===== BASE STYLES ===== */
    body {
        margin: 0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #f0f2f5;
        color: var(--dark);
        line-height: 1.6;
    }

    a { 
        text-decoration: none; 
        color: var(--primary);
        transition: var(--transition);
    }

    a:hover {
        color: var(--primary-light);
        text-decoration: underline;
    }

    /* ===== HEADER ===== */
    .header {
        background: var(--light-bg);
        box-shadow: var(--shadow-strong);
        position: sticky;
        top: 0;
        z-index: 1000;
        border-bottom: 3px solid var(--primary);
    }

    .header-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        max-width: 1200px;
        margin: 0 auto;
    }

    .logo {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 24px;
        font-weight: 700;
        color: var(--dark);
        text-decoration: none;
    }

    .logo i {
        font-size: 28px;
        color: var(--accent);
    }

    .logo span {
        background: linear-gradient(90deg, var(--primary), var(--accent));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-weight: 800;
    }

    .nav-menu {
        display: flex;
        gap: 25px;
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .nav-menu a {
        color: var(--dark);
        font-weight: 600;
        padding: 8px 0;
        position: relative;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .nav-menu a:hover {
        color: var(--primary);
        text-decoration: none;
    }

    .nav-menu a::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 0;
        height: 3px;
        background: var(--accent);
        transition: var(--transition);
    }

    .nav-menu a:hover::after {
        width: 100%;
    }

    /* ===== PAGE CONTENT ===== */
    .page-content {
        flex: 1;
        padding: 40px 0;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    /* ===== PAGE HEADER ===== */
    .page-header {
        text-align: center;
        margin-bottom: 40px;
        padding: 40px 20px;
        background: linear-gradient(135deg, var(--light-bg) 0%, var(--light) 100%);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        border-top: 6px solid var(--accent);
        position: relative;
        overflow: hidden;
    }

    .page-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(0,86,179,0.03)"/></svg>');
        background-size: cover;
    }

    .page-header h1 {
        font-size: 2.8rem;
        font-weight: 800;
        margin-bottom: 15px;
        color: var(--dark);
        position: relative;
        display: inline-block;
    }

    .page-header h1::after {
        content: '';
        position: absolute;
        bottom: -15px;
        left: 50%;
        transform: translateX(-50%);
        width: 120px;
        height: 5px;
        background: var(--accent);
        border-radius: 3px;
    }

    .page-header p {
        color: var(--gray);
        font-size: 1.2rem;
        margin-top: 25px;
        position: relative;
    }

    /* ===== FILTER SECTION ===== */
    .filter-section {
        background: var(--light-bg);
        padding: 30px;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-strong);
        margin-bottom: 40px;
        border: 1px solid var(--gray-light);
    }

    .filter-form {
        display: grid;
        grid-template-columns: 2fr 1fr auto;
        gap: 15px;
        align-items: center;
    }

    @media (max-width: 768px) {
        .filter-form {
            grid-template-columns: 1fr;
        }
    }

    .filter-form input,
    .filter-form select {
        padding: 14px 18px;
        border-radius: var(--border-radius);
        border: 2px solid var(--gray-light);
        font-size: 1rem;
        background: var(--light);
        transition: var(--transition);
    }

    .filter-form input:focus,
    .filter-form select:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(0, 86, 179, 0.1);
        background: var(--light-bg);
    }

    .filter-form button {
        padding: 14px 34px;
        background: linear-gradient(135deg, var(--primary), var(--primary-light));
        color: white;
        border: none;
        border-radius: var(--border-radius);
        cursor: pointer;
        font-weight: 700;
        font-size: 1rem;
        transition: var(--transition);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        white-space: nowrap;
    }

    .filter-form button:hover {
        background: linear-gradient(135deg, var(--primary-light), var(--primary));
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 86, 179, 0.3);
    }

    /* ===== PRODUCTS GRID ===== */
    .products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 30px;
        margin-bottom: 50px;
    }

    .product-card {
        background: var(--light-bg);
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: var(--shadow);
        transition: var(--transition);
        border: 1px solid var(--gray-light);
        display: flex;
        flex-direction: column;
    }

    .product-card:hover {
        transform: translateY(-10px);
        box-shadow: var(--shadow-strong);
        border-color: var(--primary);
    }

    .product-image {
        height: 220px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 3rem;
        overflow: hidden;
        position: relative;
    }

    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .product-card:hover .product-image img {
        transform: scale(1.1);
    }

    .product-badge {
        position: absolute;
        top: 15px;
        left: 15px;
        background: linear-gradient(135deg, var(--accent), var(--accent-dark));
        color: white;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 700;
        z-index: 1;
    }

    .product-info {
        padding: 25px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .product-title {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 12px;
        line-height: 1.3;
        min-height: 60px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .product-price {
        color: var(--primary);
        font-size: 1.5rem;
        font-weight: 800;
        margin-bottom: 15px;
        background: linear-gradient(135deg, var(--primary), var(--primary-light));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .product-description {
        color: var(--gray);
        font-size: 0.95rem;
        margin-bottom: 15px;
        line-height: 1.6;
        flex: 1;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .product-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding: 10px 0;
        border-top: 1px solid var(--gray-light);
        border-bottom: 1px solid var(--gray-light);
    }

    .product-category {
        font-size: 0.9rem;
        color: var(--gray);
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .product-stock {
        font-size: 0.9rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .stock-in {
        color: var(--success);
    }

    .stock-out {
        color: var(--danger);
    }

    .product-actions {
        display: flex;
        gap: 12px;
        margin-top: auto;
    }

    /* ===== BUTTON STYLES ===== */
    .btn {
        padding: 12px 20px;
        border-radius: var(--border-radius);
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 14px;
        text-decoration: none;
    }

    .btn-outline {
        background: transparent;
        border: 2px solid var(--primary);
        color: var(--primary);
        flex: 1;
    }

    .btn-outline:hover {
        background: var(--primary);
        color: white;
        text-decoration: none;
        transform: translateY(-2px);
    }

    .btn-cart {
        background: linear-gradient(135deg, var(--primary), var(--primary-light));
        color: white;
        border: 2px solid var(--primary);
        flex: 1;
    }

    .btn-cart:hover {
        background: linear-gradient(135deg, var(--primary-light), var(--primary));
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(0, 86, 179, 0.3);
        color: white;
        text-decoration: none;
    }

    .btn-buy {
        background: linear-gradient(135deg, var(--accent), var(--accent-dark));
        color: white;
        border: 2px solid var(--accent);
        flex: 1;
    }

    .btn-buy:hover {
        background: linear-gradient(135deg, var(--accent-dark), var(--accent));
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(255, 107, 53, 0.3);
        color: white;
        text-decoration: none;
    }

    /* Tombol habis/disabled */
    .btn-buy:disabled {
        background: var(--gray);
        border-color: var(--gray);
        cursor: not-allowed;
        opacity: 0.7;
        transform: none;
    }

    .btn-buy:disabled:hover {
        background: var(--gray);
        border-color: var(--gray);
        box-shadow: none;
        transform: none;
    }

    /* ===== EMPTY STATE ===== */
    .empty-state {
        grid-column: 1 / -1;
        background: var(--light-bg);
        padding: 60px 40px;
        text-align: center;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        border: 2px solid var(--gray-light);
        margin: 40px 0;
    }

    .empty-icon {
        font-size: 4rem;
        color: var(--primary);
        margin-bottom: 20px;
        opacity: 0.7;
    }

    .empty-state h2 {
        color: var(--dark);
        margin-bottom: 15px;
        font-size: 2rem;
    }

    .empty-state p {
        color: var(--gray);
        font-size: 1.1rem;
        margin-bottom: 30px;
        max-width: 500px;
        margin-left: auto;
        margin-right: auto;
        line-height: 1.6;
    }

    /* ===== FOOTER ===== */
    .footer {
        background: #0a2540;
        color: #fff;
        padding: 60px 0 25px;
        margin-top: auto;
        border-top: 5px solid var(--accent);
    }

    .footer-container {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 50px;
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    .footer-brand h2 {
        color: white;
        font-size: 28px;
        font-weight: 800;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .footer-brand h2 i {
        color: var(--accent);
        font-size: 32px;
    }

    .footer-bottom {
        grid-column: 1 / -1;
        text-align: center;
        padding-top: 30px;
        margin-top: 30px;
        border-top: 2px solid rgba(255, 255, 255, 0.15);
        color: #a0a6ad;
        font-size: 15px;
    }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 992px) {
        .header-container {
            flex-direction: column;
            gap: 20px;
            padding: 20px;
        }
        
        .nav-menu {
            gap: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .page-header h1 {
            font-size: 2.3rem;
        }
        
        .footer-container {
            grid-template-columns: repeat(2, 1fr);
            gap: 40px;
        }
    }

    @media (max-width: 768px) {
        .page-header {
            padding: 30px 15px;
        }
        
        .page-header h1 {
            font-size: 2rem;
        }
        
        .filter-form {
            flex-direction: column;
        }
        
        .filter-form input,
        .filter-form select,
        .filter-form button {
            width: 100%;
        }
        
        .products-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .nav-menu {
            flex-direction: column;
            text-align: center;
            gap: 15px;
            width: 100%;
        }
        
        .footer-container {
            grid-template-columns: 1fr;
            gap: 35px;
        }
        
        .product-actions {
            flex-direction: column;
        }
    }

    @media (max-width: 576px) {
        .container {
            padding: 0 15px;
        }
        
        .page-header h1 {
            font-size: 1.8rem;
        }
        
        .products-grid {
            grid-template-columns: 1fr;
            gap: 25px;
        }
        
        .product-card {
            margin: 0 10px;
        }
        
        .product-actions {
            flex-direction: column;
        }
        
        .btn {
            width: 100%;
        }
        
        .product-image {
            height: 200px;
        }
    }

    /* ===== UTILITY CLASSES ===== */
    .text-center { text-align: center; }
    .text-primary { color: var(--primary); }
    .text-success { color: var(--success); }
    .text-danger { color: var(--danger); }
    .text-accent { color: var(--accent); }
    .mt-20 { margin-top: 20px; }
    .mt-30 { margin-top: 30px; }
    .mt-40 { margin-top: 40px; }
    .mb-20 { margin-bottom: 20px; }
    .mb-30 { margin-bottom: 30px; }
    .mb-40 { margin-bottom: 40px; }
    .rounded { border-radius: var(--border-radius); }
    .shadow { box-shadow: var(--shadow); }
    </style>
</head>
<body>
    <!-- HEADER -->
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="bi bi-shop"></i>
                <span>FashionStore</span>
            </a>
            
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.php"><i class="bi bi-house"></i> Beranda</a></li>
                    <li><a href="products.php" class="active"><i class="bi bi-tags"></i> Produk</a></li>
                    <li><a href="cart.php"><i class="bi bi-cart"></i> Keranjang</a></li>
                    <li><a href="orders.php"><i class="bi bi-cart-check"></i> Order Saya</a></li>
                    <?php if (isAdmin()): ?>
                        <li><a href="admin/products.php"><i class="bi bi-gear"></i> Admin</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="page-content">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header">
                <h1>Koleksi Produk Kami</h1>
                <p>Temukan fashion terbaik dengan kualitas premium dan harga terjangkau</p>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <input type="text" 
                           name="search" 
                           placeholder="Cari produk..." 
                           value="<?= htmlspecialchars($search) ?>"
                           aria-label="Cari produk">
                    
                    <select name="category" aria-label="Filter kategori">
                        <option value="">Semua Kategori</option>
                        <option value="kaos" <?= $category == 'kaos' ? 'selected' : '' ?>>Kaos</option>
                        <option value="kemeja" <?= $category == 'kemeja' ? 'selected' : '' ?>>Kemeja</option>
                        <option value="jaket" <?= $category == 'jaket' ? 'selected' : '' ?>>Jaket</option>
                        <option value="gaun" <?= $category == 'gaun' ? 'selected' : '' ?>>Gaun</option>
                        <option value="vest" <?= $category == 'vest' ? 'selected' : '' ?>>Vest</option>
                        <option value="cardigan" <?= $category == 'cardigan' ? 'selected' : '' ?>>Cardigan</option>
                        <option value="blouse" <?= $category == 'blouse' ? 'selected' : '' ?>>Blouse</option>
                    </select>
                    
                    <button type="submit">
                        <i class="bi bi-search"></i> Cari Produk
                    </button>
                </form>
            </div>

            <!-- Products Grid -->
            <div class="products-grid">
                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="bi bi-search"></i>
                        </div>
                        <h2>Produk Tidak Ditemukan</h2>
                        <p>Maaf, tidak ada produk yang sesuai dengan pencarian Anda. Silakan coba kata kunci lain atau lihat semua produk.</p>
                        <a href="products.php" class="btn btn-buy" style="display: inline-flex; width: auto;">
                            <i class="bi bi-arrow-left"></i> Lihat Semua Produk
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $product): 
                        // Bersihkan path gambar
                        $image_filename = $product['image'];
                        $image_filename = preg_replace('/^uploads\//', '', $image_filename);
                        $image_filename = preg_replace('/^uploads\\\\/', '', $image_filename);
                        $image_path = 'uploads/' . $image_filename;
                    ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if (!empty($image_filename) && file_exists($image_path)): ?>
                                    <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <i class="bi bi-tshirt"></i>
                                <?php endif; ?>
                                
                                <?php if (isset($product['old_price']) && $product['old_price'] > $product['price']): ?>
                                    <div class="product-badge">
                                        Sale
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-info">
                                <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                                
                                <div class="product-price">
                                    Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                    <?php if (isset($product['old_price']) && $product['old_price'] > $product['price']): ?>
                                        <small style="display: block; font-size: 0.9rem; color: var(--gray); text-decoration: line-through;">
                                            Rp <?php echo number_format($product['old_price'], 0, ',', '.'); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                                
                                <p class="product-description">
                                    <?php echo htmlspecialchars(substr($product['description'], 0, 120)); ?>...
                                </p>
                                
                                <div class="product-meta">
                                    <div class="product-category">
                                        <i class="bi bi-tag"></i>
                                        <?php echo ucfirst($product['category']); ?>
                                    </div>
                                    <div class="product-stock <?php echo $product['stock'] > 0 ? 'stock-in' : 'stock-out'; ?>">
                                        <i class="bi <?php echo $product['stock'] > 0 ? 'bi-check-circle' : 'bi-x-circle'; ?>"></i>
                                        <?php echo $product['stock'] > 0 ? $product['stock'] . ' pcs' : 'Habis'; ?>
                                    </div>
                                </div>
                                
                                <div class="product-actions">
                                    <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn btn-outline">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                    <?php if ($product['stock'] > 0): ?>
                                        <?php if (isLoggedIn()): ?>
                                            <a href="checkout.php?product_id=<?php echo $product['id']; ?>" class="btn btn-buy">
                                                <i class="bi bi-lightning"></i> Beli
                                            </a>
                                        <?php else: ?>
                                            <a href="login.php?redirect=checkout.php?product_id=<?php echo $product['id']; ?>" class="btn btn-buy">
                                                <i class="bi bi-lightning"></i> Beli
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button class="btn btn-buy" disabled>
                                            <i class="bi bi-x-circle"></i> Habis
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-container">
            <!-- Brand Section -->
            <div class="footer-section footer-brand">
                <h2><i class="bi bi-shop"></i> FashionStore</h2>
                <p>Toko baju online terpercaya dengan kualitas terbaik. Kami menyediakan berbagai pilihan fashion terkini dengan harga terjangkau.</p>
            </div>
            
            <!-- Footer Bottom -->
            <div class="footer-bottom">
                <div class="copyright">
                    <span>&copy; <?php echo date('Y'); ?> FashionStore. All rights reserved.</span>
                    <span>•</span>
                    <span>Made with <i class="bi bi-heart-fill" style="color: var(--accent);"></i> for fashion lovers</span>
                </div>
                <p style="font-size: 14px; margin-top: 10px; color: #a0a6ad;">
                    <i class="bi bi-shield-check"></i> Belanja aman dan nyaman di FashionStore
                </p>
            </div>
        </div>
    </footer>

    <script>
    // Simple script for buy now functionality
    document.addEventListener('DOMContentLoaded', function() {
        // Buy now buttons
        const buyNowButtons = document.querySelectorAll('.btn-buy[href*="checkout.php"]');
        
        buyNowButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                if (this.hasAttribute('disabled')) {
                    e.preventDefault();
                    return;
                }
                
                const productCard = this.closest('.product-card');
                const productTitle = productCard.querySelector('.product-title').textContent;
                const productPrice = productCard.querySelector('.product-price').textContent.split('\n')[0];
                
                // Show notification
                showNotification(`⚡ Langsung membeli: ${productTitle}`, 'info');
            });
        });
        
        // Notification function
        function showNotification(message, type = 'info') {
            // Remove existing notifications
            const existing = document.querySelectorAll('.custom-notification');
            existing.forEach(notif => notif.remove());
            
            // Create notification
            const notification = document.createElement('div');
            notification.className = 'custom-notification';
            
            const colors = {
                success: 'var(--success)',
                info: 'var(--info)',
                warning: 'var(--warning)'
            };
            
            notification.innerHTML = `
                <div style="background: ${colors[type] || 'var(--info)'}; color: white; padding: 12px 20px; border-radius: var(--border-radius); 
                     box-shadow: var(--shadow-strong); display: flex; align-items: center; gap: 10px; font-size: 0.9rem;">
                    ${message}
                </div>
            `;
            
            // Style notification
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                animation: slideIn 0.3s ease;
                max-width: 350px;
            `;
            
            // Add to body
            document.body.appendChild(notification);
            
            // Remove after 2 seconds
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, 2000);
            
            // Add animation styles
            if (!document.querySelector('#notification-styles')) {
                const style = document.createElement('style');
                style.id = 'notification-styles';
                style.textContent = `
                    @keyframes slideIn {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                    @keyframes slideOut {
                        from { transform: translateX(0); opacity: 1; }
                        to { transform: translateX(100%); opacity: 0; }
                    }
                `;
                document.head.appendChild(style);
            }
        }
    });
    </script>
</body>
</html>