<?php
// File: payment.php
require_once 'config.php';

// Jika belum login, redirect ke login
if (!isLoggedIn()) {
    $_SESSION['message'] = "Silakan login terlebih dahulu";
    $_SESSION['message_type'] = 'error';
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Cek jika ada order_id
if (!isset($_GET['order_id'])) {
    $_SESSION['message'] = "Pesanan tidak ditemukan";
    $_SESSION['message_type'] = 'error';
    redirect('orders.php');
}

$order_id = $_GET['order_id'];

// Ambil data pesanan
$stmt = $pdo->prepare("
    SELECT o.*, u.fullname, u.email 
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['message'] = "Pesanan tidak ditemukan";
    $_SESSION['message_type'] = 'error';
    redirect('orders.php');
}

// Cek status pesanan
if ($order['status'] != 'pending') {
    $_SESSION['message'] = "Pesanan ini sudah diproses atau dibayar";
    $_SESSION['message_type'] = 'warning';
    redirect("order-detail.php?id=$order_id");
}

// Proses upload bukti transfer
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_payment'])) {
    $payment_method = $_POST['payment_method'];
    $bank_name = $_POST['bank_name'] ?? '';
    $account_name = $_POST['account_name'] ?? '';
    $payment_amount = $_POST['payment_amount'] ?? $order['total_amount'];
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    
    // Handle upload bukti transfer
    $proof_image = '';
    $upload_errors = [];
    
    if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] == 0) {
        $file = $_FILES['proof_image'];
        
        // Validasi file
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($file['type'], $allowed_types) && $file['size'] <= $max_size) {
            // Buat folder uploads jika belum ada
            if (!is_dir('uploads/payments')) {
                mkdir('uploads/payments', 0777, true);
            }
            
            // Generate nama file unik
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $proof_image = 'payment_' . $order_id . '_' . time() . '.' . $extension;
            $upload_path = 'uploads/payments/' . $proof_image;
            
            if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                $upload_errors[] = "Gagal mengupload file";
            }
        } else {
            $upload_errors[] = "File tidak valid. Maks 5MB, format: JPG, PNG, GIF, PDF";
        }
    } else {
        $upload_errors[] = "Bukti transfer harus diupload";
    }
    
    // Simpan data pembayaran
    if (empty($upload_errors)) {
        try {
            // Simpan ke tabel payments jika ada
            // Jika tidak ada tabel payments, simpan di orders atau buat tabel baru
            
            // Update status pesanan
            $stmt = $pdo->prepare("
                UPDATE orders 
                SET status = 'processing', 
                    payment_method = ?,
                    payment_proof = ?,
                    payment_date = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$payment_method, $proof_image, $payment_date, $order_id]);
            
            // Simpan info pembayaran (simpan di notes atau buat tabel terpisah)
            $payment_info = "Pembayaran via $payment_method" . 
                           ($bank_name ? "\nBank: $bank_name" : "") .
                           ($account_name ? "\nNama Rekening: $account_name" : "") .
                           ($payment_amount ? "\nJumlah: Rp " . number_format($payment_amount, 0, ',', '.') : "") .
                           "\nTanggal: $payment_date" .
                           "\nBukti: $proof_image";
            
            $stmt = $pdo->prepare("UPDATE orders SET notes = CONCAT(COALESCE(notes, ''), '\n\n--- Pembayaran ---\n', ?) WHERE id = ?");
            $stmt->execute([$payment_info, $order_id]);
            
            $_SESSION['message'] = "Bukti pembayaran berhasil diupload. Pesanan sedang diproses.";
            $_SESSION['message_type'] = 'success';
            redirect("order-detail.php?id=$order_id");
            
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $upload_errors);
    }
}

require_once 'includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <div class="payment-header">
            <h1>Pembayaran Pesanan</h1>
            <p class="order-ref">Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="message error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="payment-grid">
            <!-- Informasi Pembayaran -->
            <div class="payment-info">
                <div class="info-card">
                    <h2>Informasi Pembayaran</h2>
                    
                    <div class="info-details">
                        <div class="detail-item">
                            <span class="label">Total Tagihan:</span>
                            <span class="value amount">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Metode Pembayaran:</span>
                            <span class="value">
                                <?php echo $order['payment_method'] == 'transfer' ? 'Transfer Bank' : 'COD'; ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Status:</span>
                            <span class="status-badge status-pending">Menunggu Pembayaran</span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Batas Waktu:</span>
                            <span class="value">
                                <?php 
                                $due_date = date('d M Y H:i', strtotime($order['order_date'] . ' + 1 day'));
                                echo $due_date;
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Instruksi Transfer -->
                <?php if ($order['payment_method'] == 'transfer'): ?>
                <div class="info-card">
                    <h2>Instruksi Transfer</h2>
                    
                    <div class="transfer-instructions">
                        <div class="bank-info">
                            <h3>Transfer ke Rekening Berikut:</h3>
                            <div class="bank-list">
                                <div class="bank-item">
                                    <div class="bank-logo">🏦</div>
                                    <div class="bank-details">
                                        <h4>Bank BCA</h4>
                                        <p>No. Rekening: <strong>1234567890</strong></p>
                                        <p>Atas Nama: <strong>FASHION STORE</strong></p>
                                    </div>
                                </div>
                                <div class="bank-item">
                                    <div class="bank-logo">🏦</div>
                                    <div class="bank-details">
                                        <h4>Bank Mandiri</h4>
                                        <p>No. Rekening: <strong>0987654321</strong></p>
                                        <p>Atas Nama: <strong>FASHION STORE</strong></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="instructions">
                            <h3>Langkah Pembayaran:</h3>
                            <ol>
                                <li>Transfer sesuai jumlah tagihan ke salah satu rekening di atas</li>
                                <li>Simpan bukti transfer (screenshot/photo)</li>
                                <li>Upload bukti transfer di form sebelah</li>
                                <li>Tunggu konfirmasi dari admin (1-2 jam kerja)</li>
                                <li>Pesanan akan diproses setelah pembayaran dikonfirmasi</li>
                            </ol>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="info-card">
                    <h2>Pembayaran COD</h2>
                    <div class="cod-info">
                        <div class="cod-icon">💰</div>
                        <div class="cod-details">
                            <h3>Bayar di Tempat</h3>
                            <p>Anda akan membayar saat barang diterima.</p>
                            <p>Pastikan menyiapkan uang pas sebesar:</p>
                            <p class="cod-amount">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Form Upload Bukti Transfer -->
            <?php if (strpos($order['payment_method'], 'transfer') !== false): ?>
            <div class="payment-form">
                <div class="form-card">
                    <h2>Upload Bukti Transfer</h2>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="payment_method" value="transfer">
                        
                        <div class="form-group">
                            <label for="bank_name">Bank Pengirim *</label>
                            <select id="bank_name" name="bank_name" required>
                                <option value="">Pilih Bank</option>
                                <option value="BCA">BCA</option>
                                <option value="Mandiri">Mandiri</option>
                                <option value="BNI">BNI</option>
                                <option value="BRI">BRI</option>
                                <option value="CIMB">CIMB</option>
                                <option value="Danamon">Danamon</option>
                                <option value="Bank Lainnya">Bank Lainnya</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="account_name">Nama Rekening Pengirim *</label>
                            <input type="text" id="account_name" name="account_name" 
                                   placeholder="Nama sesuai rekening" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="payment_amount">Jumlah Transfer *</label>
                                <input type="number" id="payment_amount" name="payment_amount" 
                                       value="<?php echo $order['total_amount']; ?>" 
                                       min="1" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="payment_date">Tanggal Transfer *</label>
                                <input type="date" id="payment_date" name="payment_date" 
                                       value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="proof_image">Bukti Transfer *</label>
                            <input type="file" id="proof_image" name="proof_image" 
                                   accept="image/*,.pdf" required>
                            <small class="form-help">
                                Upload bukti transfer (foto/screenshot) format: JPG, PNG, PDF. Maks: 5MB
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <div class="form-check">
                                <input type="checkbox" id="confirm" name="confirm" required>
                                <label for="confirm">
                                    Saya telah mentransfer sesuai jumlah tagihan dan data yang diupload benar *
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="upload_payment" class="btn btn-primary">
                                Kirim Bukti Transfer
                            </button>
                            <a href="order-detail.php?id=<?php echo $order_id; ?>" class="btn">
                                Kembali ke Detail Pesanan
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            <?php else: ?>
            <div class="payment-form">
                <div class="form-card">
                    <h2>Konfirmasi COD</h2>
                    
                    <div class="cod-confirmation">
                        <div class="cod-icon-large">🚚</div>
                        <p>Pesanan Anda akan dikirim dengan metode COD (Cash on Delivery).</p>
                        <p>Silakan tunggu konfirmasi dari kurir untuk jadwal pengiriman.</p>
                        
                        <div class="cod-note">
                            <h4>Catatan:</h4>
                            <ul>
                                <li>Siapkan uang pas saat barang datang</li>
                                <li>Periksa barang sebelum membayar</li>
                                <li>Kurir akan menghubungi Anda 1 jam sebelum pengiriman</li>
                            </ul>
                        </div>
                        
                        <div class="form-actions">
                            <a href="order-detail.php?id=<?php echo $order_id; ?>" class="btn btn-primary">
                                Kembali ke Detail Pesanan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Kontak Bantuan -->
        <div class="help-section">
            <h3>Butuh Bantuan?</h3>
            <p>Jika mengalami masalah dalam pembayaran, hubungi kami:</p>
            <div class="contact-info">
                <div class="contact-item">
                    <span class="icon">📞</span>
                    <span>WhatsApp: 0812-3456-7890</span>
                </div>
                <div class="contact-item">
                    <span class="icon">✉️</span>
                    <span>Email: payment@fashionstore.com</span>
                </div>
                <div class="contact-item">
                    <span class="icon">💬</span>
                    <span>Live Chat: 09:00 - 21:00 WIB</span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.payment-header {
    text-align: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #f8f9fa;
}

.payment-header h1 {
    margin: 0 0 0.5rem 0;
    color: #333;
}

.order-ref {
    color: #666;
    font-size: 1.1rem;
}

.payment-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

@media (max-width: 992px) {
    .payment-grid {
        grid-template-columns: 1fr;
    }
}

.info-card, .form-card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.1);
    padding: 2rem;
    margin-bottom: 1.5rem;
}

.info-card h2, .form-card h2 {
    margin: 0 0 1.5rem 0;
    color: #333;
    border-bottom: 2px solid #f8f9fa;
    padding-bottom: 0.5rem;
}

.info-details {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    padding: 0.8rem 0;
    border-bottom: 1px solid #f8f9fa;
}

.detail-item:last-child {
    border-bottom: none;
}

.label {
    color: #666;
    font-weight: 500;
}

.value {
    color: #333;
    font-weight: 600;
}

.amount {
    color: #e74c3c;
    font-size: 1.2rem;
}

.status-badge {
    display: inline-block;
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

/* Transfer Instructions */
.transfer-instructions {
    margin-top: 1.5rem;
}

.bank-info {
    margin-bottom: 1.5rem;
}

.bank-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.bank-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #3498db;
}

.bank-logo {
    font-size: 2rem;
}

.bank-details h4 {
    margin: 0 0 0.3rem 0;
    color: #333;
}

.bank-details p {
    margin: 0.2rem 0;
    color: #666;
    font-size: 0.9rem;
}

.instructions {
    background: #e8f4fd;
    padding: 1.5rem;
    border-radius: 8px;
    border-left: 4px solid #3498db;
}

.instructions h3 {
    margin: 0 0 1rem 0;
    color: #2c3e50;
}

.instructions ol {
    margin: 0;
    padding-left: 1.5rem;
}

.instructions li {
    margin-bottom: 0.5rem;
    color: #2c3e50;
}

/* COD Info */
.cod-info {
    text-align: center;
    padding: 2rem 0;
}

.cod-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
}

.cod-details h3 {
    margin: 0 0 1rem 0;
    color: #333;
}

.cod-amount {
    font-size: 1.5rem;
    font-weight: bold;
    color: #27ae60;
    margin: 1rem 0;
}

/* Form Styles */
.form-group {
    margin-bottom: 1.5rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #333;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 0.8rem;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    font-size: 1rem;
}

.form-group input[type="file"] {
    padding: 0.5rem;
}

.form-help {
    display: block;
    color: #666;
    font-size: 0.85rem;
    margin-top: 0.3rem;
}

.form-check {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    margin: 1.5rem 0;
}

.form-check input[type="checkbox"] {
    width: auto;
    margin-top: 0.3rem;
}

.form-check label {
    margin: 0;
    font-weight: normal;
    font-size: 0.9rem;
    line-height: 1.4;
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
}

.form-actions .btn {
    flex: 1;
    text-align: center;
}

/* COD Confirmation */
.cod-confirmation {
    text-align: center;
    padding: 2rem;
}

.cod-icon-large {
    font-size: 4rem;
    margin-bottom: 1.5rem;
}

.cod-confirmation p {
    margin-bottom: 1rem;
    color: #666;
    line-height: 1.6;
}

.cod-note {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    margin: 1.5rem 0;
    text-align: left;
}

.cod-note h4 {
    margin: 0 0 1rem 0;
    color: #333;
}

.cod-note ul {
    margin: 0;
    padding-left: 1.5rem;
    color: #666;
}

.cod-note li {
    margin-bottom: 0.5rem;
}

/* Help Section */
.help-section {
    background: white;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.1);
    padding: 2rem;
    text-align: center;
    margin-top: 2rem;
}

.help-section h3 {
    margin: 0 0 1rem 0;
    color: #333;
}

.help-section p {
    color: #666;
    margin-bottom: 1.5rem;
}

.contact-info {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 2rem;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #333;
    font-weight: 500;
}

.icon {
    font-size: 1.2rem;
}

/* Buttons */
.btn {
    display: inline-block;
    padding: 0.8rem 1.5rem;
    background: #6c757d;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    text-decoration: none;
    font-size: 1rem;
    transition: background 0.3s;
    text-align: center;
}

.btn:hover {
    background: #5a6268;
}

.btn-primary {
    background: #3498db;
}

.btn-primary:hover {
    background: #2980b9;
}

/* Messages */
.message {
    padding: 1rem;
    margin: 1rem 0;
    border-radius: 4px;
    text-align: center;
}

.message.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.message.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.message.warning {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Validasi jumlah transfer
    const paymentAmount = document.getElementById('payment_amount');
    const orderAmount = <?php echo $order['total_amount']; ?>;
    
    if (paymentAmount) {
        paymentAmount.addEventListener('change', function() {
            const amount = parseFloat(this.value);
            if (amount < orderAmount) {
                alert('Jumlah transfer kurang dari total tagihan. Silakan transfer sesuai jumlah yang tertera.');
                this.value = orderAmount;
                this.focus();
            }
        });
    }
    
    // Preview file upload
    const fileInput = document.getElementById('proof_image');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const maxSize = 5 * 1024 * 1024; // 5MB
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
                
                if (!allowedTypes.includes(file.type)) {
                    alert('Format file tidak didukung. Gunakan JPG, PNG, GIF, atau PDF.');
                    this.value = '';
                    return;
                }
                
                if (file.size > maxSize) {
                    alert('File terlalu besar. Maksimal 5MB.');
                    this.value = '';
                    return;
                }
            }
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>