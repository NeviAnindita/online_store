<?php
// File: cart.php
require_once 'config.php';

// Jika belum login, redirect ke login
if (!isLoggedIn()) {
    $_SESSION['message'] = "Silakan login terlebih dahulu untuk melihat keranjang";
    $_SESSION['message_type'] = 'error';
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Hapus item dari keranjang
if (isset($_GET['remove'])) {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['remove'], $user_id]);
    
    $_SESSION['message'] = "Item berhasil dihapus dari keranjang";
    $_SESSION['message_type'] = 'success';
    redirect('cart.php');
}

// Update quantity
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $cart_id => $quantity) {
        if ($quantity > 0) {
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$quantity, $cart_id, $user_id]);
        } else {
            // Jika quantity 0, hapus item
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $user_id]);
        }
    }
    
    $_SESSION['message'] = "Keranjang berhasil diperbarui";
    $_SESSION['message_type'] = 'success';
    redirect('cart.php');
}

// Tambah item ke keranjang (dari halaman produk)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    
    // Cek apakah produk sudah ada di keranjang
    $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    
    if ($stmt->rowCount() > 0) {
        // Update quantity jika sudah ada
        $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$quantity, $user_id, $product_id]);
    } else {
        // Tambah baru jika belum ada
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $product_id, $quantity]);
    }
    
    $_SESSION['message'] = "Produk berhasil ditambahkan ke keranjang";
    $_SESSION['message_type'] = 'success';
    redirect('cart.php');
}

// Ambil data keranjang
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.image, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

// Hitung total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

require_once 'includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <h1>Keranjang Belanja</h1>
        
        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <div class="empty-icon">🛒</div>
                <h3>Keranjang Anda kosong</h3>
                <p>Belum ada item di keranjang belanja Anda.</p>
                <a href="products.php" class="btn btn-primary">Mulai Belanja</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="cart-table-container">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $item): 
                                $subtotal = $item['price'] * $item['quantity'];
                            ?>
                            <tr>
                                <td class="product-info">
                                    <div class="product-image">
                                        <?php if ($item['image']): ?>
                                            <img src="assets/images/products/<?php echo $item['image']; ?>" 
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>">
                                        <?php else: ?>
                                            <div class="no-image">No Image</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product-details">
                                        <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                        <p class="product-stock">Stok: <?php echo $item['stock']; ?></p>
                                    </div>
                                </td>
                                <td class="price">
                                    Rp <?php echo number_format($item['price'], 0, ',', '.'); ?>
                                </td>
                                <td class="quantity">
                                    <input type="number" 
                                           name="quantity[<?php echo $item['id']; ?>]" 
                                           value="<?php echo $item['quantity']; ?>" 
                                           min="1" 
                                           max="<?php echo $item['stock']; ?>"
                                           class="quantity-input">
                                </td>
                                <td class="subtotal">
                                    Rp <?php echo number_format($subtotal, 0, ',', '.'); ?>
                                </td>
                                <td class="actions">
                                    <a href="cart.php?remove=<?php echo $item['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Hapus item dari keranjang?')">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-right">
                                    <strong>Total:</strong>
                                </td>
                                <td colspan="2" class="total-price">
                                    <strong>Rp <?php echo number_format($total, 0, ',', '.'); ?></strong>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <div class="cart-actions">
                    <div class="cart-buttons">
                        <a href="products.php" class="btn">Lanjut Belanja</a>
                        <button type="submit" name="update_cart" class="btn btn-secondary">Update Keranjang</button>
                        <a href="checkout.php" class="btn btn-primary">Checkout</a>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<style>
/* ===== VARIABLES CSS - Sama dengan Index ===== */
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
    --shadow: 0 5px 15px rgba(0,0,0,0.08);
    --shadow-strong: 0 15px 30px rgba(0,0,0,0.15);
    --transition: all 0.3s ease;
}

.cart-table-container {
    overflow-x: auto;
    margin: 2rem 0;
    background: var(--light-bg);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--gray-light);
}

.cart-table {
    width: 100%;
    border-collapse: collapse;
}

.cart-table th {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: white;
    border-bottom: 2px solid var(--primary);
}

.cart-table td {
    padding: 1rem;
    border-bottom: 1px solid var(--gray-light);
    vertical-align: middle;
}

.cart-table tbody tr:hover {
    background: rgba(0, 86, 179, 0.05);
}

.product-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.product-image {
    width: 80px;
    height: 80px;
    flex-shrink: 0;
    border-radius: 8px;
    overflow: hidden;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.no-image {
    width: 100%;
    height: 100%;
    background: var(--light);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--gray);
    border-radius: 4px;
    font-size: 0.9rem;
}

.product-details h4 {
    margin: 0 0 0.5rem 0;
    font-size: 1rem;
    color: var(--dark);
    font-weight: 600;
}

.product-stock {
    color: var(--success);
    font-size: 0.9rem;
    margin: 0;
    font-weight: 600;
}

.price, .subtotal {
    font-weight: 600;
    color: var(--primary);
}

.quantity-input {
    width: 70px;
    padding: 0.5rem;
    border: 2px solid var(--gray-light);
    border-radius: 8px;
    text-align: center;
    background: var(--light);
    transition: var(--transition);
}

.quantity-input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(0, 86, 179, 0.1);
}

.btn-sm {
    padding: 0.4rem 0.8rem;
    font-size: 0.9rem;
    border-radius: 8px;
}

.btn-danger {
    background: linear-gradient(135deg, var(--danger), #c82333);
    color: white;
    border: none;
    transition: var(--transition);
}

.btn-danger:hover {
    background: linear-gradient(135deg, #c82333, var(--danger));
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
}

.cart-table tfoot {
    background: var(--light);
}

.total-price {
    font-size: 1.2rem;
    color: var(--primary);
    font-weight: 700;
}

.cart-actions {
    margin-top: 2rem;
    padding-top: 1rem;
    border-top: 2px solid var(--gray-light);
}

.cart-buttons {
    display: flex;
    gap: 1rem;
    justify-content: space-between;
}

.cart-buttons .btn {
    flex: 1;
    max-width: 200px;
    padding: 12px 24px;
    border-radius: 10px;
    font-weight: 600;
    transition: var(--transition);
}

.btn {
    background: var(--primary);
    color: white;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-family: inherit;
}

.btn:hover {
    background: var(--primary-light);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 86, 179, 0.3);
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--primary-light), var(--primary));
}

.btn-secondary {
    background: linear-gradient(135deg, #6c757d, #495057);
    color: white;
}

.btn-secondary:hover {
    background: linear-gradient(135deg, #495057, #6c757d);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(108, 117, 125, 0.3);
}

.empty-cart {
    text-align: center;
    padding: 4rem 2rem;
    background: var(--light-bg);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    border: 2px dashed var(--gray-light);
}

.empty-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
    color: var(--primary);
}

.empty-cart h3 {
    color: var(--dark);
    margin-bottom: 1rem;
    font-size: 1.5rem;
}

.empty-cart p {
    color: var(--gray);
    margin-bottom: 2rem;
}

.text-right {
    text-align: right;
}

/* ===== TAMBAHAN CSS KERANJANG - WARNA DISAMAKAN ===== */

/* Judul halaman */
.page-content h1 {
    text-align: center;
    font-size: 2.2rem;
    margin-bottom: 30px;
    position: relative;
    color: var(--dark);
}

.page-content h1::after {
    content: '';
    width: 90px;
    height: 4px;
    background: var(--accent);
    display: block;
    margin: 10px auto 0;
    border-radius: 2px;
}

/* Hover baris tabel */
.cart-table tbody tr {
    transition: background 0.25s ease;
}

.cart-table tbody tr:hover {
    background: rgba(255, 107, 53, 0.1);
}

/* Harga & subtotal */
.price,
.subtotal {
    font-size: 1.05rem;
}

/* Input quantity lebih modern */
.quantity-input {
    background: var(--light);
    transition: all 0.2s ease;
}

.quantity-input:hover {
    border-color: var(--primary);
}

.quantity-input:focus {
    background: var(--light-bg);
    box-shadow: 0 0 0 3px rgba(0, 86, 179, 0.15);
}

/* Tombol */
.btn {
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.25s ease;
}

.btn:hover {
    transform: translateY(-2px);
}

.btn-secondary {
    background: var(--light);
    color: var(--dark);
    border: 2px solid var(--gray-light);
}

.btn-secondary:hover {
    background: var(--gray-light);
}

/* Total harga */
.total-price strong {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    padding: 8px 14px;
    border-radius: 8px;
    display: inline-block;
}

/* Animasi masuk */
.cart-table-container,
.empty-cart {
    animation: cartFade 0.5s ease;
}

@keyframes cartFade {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Mobile optimasi */
@media (max-width: 576px) {
    .product-image {
        width: 60px;
        height: 60px;
    }

    .page-content h1 {
        font-size: 1.8rem;
    }
}

@media (max-width: 768px) {
    .product-info {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .cart-table td, 
    .cart-table th {
        padding: 0.5rem;
    }
    
    .cart-buttons {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .cart-buttons .btn {
        max-width: 100%;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>