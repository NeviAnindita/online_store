<?php
// File: product-detail.php
require_once 'config.php';

if (!isset($_GET['id'])) {
    redirect('products.php');
}

$product_id = $_GET['id'];

// Ambil data produk
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['message'] = "Produk tidak ditemukan";
    $_SESSION['message_type'] = 'error';
    redirect('products.php');
}

// Bersihkan path gambar
$image_filename = $product['image'];
$image_filename = preg_replace('/^uploads\//', '', $image_filename);
$image_filename = preg_replace('/^uploads\\\\/', '', $image_filename);
$image_path = 'uploads/' . $image_filename;

// Ambil produk terkait
$related_stmt = $pdo->prepare("
    SELECT * FROM products 
    WHERE category = ? AND id != ? 
    ORDER BY RAND() 
    LIMIT 4
");
$related_stmt->execute([$product['category'], $product['id']]);
$related_products = $related_stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <!-- Breadcrumb Navigation -->
        <div class="breadcrumb-container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php"><i class="bi bi-house"></i> Beranda</a></li>
                    <li class="breadcrumb-item"><a href="products.php">Produk</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
                </ol>
            </nav>
        </div>

        <!-- Main Product Detail -->
        <main class="product-detail-wrapper">
            <div class="product-detail-grid">
                <!-- Product Images Section -->
                <div class="product-images-section">
                    <div class="main-image-container">
                        <div class="main-image-frame">
                            <?php if (!empty($image_filename) && file_exists($image_path)): ?>
                                <img src="<?php echo $image_path; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     class="main-product-image">
                            <?php else: ?>
                                <div class="image-placeholder">
                                    <i class="bi bi-image"></i>
                                    <span>Gambar tidak tersedia</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Product Information Section -->
                <div class="product-info-section">
                    <!-- Product Header -->
                    <div class="product-header-card">
                        <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                        
                        <div class="product-price-section">
                            <div class="price-container">
                                <span class="current-price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                                <?php if (isset($product['old_price']) && $product['old_price'] > 0): ?>
                                    <span class="original-price">Rp <?php echo number_format($product['old_price'], 0, ',', '.'); ?></span>
                                    <span class="discount-tag">
                                        Hemat <?php echo round((($product['old_price'] - $product['price']) / $product['old_price']) * 100); ?>%
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="stock-badge <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                                <i class="bi <?php echo $product['stock'] > 0 ? 'bi-check-circle' : 'bi-x-circle'; ?>"></i>
                                <span><?php echo $product['stock'] > 0 ? 'Stok Tersedia' : 'Stok Habis'; ?></span>
                                <?php if ($product['stock'] > 0): ?>
                                    <span class="stock-quantity"><?php echo $product['stock']; ?> unit</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Product Specifications -->
                    <div class="specifications-card">
                        <h3 class="section-title">
                            <i class="bi bi-list-check"></i> Informasi Produk
                        </h3>
                        <div class="specs-grid">
                            <div class="spec-item">
                                <div class="spec-label">
                                    <i class="bi bi-tag"></i> Kategori
                                </div>
                                <div class="spec-value">
                                    <span class="category-tag"><?php echo ucfirst($product['category']); ?></span>
                                </div>
                            </div>
                            
                            <div class="spec-item">
                                <div class="spec-label">
                                    <i class="bi bi-rulers"></i> Ukuran
                                </div>
                                <div class="spec-value">
                                    <div class="size-options">
                                        <?php 
                                        $sizes = explode(',', $product['size']);
                                        foreach ($sizes as $size): 
                                            $size = trim($size);
                                            if (!empty($size)):
                                        ?>
                                            <span class="size-option"><?php echo $size; ?></span>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="spec-item">
                                <div class="spec-label">
                                    <i class="bi bi-palette"></i> Warna
                                </div>
                                <div class="spec-value">
                                    <div class="color-display">
                                        <span class="color-sample" style="background-color: <?php echo htmlspecialchars($product['color']); ?>"></span>
                                        <span class="color-name"><?php echo ucfirst($product['color']); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Product Description -->
                    <div class="description-card">
                        <h3 class="section-title">
                            <i class="bi bi-card-text"></i> Deskripsi Produk
                        </h3>
                        <div class="description-content">
                            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                        </div>
                    </div>

                    <!-- Action Section -->
                    <div class="action-card">
                        <?php if ($product['stock'] > 0): ?>
                            <form method="POST" action="cart.php" class="cart-action-form">
                                <div class="quantity-section">
                                    <label class="quantity-label">Jumlah:</label>
                                    <div class="quantity-control">
                                        <button type="button" class="qty-btn qty-minus" onclick="adjustQuantity(-1)">
                                            <i class="bi bi-dash"></i>
                                        </button>
                                        <input type="number" 
                                               id="productQuantity"
                                               name="quantity"
                                               value="1"
                                               min="1"
                                               max="<?php echo $product['stock']; ?>"
                                               class="quantity-input"
                                               readonly>
                                        <button type="button" class="qty-btn qty-plus" onclick="adjustQuantity(1)">
                                            <i class="bi bi-plus"></i>
                                        </button>
                                    </div>
                                    <span class="stock-indicator">Tersedia: <strong><?php echo $product['stock']; ?></strong> unit</span>
                                </div>
                                
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                
                                <div class="action-buttons">
                                    <?php if (isLoggedIn()): ?>
                                        <button type="submit" name="add_to_cart" class="btn-action btn-cart">
                                            <i class="bi bi-cart-plus"></i>
                                            <span>Tambah ke Keranjang</span>
                                        </button>
                                        <a href="checkout.php?product_id=<?php echo $product['id']; ?>&quantity=1" 
                                           class="btn-action btn-buy">
                                            <i class="bi bi-lightning"></i>
                                            <span>Beli Sekarang</span>
                                        </a>
                                    <?php else: ?>
                                        <a href="login.php?redirect=product-detail.php?id=<?php echo $product['id']; ?>" 
                                           class="btn-action btn-cart">
                                            <i class="bi bi-cart-plus"></i>
                                            <span>Tambah ke Keranjang</span>
                                        </a>
                                        <a href="login.php?redirect=checkout.php?product_id=<?php echo $product['id']; ?>" 
                                           class="btn-action btn-buy">
                                            <i class="bi bi-lightning"></i>
                                            <span>Beli Sekarang</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="stock-alert">
                                <div class="alert-content">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    <div>
                                        <h4>Stok Habis</h4>
                                        <p>Maaf, produk ini sedang tidak tersedia. Silakan cek produk serupa lainnya.</p>
                                    </div>
                                </div>
                                <a href="products.php?category=<?php echo urlencode($product['category']); ?>" class="btn-action btn-alternative">
                                    <i class="bi bi-arrow-right"></i>
                                    <span>Lihat Produk Lainnya</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Back Navigation -->
            <div class="back-navigation">
                <a href="products.php" class="btn-back">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali ke Katalog Produk</span>
                </a>
            </div>

            <!-- Related Products -->
            <?php if (!empty($related_products)): ?>
            <section class="related-products-section">
                <div class="section-header">
                    <h2><i class="bi bi-grid-3x3-gap"></i> Produk Terkait</h2>
                    <p class="section-subtitle">Anda mungkin juga menyukai produk ini</p>
                </div>
                
                <div class="related-grid">
                    <?php foreach ($related_products as $related): 
                        $related_image = 'uploads/' . preg_replace('/^uploads\//', '', $related['image']);
                    ?>
                    <div class="related-card">
                        <div class="related-image-container">
                            <?php if (!empty($related['image']) && file_exists($related_image)): ?>
                                <img src="<?php echo $related_image; ?>" 
                                     alt="<?php echo htmlspecialchars($related['name']); ?>"
                                     class="related-image">
                            <?php else: ?>
                                <div class="related-image-placeholder">
                                    <i class="bi bi-tshirt"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="related-info">
                            <h3 class="related-title">
                                <a href="product-detail.php?id=<?php echo $related['id']; ?>">
                                    <?php echo htmlspecialchars($related['name']); ?>
                                </a>
                            </h3>
                            
                            <div class="related-price">Rp <?php echo number_format($related['price'], 0, ',', '.'); ?></div>
                            
                            <div class="related-meta">
                                <span class="related-category">
                                    <i class="bi bi-tag"></i> <?php echo ucfirst($related['category']); ?>
                                </span>
                                <span class="related-stock <?php echo $related['stock'] > 0 ? 'text-success' : 'text-danger'; ?>">
                                    <i class="bi <?php echo $related['stock'] > 0 ? 'bi-check-circle' : 'bi-x-circle'; ?>"></i>
                                    <?php echo $related['stock'] > 0 ? 'Tersedia' : 'Habis'; ?>
                                </span>
                            </div>
                            
                            <div class="related-actions">
                                <a href="product-detail.php?id=<?php echo $related['id']; ?>" class="btn-outline btn-sm">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                                <?php if ($related['stock'] > 0): ?>
                                    <a href="cart.php?add=<?php echo $related['id']; ?>" class="btn-primary btn-sm">
                                        <i class="bi bi-cart-plus"></i> Beli
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </main>
    </div>
</div>

<style>
/* ===== VARIABLES ===== */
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
    --border-radius: 12px;
    --shadow: 0 4px 12px rgba(0,0,0,0.1);
    --shadow-md: 0 6px 20px rgba(0,0,0,0.15);
    --shadow-lg: 0 10px 30px rgba(0,0,0,0.2);
    --transition: all 0.3s ease;
}

/* ===== BASE LAYOUT ===== */
.page-content {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 30px 0 60px;
    min-height: 100vh;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* ===== BREADCRUMB ===== */
.breadcrumb-container {
    margin-bottom: 25px;
}

.breadcrumb {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 10px;
    flex-wrap: wrap;
    background: var(--light-bg);
    padding: 12px 18px;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--gray-light);
}

.breadcrumb-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--gray);
    font-size: 0.9rem;
}

.breadcrumb-item a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 500;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 6px;
}

.breadcrumb-item a:hover {
    color: var(--accent);
    text-decoration: underline;
}

.breadcrumb-item::after {
    content: '/';
    color: var(--gray-light);
    margin-left: 10px;
}

.breadcrumb-item:last-child::after {
    content: none;
}

.breadcrumb-item.active {
    color: var(--dark);
    font-weight: 600;
}

/* ===== MAIN PRODUCT GRID ===== */
.product-detail-grid {
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 40px;
    margin-bottom: 40px;
}

@media (max-width: 992px) {
    .product-detail-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }
}

/* ===== IMAGES SECTION ===== */
.product-images-section {
    position: sticky;
    top: 20px;
    align-self: start;
}

.main-image-container {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--shadow-md);
    border: 1px solid var(--gray-light);
    transition: var(--transition);
}

.main-image-container:hover {
    box-shadow: var(--shadow-lg);
    transform: translateY(-2px);
}

.main-image-frame {
    aspect-ratio: 1/1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 30px;
    background: linear-gradient(135deg, var(--light) 0%, var(--gray-light) 100%);
}

.main-product-image {
    width: 100%;
    height: 100%;
    object-fit: contain;
    max-height: 500px;
    transition: transform 0.5s ease;
}

.image-placeholder {
    text-align: center;
    color: var(--gray);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 15px;
}

.image-placeholder i {
    font-size: 64px;
    color: var(--gray-light);
}

.image-placeholder span {
    font-size: 1.1rem;
    font-weight: 500;
}

/* ===== PRODUCT INFO SECTION ===== */
.product-info-section {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

/* Product Header Card */
.product-header-card {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    padding: 30px;
    box-shadow: var(--shadow-md);
    border-left: 4px solid var(--primary);
}

.product-title {
    color: var(--dark);
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 20px;
    line-height: 1.3;
}

.product-price-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding-top: 15px;
    border-top: 1px solid var(--gray-light);
}

.price-container {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.current-price {
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--primary);
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.original-price {
    font-size: 1.4rem;
    color: var(--gray);
    text-decoration: line-through;
}

.discount-tag {
    background: linear-gradient(135deg, var(--accent), var(--accent-dark));
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 700;
}

.stock-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
}

.stock-badge.in-stock {
    background: rgba(40, 167, 69, 0.1);
    color: var(--success);
    border: 2px solid var(--success);
}

.stock-badge.out-of-stock {
    background: rgba(220, 53, 69, 0.1);
    color: var(--danger);
    border: 2px solid var(--danger);
}

.stock-quantity {
    font-weight: 500;
    color: var(--gray);
}

/* Specifications Card */
.specifications-card {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    padding: 25px;
    box-shadow: var(--shadow-md);
    border: 1px solid var(--gray-light);
}

.section-title {
    color: var(--dark);
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.specs-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

@media (max-width: 576px) {
    .specs-grid {
        grid-template-columns: 1fr;
    }
}

.spec-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px;
    background: var(--light);
    border-radius: var(--border-radius);
    transition: var(--transition);
}

.spec-item:hover {
    background: rgba(0, 86, 179, 0.05);
    transform: translateX(5px);
}

.spec-label {
    color: var(--dark);
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 100px;
}

.spec-value {
    color: var(--secondary);
    font-weight: 500;
}

.category-tag {
    background: var(--primary);
    color: white;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
}

.size-options {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.size-option {
    background: var(--light-bg);
    border: 2px solid var(--gray-light);
    color: var(--dark);
    padding: 4px 12px;
    border-radius: 4px;
    font-size: 0.9rem;
    font-weight: 600;
    transition: var(--transition);
}

.size-option:hover {
    border-color: var(--primary);
    background: var(--primary);
    color: white;
}

.color-display {
    display: flex;
    align-items: center;
    gap: 10px;
}

.color-sample {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    border: 2px solid var(--gray-light);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.color-name {
    font-weight: 500;
}

/* Description Card */
.description-card {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    padding: 25px;
    box-shadow: var(--shadow-md);
    border-top: 4px solid var(--accent);
}

.description-content {
    color: var(--secondary);
    line-height: 1.7;
    font-size: 1rem;
    padding: 15px;
    background: var(--light);
    border-radius: var(--border-radius);
    border-left: 3px solid var(--primary);
}

/* Action Card */
.action-card {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    padding: 30px;
    box-shadow: var(--shadow-lg);
    border: 2px solid var(--gray-light);
}

.quantity-section {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 25px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--gray-light);
    flex-wrap: wrap;
}

.quantity-label {
    color: var(--dark);
    font-weight: 600;
    font-size: 1.1rem;
    min-width: 80px;
}

.quantity-control {
    display: flex;
    align-items: center;
    gap: 5px;
}

.qty-btn {
    width: 45px;
    height: 45px;
    background: var(--light-bg);
    border: 2px solid var(--gray-light);
    color: var(--dark);
    border-radius: var(--border-radius);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 1.2rem;
    transition: var(--transition);
}

.qty-btn:hover {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

.qty-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.quantity-input {
    width: 80px;
    height: 45px;
    text-align: center;
    border: 2px solid var(--gray-light);
    border-radius: var(--border-radius);
    font-size: 1.2rem;
    font-weight: 700;
    background: var(--light);
    color: var(--dark);
}

.stock-indicator {
    color: var(--gray);
    font-size: 0.9rem;
}

.stock-indicator strong {
    color: var(--success);
}

.action-buttons {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

@media (max-width: 576px) {
    .action-buttons {
        grid-template-columns: 1fr;
    }
}

.btn-action {
    padding: 16px 20px;
    border-radius: var(--border-radius);
    font-weight: 700;
    font-size: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: var(--transition);
    border: none;
    cursor: pointer;
    text-decoration: none;
}

.btn-cart {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: white;
    border: 2px solid var(--primary);
}

.btn-cart:hover {
    background: linear-gradient(135deg, var(--primary-light), var(--primary));
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(0, 86, 179, 0.3);
}

.btn-buy {
    background: linear-gradient(135deg, var(--accent), var(--accent-dark));
    color: white;
    border: 2px solid var(--accent);
}

.btn-buy:hover {
    background: linear-gradient(135deg, var(--accent-dark), var(--accent));
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(255, 107, 53, 0.3);
}

.stock-alert {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    border: 2px solid var(--danger);
    border-radius: var(--border-radius);
    padding: 20px;
    text-align: center;
}

.alert-content {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    margin-bottom: 20px;
}

.alert-content i {
    font-size: 28px;
    color: var(--danger);
}

.alert-content h4 {
    color: #721c24;
    margin-bottom: 5px;
    font-size: 1.1rem;
}

.alert-content p {
    color: #721c24;
    font-size: 0.9rem;
    line-height: 1.5;
}

.btn-alternative {
    background: var(--danger);
    color: white;
    padding: 12px 20px;
    border-radius: var(--border-radius);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: var(--transition);
}

.btn-alternative:hover {
    background: #c82333;
    transform: translateY(-2px);
    color: white;
}

/* Back Navigation */
.back-navigation {
    margin: 40px 0 50px;
    text-align: center;
}

.btn-back {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
    padding: 12px 24px;
    background: var(--light-bg);
    border-radius: var(--border-radius);
    border: 2px solid var(--gray-light);
    transition: var(--transition);
}

.btn-back:hover {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
    transform: translateX(-5px);
}

/* Related Products */
.related-products-section {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    padding: 35px;
    box-shadow: var(--shadow-md);
    border: 1px solid var(--gray-light);
}

.section-header {
    text-align: center;
    margin-bottom: 35px;
}

.section-header h2 {
    color: var(--dark);
    font-size: 1.7rem;
    font-weight: 700;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.section-subtitle {
    color: var(--gray);
    font-size: 1rem;
}

.related-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 25px;
}

.related-card {
    background: var(--light);
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: var(--transition);
    border: 1px solid var(--gray-light);
}

.related-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary);
}

.related-image-container {
    height: 180px;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.related-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.related-card:hover .related-image {
    transform: scale(1.05);
}

.related-image-placeholder {
    color: white;
    font-size: 2.5rem;
}

.related-info {
    padding: 20px;
}

.related-title {
    margin-bottom: 10px;
}

.related-title a {
    color: var(--dark);
    text-decoration: none;
    font-size: 1.1rem;
    font-weight: 700;
    line-height: 1.4;
    transition: var(--transition);
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.related-title a:hover {
    color: var(--primary);
}

.related-price {
    color: var(--primary);
    font-size: 1.3rem;
    font-weight: 800;
    margin-bottom: 10px;
}

.related-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    font-size: 0.85rem;
    color: var(--gray);
}

.related-actions {
    display: flex;
    gap: 10px;
}

.btn-sm {
    padding: 8px 16px;
    font-size: 0.85rem;
}

.btn-outline {
    background: transparent;
    border: 2px solid var(--primary);
    color: var(--primary);
}

.btn-outline:hover {
    background: var(--primary);
    color: white;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: white;
    border: 2px solid var(--primary);
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--primary-light), var(--primary));
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .container {
        padding: 0 15px;
    }
    
    .product-detail-grid {
        gap: 25px;
    }
    
    .product-header-card,
    .specifications-card,
    .description-card,
    .action-card {
        padding: 20px;
    }
    
    .product-title {
        font-size: 1.6rem;
    }
    
    .current-price {
        font-size: 1.8rem;
    }
    
    .related-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }
}

@media (max-width: 576px) {
    .product-detail-grid {
        gap: 20px;
    }
    
    .product-title {
        font-size: 1.4rem;
    }
    
    .current-price {
        font-size: 1.6rem;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .related-grid {
        grid-template-columns: 1fr;
    }
    
    .quantity-section {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .product-price-section {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
}
</style>

<script>
// Quantity Control
let currentQuantity = 1;
const maxQuantity = <?php echo $product['stock']; ?>;

function adjustQuantity(change) {
    const newQuantity = currentQuantity + change;
    if (newQuantity >= 1 && newQuantity <= maxQuantity) {
        currentQuantity = newQuantity;
        document.getElementById('productQuantity').value = currentQuantity;
        updateQuantityButtons();
    } else if (newQuantity > maxQuantity) {
        showNotification('Stok maksimal tercapai', 'warning');
    }
}

function updateQuantityButtons() {
    const minusBtn = document.querySelector('.qty-minus');
    const plusBtn = document.querySelector('.qty-plus');
    
    if (minusBtn) minusBtn.disabled = currentQuantity <= 1;
    if (plusBtn) plusBtn.disabled = currentQuantity >= maxQuantity;
}

// Notification System
function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existing = document.querySelectorAll('.notification-toast');
    existing.forEach(notif => notif.remove());
    
    // Create notification
    const notification = document.createElement('div');
    notification.className = `notification-toast notification-${type}`;
    
    const icons = {
        success: 'bi-check-circle',
        warning: 'bi-exclamation-triangle',
        info: 'bi-info-circle'
    };
    
    notification.innerHTML = `
        <div class="notification-content">
            <i class="bi ${icons[type] || 'bi-info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    // Style notification
    const colors = {
        success: 'var(--success)',
        warning: 'var(--warning)',
        info: 'var(--info)'
    };
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${colors[type] || 'var(--info)'};
        color: white;
        padding: 12px 20px;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-lg);
        z-index: 9999;
        animation: slideInRight 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: 350px;
        font-weight: 500;
        font-size: 0.95rem;
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Add notification animations
const notificationStyles = document.createElement('style');
notificationStyles.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(notificationStyles);

// Initialize quantity buttons
document.addEventListener('DOMContentLoaded', function() {
    updateQuantityButtons();
});
</script>

<?php require_once 'includes/footer.php'; ?>