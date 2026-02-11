<?php
// File: checkout.php
require_once 'config.php';

// Jika belum login, redirect ke login
if (!isLoggedIn()) {
    $_SESSION['message'] = "Silakan login terlebih dahulu untuk checkout";
    $_SESSION['message_type'] = 'error';
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$user_id = $_SESSION['user_id'];

// Cek jika pembelian langsung dari produk (tanpa cart)
$direct_product_id = $_GET['product_id'] ?? null;
$quantity = $_GET['quantity'] ?? 1;

$cart_items = [];

if ($direct_product_id) {
    // Pembelian langsung dari produk
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$direct_product_id]);
        $product = $stmt->fetch();
        
        if ($product) {
            if ($product['stock'] < $quantity) {
                $_SESSION['message'] = "Stok produk tidak mencukupi";
                $_SESSION['message_type'] = 'error';
                redirect('product-detail.php?id=' . $direct_product_id);
            }
            
            // Tambahkan ke array cart_items untuk checkout
            $cart_items[] = [
                'product_id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'stock' => $product['stock']
            ];
        } else {
            $_SESSION['message'] = "Produk tidak ditemukan";
            $_SESSION['message_type'] = 'error';
            redirect('products.php');
        }
    } catch (Exception $e) {
        $_SESSION['message'] = "Terjadi kesalahan: " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
        redirect('products.php');
    }
} else {
    // Pembelian dari keranjang
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price, p.stock 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();
    
    // Jika keranjang kosong, redirect ke cart
    if (empty($cart_items)) {
        $_SESSION['message'] = "Keranjang Anda kosong";
        $_SESSION['message_type'] = 'error';
        redirect('cart.php');
    }
}

// Hitung total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Ambil data user untuk alamat
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Proses checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method = $_POST['payment_method'];
    $shipping_address = $_POST['shipping_address'];
    $notes = $_POST['notes'] ?? '';
    
    try {
        $pdo->beginTransaction();
        
        // Buat pesanan
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, total_amount, payment_method, shipping_address, notes) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $total, $payment_method, $shipping_address, $notes]);
        $order_id = $pdo->lastInsertId();
        
        // Tambah item pesanan dan update stok
        foreach ($cart_items as $item) {
            // Tambah ke order_items
            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
            
            // Update stok produk
            $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['product_id']]);
        }
        
        // Jika bukan pembelian langsung, kosongkan keranjang
        if (!$direct_product_id) {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
        }
        
        $pdo->commit();
        
        $_SESSION['message'] = "Pesanan berhasil dibuat! Silakan lakukan pembayaran.";
        $_SESSION['message_type'] = 'success';
        
        // Jika metode pembayaran adalah transfer, tampilkan form upload bukti
        if (strpos($payment_method, 'transfer') !== false) {
            redirect("upload-payment.php?order_id=$order_id");
        } else {
            redirect("order-detail.php?id=$order_id");
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['message'] = "Terjadi kesalahan: " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }
}

require_once 'includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <h1>Checkout</h1>
        
        <?php if ($direct_product_id): ?>
        <div class="direct-purchase-notice">
            <i class="bi bi-lightning"></i>
            <span>Pembelian Langsung: 1 produk</span>
        </div>
        <?php endif; ?>
        
        <div class="checkout-grid">
            <!-- Form Checkout -->
            <div class="checkout-form">
                <h2>Informasi Pengiriman</h2>
                <form method="POST" enctype="multipart/form-data" id="checkoutForm">
                    <div class="form-group">
                        <label for="fullname">Nama Lengkap</label>
                        <input type="text" id="fullname" name="fullname" 
                               value="<?php echo htmlspecialchars($user['fullname']); ?>" 
                               readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" 
                               readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Nomor Telepon</label>
                        <input type="text" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                               <?php echo empty($user['phone']) ? 'required' : 'readonly'; ?>
                               placeholder="Masukkan nomor telepon Anda">
                    </div>
                    
                    <div class="form-group">
                        <label for="shipping_address">Alamat Pengiriman *</label>
                        <textarea id="shipping_address" name="shipping_address" rows="4" required
                                  placeholder="Masukkan alamat lengkap pengiriman"><?php 
                            echo htmlspecialchars($user['address'] ?? '');
                        ?></textarea>
                        <?php if (empty($user['address'])): ?>
                        <small class="form-text">Silakan isi alamat pengiriman Anda</small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="payment_method">Metode Pembayaran *</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Pilih metode pembayaran</option>
                            <option value="transfer_bca">Transfer BCA</option>
                            <option value="transfer_mandiri">Transfer Mandiri</option>
                            <option value="transfer_bni">Transfer BNI</option>
                            <option value="cod">COD (Bayar di Tempat)</option>
                        </select>
                    </div>
                    
                    <!-- Form Upload Bukti Transfer (Hanya tampil untuk transfer) -->
                    <div id="transferProofSection" class="transfer-proof-section" style="display: none;">
                        <div class="form-group">
                            <label for="transfer_proof">Bukti Transfer (Opsional)</label>
                            <div class="file-upload">
                                <input type="file" id="transfer_proof" name="transfer_proof" 
                                       accept=".jpg,.jpeg,.png,.pdf,.gif">
                                <div class="file-upload-info">
                                    <i class="bi bi-cloud-upload"></i>
                                    <div>
                                        <p class="file-upload-text">Unggah bukti transfer</p>
                                        <p class="file-upload-subtext">JPG, PNG, PDF, atau GIF (Max 5MB)</p>
                                    </div>
                                </div>
                                <div class="file-preview" id="filePreview"></div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="sender_name">Nama Pengirim (Opsional)</label>
                            <input type="text" id="sender_name" name="sender_name" 
                                   placeholder="Nama sesuai rekening pengirim">
                        </div>
                        
                        <div class="form-group">
                            <label for="transfer_date">Tanggal Transfer (Opsional)</label>
                            <input type="date" id="transfer_date" name="transfer_date">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Catatan (Opsional)</label>
                        <textarea id="notes" name="notes" rows="3" 
                                  placeholder="Catatan untuk penjual, contoh: warna atau ukuran tertentu..."></textarea>
                    </div>
                    
                    <div class="terms-agreement">
                        <input type="checkbox" id="agree_terms" name="agree_terms" required>
                        <label for="agree_terms">
                            Saya setuju dengan <a href="terms.php?from=checkout&redirect=<?php echo urlencode('checkout.php'); ?>" target="_blank">Syarat dan Ketentuan</a> yang berlaku
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-large" id="submitBtn">
                        <i class="bi bi-check-circle"></i> Buat Pesanan
                    </button>
                    
                    <?php if ($direct_product_id): ?>
                    <a href="product-detail.php?id=<?php echo $direct_product_id; ?>" class="btn btn-outline btn-large">
                        <i class="bi bi-arrow-left"></i> Kembali ke Produk
                    </a>
                    <?php else: ?>
                    <a href="cart.php" class="btn btn-outline btn-large">
                        <i class="bi bi-arrow-left"></i> Kembali ke Keranjang
                    </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Ringkasan Pesanan -->
            <div class="order-summary">
                <h2>Ringkasan Pesanan</h2>
                <div class="summary-items">
                    <?php foreach ($cart_items as $item): ?>
                    <div class="summary-item">
                        <div class="item-info">
                            <span class="item-name"><?php echo htmlspecialchars($item['name']); ?></span>
                            <span class="item-quantity">× <?php echo $item['quantity']; ?> pcs</span>
                        </div>
                        <span class="item-price">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="summary-total">
                    <div class="total-row">
                        <span>Subtotal:</span>
                        <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                    </div>
                    <div class="total-row">
                        <span>Ongkos Kirim:</span>
                        <span>Gratis</span>
                    </div>
                    <div class="total-row">
                        <span>Diskon:</span>
                        <span>Rp 0</span>
                    </div>
                    <div class="total-row grand-total">
                        <span>Total Pembayaran:</span>
                        <span class="total-amount">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                    </div>
                </div>
                
                <div class="payment-instructions">
                    <div class="payment-instruction transfer-instruction" style="display: none;">
                        <h3><i class="bi bi-bank"></i> Instruksi Transfer Bank</h3>
                        <div class="bank-details">
                            <div class="bank-item">
                                <strong>BCA:</strong> 1234567890 a.n FashionStore
                            </div>
                            <div class="bank-item">
                                <strong>Mandiri:</strong> 0987654321 a.n FashionStore
                            </div>
                            <div class="bank-item">
                                <strong>BNI:</strong> 5678901234 a.n FashionStore
                            </div>
                        </div>
                        <ol class="transfer-steps">
                            <li>Transfer sesuai total: <strong>Rp <?php echo number_format($total, 0, ',', '.'); ?></strong></li>
                            <li>Gunakan kode unik jika ada</li>
                            <li>Simpan bukti transfer untuk konfirmasi</li>
                            <li>Upload bukti transfer setelah checkout</li>
                        </ol>
                    </div>
                    
                    <div class="payment-instruction cod-instruction" style="display: none;">
                        <h3><i class="bi bi-truck"></i> Instruksi COD</h3>
                        <ul class="cod-steps">
                            <li>Pesanan akan diproses setelah konfirmasi</li>
                            <li>Kurir akan menghubungi Anda untuk pengiriman</li>
                            <li>Siapkan uang tunai sesuai total</li>
                            <li>Bayar saat barang diterima</li>
                            <li>Pastikan alamat pengiriman lengkap dan benar</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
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
    --border-radius: 10px;
    --shadow: 0 4px 12px rgba(0,0,0,0.1);
    --shadow-md: 0 6px 20px rgba(0,0,0,0.15);
    --shadow-lg: 0 10px 30px rgba(0,0,0,0.2);
    --transition: all 0.3s ease;
}

/* ===== CHECKOUT PAGE ===== */
.page-content {
    background: #f0f2f5;
    padding: 40px 0;
    min-height: 100vh;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.page-content h1 {
    text-align: center;
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 30px;
    position: relative;
}

.page-content h1::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 100px;
    height: 4px;
    background: var(--accent);
    border-radius: 2px;
}

/* Direct Purchase Notice */
.direct-purchase-notice {
    background: linear-gradient(135deg, var(--accent), var(--accent-dark));
    color: white;
    padding: 12px 20px;
    border-radius: var(--border-radius);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 600;
    box-shadow: var(--shadow);
}

/* Checkout Grid */
.checkout-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 40px;
    margin-top: 30px;
}

@media (max-width: 992px) {
    .checkout-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }
}

/* Checkout Form */
.checkout-form {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    padding: 30px;
    box-shadow: var(--shadow-lg);
    border: 1px solid var(--gray-light);
}

.checkout-form h2 {
    color: var(--dark);
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--accent);
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: var(--dark);
    font-weight: 600;
    font-size: 0.95rem;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid var(--gray-light);
    border-radius: var(--border-radius);
    font-size: 1rem;
    font-family: inherit;
    background: var(--light);
    transition: var(--transition);
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(0, 86, 179, 0.1);
    background: var(--light-bg);
}

.form-group input[readonly] {
    background: var(--gray-light);
    color: var(--gray);
    cursor: not-allowed;
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}

.form-text {
    display: block;
    margin-top: 5px;
    color: var(--gray);
    font-size: 0.85rem;
}

/* Transfer Proof Section */
.transfer-proof-section {
    background: linear-gradient(135deg, rgba(0, 86, 179, 0.05), rgba(255, 107, 53, 0.05));
    border-radius: var(--border-radius);
    padding: 20px;
    margin: 20px 0;
    border: 2px dashed var(--primary-light);
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.file-upload {
    border: 2px dashed var(--gray-light);
    border-radius: var(--border-radius);
    padding: 20px;
    text-align: center;
    cursor: pointer;
    transition: var(--transition);
    background: var(--light);
}

.file-upload:hover {
    border-color: var(--primary);
    background: rgba(0, 86, 179, 0.02);
}

.file-upload input[type="file"] {
    display: none;
}

.file-upload-info {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    margin-bottom: 15px;
}

.file-upload-info i {
    font-size: 2.5rem;
    color: var(--primary);
}

.file-upload-text {
    font-weight: 600;
    color: var(--dark);
    margin-bottom: 5px;
}

.file-upload-subtext {
    color: var(--gray);
    font-size: 0.9rem;
}

.file-preview {
    margin-top: 15px;
    text-align: left;
}

.file-preview-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background: var(--light-bg);
    border-radius: var(--border-radius);
    border: 1px solid var(--gray-light);
    margin-bottom: 10px;
}

.file-preview-item i {
    color: var(--primary);
    font-size: 1.2rem;
}

.file-preview-info {
    flex: 1;
}

.file-preview-name {
    font-weight: 500;
    color: var(--dark);
    margin-bottom: 3px;
    word-break: break-all;
}

.file-preview-size {
    color: var(--gray);
    font-size: 0.85rem;
}

.file-preview-remove {
    color: var(--danger);
    cursor: pointer;
    font-size: 1.2rem;
    padding: 5px;
}

.file-preview-remove:hover {
    color: #b02a37;
}

/* Terms Agreement */
.terms-agreement {
    margin: 25px 0;
    padding: 15px;
    background: var(--light);
    border-radius: var(--border-radius);
    border: 1px solid var(--gray-light);
}

.terms-agreement input[type="checkbox"] {
    margin-right: 10px;
}

.terms-agreement label {
    color: var(--dark);
    font-weight: 500;
}

.terms-agreement a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
}

.terms-agreement a:hover {
    text-decoration: underline;
}

/* Buttons */
.btn-large {
    padding: 15px 25px;
    font-size: 1.1rem;
    font-weight: 600;
    border-radius: var(--border-radius);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: var(--transition);
    border: none;
    cursor: pointer;
    text-decoration: none;
    width: 100%;
    margin-bottom: 15px;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: white;
    border: 2px solid var(--primary);
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--primary-light), var(--primary));
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(0, 86, 179, 0.3);
}

.btn-outline {
    background: transparent;
    border: 2px solid var(--primary);
    color: var(--primary);
}

.btn-outline:hover {
    background: var(--primary);
    color: white;
    transform: translateY(-2px);
}

/* Order Summary */
.order-summary {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    padding: 30px;
    box-shadow: var(--shadow-lg);
    border: 1px solid var(--gray-light);
    position: sticky;
    top: 100px;
    align-self: start;
}

.order-summary h2 {
    color: var(--dark);
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--accent);
}

.summary-items {
    margin-bottom: 25px;
    max-height: 300px;
    overflow-y: auto;
    padding-right: 10px;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 12px 0;
    border-bottom: 1px solid var(--gray-light);
}

.summary-item:last-child {
    border-bottom: none;
}

.item-info {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.item-name {
    color: var(--dark);
    font-weight: 500;
    line-height: 1.4;
}

.item-quantity {
    color: var(--gray);
    font-size: 0.9rem;
}

.item-price {
    color: var(--primary);
    font-weight: 600;
    font-size: 1.1rem;
    white-space: nowrap;
}

/* Summary Total */
.summary-total {
    background: var(--light);
    border-radius: var(--border-radius);
    padding: 20px;
    margin-bottom: 25px;
    border: 1px solid var(--gray-light);
}

.total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    color: var(--dark);
    font-size: 1rem;
}

.total-row:not(:last-child) {
    border-bottom: 1px solid var(--gray-light);
}

.grand-total {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--accent);
    padding-top: 15px;
    margin-top: 10px;
    border-top: 2px solid var(--gray-light) !important;
}

.total-amount {
    font-size: 1.4rem;
    color: var(--accent);
}

/* Payment Instructions */
.payment-instruction {
    background: var(--light);
    border-radius: var(--border-radius);
    padding: 20px;
    margin-top: 20px;
    border-left: 4px solid var(--primary);
}

.payment-instruction h3 {
    color: var(--dark);
    font-size: 1.1rem;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.bank-details {
    margin-bottom: 15px;
}

.bank-item {
    padding: 8px 0;
    color: var(--dark);
    font-size: 0.95rem;
}

.bank-item strong {
    color: var(--primary);
}

.transfer-steps,
.cod-steps {
    margin: 0;
    padding-left: 20px;
    color: var(--dark);
}

.transfer-steps li,
.cod-steps li {
    margin-bottom: 8px;
    line-height: 1.5;
}

.transfer-steps strong {
    color: var(--accent);
}

/* Responsive */
@media (max-width: 768px) {
    .container {
        padding: 0 15px;
    }
    
    .page-content h1 {
        font-size: 2rem;
    }
    
    .checkout-form,
    .order-summary {
        padding: 20px;
    }
    
    .checkout-grid {
        gap: 25px;
    }
    
    .btn-large {
        padding: 12px 20px;
        font-size: 1rem;
    }
    
    .file-upload-info {
        flex-direction: column;
        gap: 10px;
    }
}

@media (max-width: 576px) {
    .page-content h1 {
        font-size: 1.7rem;
    }
    
    .checkout-form h2,
    .order-summary h2 {
        font-size: 1.3rem;
    }
    
    .form-group input,
    .form-group textarea,
    .form-group select {
        padding: 10px 12px;
        font-size: 0.95rem;
    }
    
    .total-row {
        font-size: 0.95rem;
    }
    
    .grand-total {
        font-size: 1.1rem;
    }
    
    .total-amount {
        font-size: 1.2rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentMethod = document.getElementById('payment_method');
    const transferProofSection = document.getElementById('transferProofSection');
    const transferInstructions = document.querySelectorAll('.transfer-instruction');
    const codInstruction = document.querySelector('.cod-instruction');
    const fileInput = document.getElementById('transfer_proof');
    const filePreview = document.getElementById('filePreview');
    const submitBtn = document.getElementById('submitBtn');
    const form = document.getElementById('checkoutForm');
    
    // Fungsi untuk menampilkan/menyembunyikan form bukti transfer
    function updatePaymentSections() {
        const selectedMethod = paymentMethod.value;
        
        // Sembunyikan semua instruksi pembayaran
        transferInstructions.forEach(el => el.style.display = 'none');
        if (codInstruction) codInstruction.style.display = 'none';
        
        // Tampilkan/sembunyikan form bukti transfer
        if (selectedMethod.includes('transfer')) {
            transferProofSection.style.display = 'block';
            transferInstructions.forEach(el => el.style.display = 'block');
            // Update text tombol submit
            submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Buat Pesanan & Upload Bukti';
        } else {
            transferProofSection.style.display = 'none';
            if (selectedMethod === 'cod') {
                if (codInstruction) codInstruction.style.display = 'block';
            }
            // Kembalikan text tombol submit
            submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Buat Pesanan';
        }
    }
    
    // Event listener untuk perubahan metode pembayaran
    paymentMethod.addEventListener('change', updatePaymentSections);
    
    // Fungsi untuk menangani upload file
    function handleFileUpload(event) {
        const file = event.target.files[0];
        if (!file) return;
        
        // Validasi ukuran file (max 5MB)
        const maxSize = 5 * 1024 * 1024; // 5MB
        if (file.size > maxSize) {
            alert('Ukuran file terlalu besar. Maksimal 5MB.');
            event.target.value = '';
            return;
        }
        
        // Validasi tipe file
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'application/pdf'];
        if (!allowedTypes.includes(file.type)) {
            alert('Format file tidak didukung. Gunakan JPG, PNG, GIF, atau PDF.');
            event.target.value = '';
            return;
        }
        
        // Tampilkan preview
        showFilePreview(file);
    }
    
    // Fungsi untuk menampilkan preview file
    function showFilePreview(file) {
        const fileSize = formatFileSize(file.size);
        
        filePreview.innerHTML = `
            <div class="file-preview-item">
                <i class="bi ${getFileIcon(file.type)}"></i>
                <div class="file-preview-info">
                    <div class="file-preview-name">${file.name}</div>
                    <div class="file-preview-size">${fileSize}</div>
                </div>
                <i class="bi bi-x-circle file-preview-remove" onclick="removeFile()"></i>
            </div>
        `;
    }
    
    // Fungsi untuk mendapatkan icon berdasarkan tipe file
    function getFileIcon(fileType) {
        if (fileType.includes('image')) return 'bi-file-image';
        if (fileType.includes('pdf')) return 'bi-file-pdf';
        return 'bi-file-earmark';
    }
    
    // Fungsi untuk format ukuran file
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Fungsi untuk menghapus file
    window.removeFile = function() {
        fileInput.value = '';
        filePreview.innerHTML = '';
    }
    
    // Click pada area upload untuk memilih file
    document.querySelector('.file-upload').addEventListener('click', function(e) {
        if (e.target !== fileInput) {
            fileInput.click();
        }
    });
    
    // Event listener untuk upload file
    fileInput.addEventListener('change', handleFileUpload);
    
    // Set tanggal hari ini sebagai default untuk tanggal transfer
    const transferDateInput = document.getElementById('transfer_date');
    if (transferDateInput) {
        const today = new Date().toISOString().split('T')[0];
        transferDateInput.value = today;
        transferDateInput.max = today; // Tidak boleh lebih dari hari ini
    }
    
    // Inisialisasi pertama kali
    updatePaymentSections();
    
    // Form validation
    form.addEventListener('submit', function(e) {
        const phoneInput = document.getElementById('phone');
        const addressInput = document.getElementById('shipping_address');
        const agreeTerms = document.getElementById('agree_terms');
        const selectedMethod = paymentMethod.value;
        
        // Validasi nomor telepon
        if (!phoneInput.value.trim()) {
            e.preventDefault();
            alert('Mohon isi nomor telepon');
            phoneInput.focus();
            return;
        }
        
        // Validasi alamat
        if (!addressInput.value.trim()) {
            e.preventDefault();
            alert('Mohon isi alamat pengiriman');
            addressInput.focus();
            return;
        }
        
        // Validasi metode pembayaran
        if (!selectedMethod) {
            e.preventDefault();
            alert('Pilih metode pembayaran');
            paymentMethod.focus();
            return;
        }
        
        // Validasi persetujuan terms
        if (!agreeTerms.checked) {
            e.preventDefault();
            alert('Anda harus menyetujui syarat dan ketentuan');
            agreeTerms.focus();
            return;
        }
        
        // Jika metode transfer, berikan pilihan untuk upload sekarang atau nanti
        if (selectedMethod.includes('transfer')) {
            const hasFile = fileInput.files.length > 0;
            if (!hasFile) {
                const confirmUpload = confirm('Anda belum mengupload bukti transfer. Anda dapat menguploadnya sekarang atau nanti setelah checkout. Apakah Anda ingin melanjutkan tanpa upload sekarang?');
                if (!confirmUpload) {
                    e.preventDefault();
                    fileInput.focus();
                    return;
                }
            }
        }
        
        // Tampilkan loading
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Memproses...';
        submitBtn.disabled = true;
        
        // Allow form submission
        return true;
    });
    
    // Auto format phone number
    const phoneInput = document.getElementById('phone');
    phoneInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        
        if (value.length > 0) {
            if (value.length <= 4) {
                value = value;
            } else if (value.length <= 8) {
                value = value.slice(0, 4) + '-' + value.slice(4);
            } else {
                value = value.slice(0, 4) + '-' + value.slice(4, 8) + '-' + value.slice(8, 12);
            }
        }
        
        e.target.value = value;
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>