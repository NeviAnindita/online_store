<?php
// File: upload-payment.php
require_once 'config.php';

if (!isLoggedIn()) {
    $_SESSION['message'] = "Silakan login terlebih dahulu";
    $_SESSION['message_type'] = 'error';
    redirect('login.php');
}

$order_id = $_GET['order_id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Validasi order
$stmt = $pdo->prepare("
    SELECT o.*, u.fullname 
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

if (strpos($order['payment_method'], 'transfer') === false) {
    $_SESSION['message'] = "Metode pembayaran ini tidak memerlukan upload bukti";
    $_SESSION['message_type'] = 'error';
    redirect("order-detail.php?id=$order_id");
}

if ($order['status'] !== 'pending') {
    $_SESSION['message'] = "Pesanan sudah diproses";
    $_SESSION['message_type'] = 'error';
    redirect("order-detail.php?id=$order_id");
}

// **PERUBAHAN: Hapus pesan notifikasi yang tidak diinginkan**
if (isset($_SESSION['message']) && strpos($_SESSION['message'], 'Pesanan berhasil dibuat! Silakan upload bukti pembayaran') !== false) {
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Proses upload bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Cek apakah ada file yang diupload
    if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] == UPLOAD_ERR_OK) {
        $file = $_FILES['payment_proof'];
        
        // Validasi file
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $_SESSION['message'] = "Format file tidak didukung. Gunakan JPG, PNG, atau PDF";
            $_SESSION['message_type'] = 'error';
        } elseif ($file['size'] > $max_size) {
            $_SESSION['message'] = "Ukuran file terlalu besar. Maksimal 5MB";
            $_SESSION['message_type'] = 'error';
        } else {
            // Generate nama file unik
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'payment_' . time() . '_' . $order_id . '.' . $extension;
            $upload_dir = 'uploads/payments/';
            
            // Buat direktori jika belum ada
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $target_file = $upload_dir . $filename;
            
            // Pindahkan file
            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                // Update order dengan bukti pembayaran
                $stmt = $pdo->prepare("
                    UPDATE orders 
                    SET payment_proof = ?, 
                        payment_date = NOW(), 
                        status = 'processing' 
                    WHERE id = ?
                ");
                $stmt->execute([$filename, $order_id]);
                
                // **PERUBAHAN: Bisa tetap tampilkan pesan success untuk upload**
                $_SESSION['message'] = "Bukti pembayaran berhasil diupload!";
                $_SESSION['message_type'] = 'success';
                redirect("order-detail.php?id=$order_id");
            } else {
                $_SESSION['message'] = "Gagal mengupload file";
                $_SESSION['message_type'] = 'error';
            }
        }
    } else {
        $_SESSION['message'] = "Silakan pilih file bukti pembayaran";
        $_SESSION['message_type'] = 'error';
    }
}

require_once 'includes/header.php';
?>

<!-- Kode HTML selanjutnya tetap sama -->

<div class="page-content">
    <div class="container">
        <div class="upload-payment-container">
            <h1>Upload Bukti Pembayaran</h1>
            
            <div class="order-info-card">
                <h3>Informasi Pesanan</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="label">Nomor Pesanan:</span>
                        <span class="value">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Total Pembayaran:</span>
                        <span class="value">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Nama:</span>
                        <span class="value"><?php echo htmlspecialchars($order['fullname']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Tanggal Pesan:</span>
                        <span class="value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="payment-instruction-card">
                <h3>Instruksi Pembayaran</h3>
                <ol>
                    <li>Transfer ke rekening berikut:
                        <div class="bank-details">
                            <div class="bank-item">
                                <strong>Bank BCA</strong><br>
                                No. Rekening: <strong>1234567890</strong><br>
                                Atas Nama: <strong>FASHION STORE</strong>
                            </div>
                        </div>
                    </li>
                    <li>Jumlah transfer: <strong>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></strong></li>
                    <li>Gunakan nama Anda sebagai nama pengirim</li>
                    <li>Upload bukti transfer di bawah ini</li>
                </ol>
            </div>
            
            <div class="upload-form-card">
                <h3>Form Upload Bukti Transfer</h3>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="payment_proof">File Bukti Pembayaran *</label>
                        <p class="form-help">Format: JPG, PNG, PDF (Maks. 5MB)</p>
                        <input type="file" id="payment_proof" name="payment_proof" 
                               accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Catatan Tambahan (Opsional)</label>
                        <textarea id="notes" name="notes" rows="3" 
                                  placeholder="Misal: Nama pengirim berbeda, sudah transfer via mobile banking, dll..."></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <a href="order-detail.php?id=<?php echo $order_id; ?>" class="btn btn-secondary">
                            Nanti Saja
                        </a>
                        <button type="submit" class="btn btn-primary">
                            Upload Bukti
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="upload-tips">
                <h4>Tips Upload Bukti:</h4>
                <ul>
                    <li>Pastikan bukti transfer jelas terbaca</li>
                    <li>Tanggal transfer harus hari ini</li>
                    <li>Nama pengirim harus sesuai dengan nama pemesan</li>
                    <li>Jika menggunakan nama orang lain, beri keterangan di catatan</li>
                    <li>File tidak boleh lebih dari 5MB</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
.upload-payment-container {
    max-width: 800px;
    margin: 0 auto;
}

.order-info-card,
.payment-instruction-card,
.upload-form-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    padding: 2rem;
    margin-bottom: 2rem;
}

.order-info-card h3,
.payment-instruction-card h3,
.upload-form-card h3 {
    margin: 0 0 1.5rem 0;
    color: #333;
    border-bottom: 2px solid #f8f9fa;
    padding-bottom: 0.5rem;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.info-item {
    display: flex;
    flex-direction: column;
}

.info-item .label {
    font-weight: 600;
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 0.2rem;
}

.info-item .value {
    color: #333;
    font-size: 1.1rem;
}

.bank-details {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 4px;
    margin: 1rem 0;
}

.bank-item {
    font-size: 1rem;
}

.payment-instruction-card ol {
    padding-left: 1.5rem;
    margin: 1rem 0;
}

.payment-instruction-card li {
    margin-bottom: 1rem;
    line-height: 1.6;
}

.form-help {
    font-size: 0.9rem;
    color: #666;
    margin: 0.2rem 0 0.5rem 0;
}

.form-group input[type="file"] {
    padding: 0.5rem;
    border: 2px dashed #dee2e6;
    border-radius: 4px;
    width: 100%;
    background: #f8f9fa;
}

.form-group input[type="file"]:hover {
    border-color: #3498db;
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
}

.form-actions .btn {
    flex: 1;
    padding: 1rem;
}

.upload-tips {
    background: #fff8e1;
    border-left: 4px solid #ffc107;
    padding: 1.5rem;
    border-radius: 4px;
    margin-top: 2rem;
}

.upload-tips h4 {
    margin: 0 0 1rem 0;
    color: #856404;
}

.upload-tips ul {
    margin: 0;
    padding-left: 1.5rem;
}

.upload-tips li {
    margin-bottom: 0.5rem;
    color: #856404;
}
</style>

<?php require_once 'includes/footer.php'; ?>