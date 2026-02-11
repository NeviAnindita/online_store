<?php
// File: orders.php
require_once 'config.php';

// Jika belum login, redirect ke login
if (!isLoggedIn()) {
    $_SESSION['message'] = "Silakan login terlebih dahulu untuk melihat pesanan";
    $_SESSION['message_type'] = 'error';
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Ambil semua pesanan user
$stmt = $pdo->prepare("
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           SUM(oi.quantity) as total_items
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.order_date DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <h1>Riwayat Pesanan</h1>
        
        <?php if (empty($orders)): ?>
            <div class="empty-orders">
                <div class="empty-icon">📦</div>
                <h3>Belum ada pesanan</h3>
                <p>Anda belum pernah melakukan pesanan.</p>
                <a href="products.php" class="btn btn-primary">Mulai Belanja</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): 
                    // Tentukan warna status
                    $status_class = '';
                    switch ($order['status']) {
                        case 'pending': $status_class = 'status-pending'; break;
                        case 'processing': $status_class = 'status-processing'; break;
                        case 'shipped': $status_class = 'status-shipped'; break;
                        case 'delivered': $status_class = 'status-delivered'; break;
                        case 'cancelled': $status_class = 'status-cancelled'; break;
                    }
                    
                    // Format tanggal
                    $order_date = date('d M Y', strtotime($order['order_date']));
                ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-info">
                            <h3>Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h3>
                            <p class="order-date"><?php echo $order_date; ?></p>
                        </div>
                        <div class="order-status <?php echo $status_class; ?>">
                            <?php 
                            $status_text = [
                                'pending' => 'Menunggu Pembayaran',
                                'processing' => 'Diproses',
                                'shipped' => 'Dikirim',
                                'delivered' => 'Selesai',
                                'cancelled' => 'Dibatalkan'
                            ];
                            echo $status_text[$order['status']]; 
                            ?>
                        </div>
                    </div>
                    
                    <div class="order-body">
                        <div class="order-details">
                            <div class="detail-item">
                                <span class="label">Total Pesanan:</span>
                                <span class="value">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="label">Jumlah Item:</span>
                                <span class="value"><?php echo $order['total_items']; ?> barang</span>
                            </div>
                            <div class="detail-item">
                                <span class="label">Metode Pembayaran:</span>
                                <span class="value">
                                    <?php echo $order['payment_method'] == 'transfer' ? 'Transfer Bank' : 'COD'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="order-actions">
                            <a href="order-detail.php?id=<?php echo $order['id']; ?>" class="btn btn-sm">
                                Lihat Detail
                            </a>
                            
                            <?php if ($order['status'] == 'pending'): ?>
                                <a href="payment.php?order_id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">
                                    Bayar Sekarang
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* ===== VARIABLES CSS - Warna Lebih Kontras ===== */
:root {
    --primary: #003366;           /* Biru lebih gelap - kontras tinggi */
    --primary-light: #00509e;     /* Biru lebih terang tapi tetap kontras */
    --secondary: #1a1a1a;         /* Hitam pekat */
    --accent: #ff4500;           /* Oranye merah terang */
    --accent-dark: #cc3700;      /* Oranye lebih gelap */
    --dark: #000000;             /* Hitam untuk teks utama */
    --light: #ffffff;            /* Putih bersih */
    --light-bg: #ffffff;         /* Putih untuk background */
    --success: #006400;          /* Hijau gelap - kontras tinggi */
    --warning: #b8860b;          /* Kuning gelap/emas */
    --danger: #8b0000;           /* Merah gelap - kontras tinggi */
    --info: #006994;             /* Biru laut gelap */
    --gray: #444444;             /* Abu-abu gelap untuk teks sekunder */
    --gray-light: #cccccc;       /* Abu-abu sedang untuk border */
    --border-radius: 12px;
    --shadow: 0 5px 15px rgba(0,0,0,0.15); /* Shadow lebih kuat */
    --shadow-strong: 0 10px 30px rgba(0,0,0,0.25);
    --transition: all 0.3s ease;
}

.empty-orders {
    text-align: center;
    padding: 4rem 2rem;
    background: var(--light-bg);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    margin-top: 2rem;
    border: 3px solid var(--gray-light); /* Border lebih tebal */
}

.empty-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
    color: var(--primary);
}

.empty-orders h3 {
    color: var(--dark);
    margin-bottom: 1rem;
    font-weight: 700; /* Lebih tebal */
}

.empty-orders p {
    color: var(--gray);
    margin-bottom: 2rem;
    font-weight: 500; /* Sedikit lebih tebal */
}

.orders-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    margin-top: 2rem;
}

.order-card {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    overflow: hidden;
    transition: var(--transition);
    border: 2px solid var(--gray-light); /* Border lebih tebal */
}

.order-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-strong);
    border-color: var(--primary); /* Border berubah warna saat hover */
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    background: linear-gradient(135deg, #f0f8ff 0%, #e6f2ff 100%); /* Biru sangat terang */
    border-bottom: 2px solid var(--primary); /* Border lebih tebal */
}

.order-info h3 {
    margin: 0 0 0.5rem 0;
    font-size: 1.2rem;
    color: var(--dark);
    font-weight: 700; /* Lebih tebal */
}

.order-date {
    margin: 0;
    color: var(--gray);
    font-size: 0.9rem;
    font-weight: 500; /* Sedikit lebih tebal */
}

.order-status {
    padding: 0.6rem 1.2rem; /* Padding lebih besar */
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 700; /* Lebih tebal */
    text-transform: uppercase;
    border: 2px solid transparent; /* Border awal */
}

.status-pending {
    background: linear-gradient(135deg, #fff8e1, #ffecb3); /* Kuning lebih terang */
    color: #5d4037; /* Coklat gelap untuk kontras */
    border-color: #ffc107; /* Border kuning */
}

.status-processing {
    background: linear-gradient(135deg, #e1f5fe, #b3e5fc); /* Biru muda */
    color: #01579b; /* Biru gelap untuk kontras */
    border-color: #03a9f4; /* Border biru */
}

.status-shipped {
    background: linear-gradient(135deg, var(--primary-light), var(--primary));
    color: white;
    border-color: var(--primary);
    font-weight: 800; /* Ekstra tebal */
}

.status-delivered {
    background: linear-gradient(135deg, #006400, #004d00); /* Hijau gelap */
    color: white;
    border-color: #006400;
    font-weight: 800; /* Ekstra tebal */
}

.status-cancelled {
    background: linear-gradient(135deg, #8b0000, #660000); /* Merah gelap */
    color: white;
    border-color: #8b0000;
    font-weight: 800; /* Ekstra tebal */
}

.order-body {
    padding: 1.5rem;
}

.order-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0; /* Padding lebih besar */
    border-bottom: 2px solid var(--gray-light); /* Border lebih tebal */
    background: rgba(0, 51, 102, 0.02); /* Background biru sangat transparan */
    border-radius: 8px;
    padding-left: 10px;
    padding-right: 10px;
}

.detail-item:last-child {
    border-bottom: none;
}

.label {
    color: var(--dark);
    font-weight: 600; /* Lebih tebal */
    font-size: 0.95rem;
}

.value {
    font-weight: 700; /* Lebih tebal */
    color: var(--primary); /* Warna biru gelap */
    font-size: 1.05rem;
}

.order-actions {
    display: flex;
    gap: 0.5rem;
    justify-content: flex-end;
    padding-top: 1rem;
    border-top: 2px solid var(--gray-light); /* Border lebih tebal */
}

.btn-sm {
    padding: 0.6rem 1.2rem; /* Padding lebih besar */
    font-size: 0.9rem;
    border-radius: 8px;
    font-weight: 700; /* Lebih tebal */
    transition: var(--transition);
    border: 2px solid transparent; /* Border untuk semua tombol */
}

.btn {
    background: var(--primary);
    color: white;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-family: inherit;
    border-radius: 8px;
    font-weight: 600;
}

.btn:hover {
    background: var(--primary-light);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 51, 102, 0.3);
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    border: none;
    font-weight: 700; /* Lebih tebal */
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--primary-light), var(--primary));
    box-shadow: 0 5px 15px rgba(0, 51, 102, 0.4);
}

@media (max-width: 768px) {
    .order-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .order-details {
        grid-template-columns: 1fr;
    }
    
    .order-actions {
        flex-direction: column;
    }
    
    .order-actions .btn {
        width: 100%;
    }
}
/* ===== ORDERS PAGE STYLES - WARNA LEBIH KONTRAS ===== */
.page-content {
    padding: 40px 0;
    min-height: 70vh;
    background: linear-gradient(135deg, #f8f9ff 0%, #e8eaff 100%); /* Biru sangat terang */
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* Page Header */
.page-header {
    margin-bottom: 40px;
    text-align: center;
}

.page-header h1 {
    font-size: 2.5rem;
    color: var(--dark);
    margin-bottom: 10px;
    font-weight: 800; /* Ekstra tebal */
    position: relative;
    display: inline-block;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.1);
}

.page-header h1::after {
    content: '';
    position: absolute;
    bottom: -15px;
    left: 50%;
    transform: translateX(-50%);
    width: 120px; /* Lebih lebar */
    height: 5px; /* Lebih tebal */
    background: linear-gradient(to right, var(--primary), var(--accent));
    border-radius: 2px;
}

.page-header p {
    color: var(--gray);
    font-size: 1.1rem;
    max-width: 600px;
    margin: 30px auto 0;
    font-weight: 500; /* Sedikit lebih tebal */
}

/* Empty Orders State */
.empty-orders {
    text-align: center;
    padding: 60px 30px;
    background: var(--light-bg);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-strong);
    margin: 40px 0;
    border: 3px solid var(--gray-light); /* Border lebih tebal */
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.empty-icon {
    font-size: 5rem;
    color: var(--primary);
    margin-bottom: 25px;
    opacity: 1; /* Full opacity */
    animation: bounce 2s infinite;
    filter: drop-shadow(2px 2px 4px rgba(0,0,0,0.1));
}

@keyframes bounce {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}

.empty-orders h3 {
    font-size: 1.8rem;
    color: var(--dark);
    margin-bottom: 15px;
    font-weight: 800; /* Ekstra tebal */
}

.empty-orders p {
    color: var(--gray);
    font-size: 1.1rem;
    margin-bottom: 30px;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
    line-height: 1.6;
    font-weight: 500; /* Sedikit lebih tebal */
}

/* Orders List */
.orders-list {
    display: flex;
    flex-direction: column;
    gap: 25px;
    margin-top: 30px;
}

/* Order Card */
.order-card {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    overflow: hidden;
    transition: var(--transition);
    border: 2px solid var(--gray-light); /* Border lebih tebal */
    animation: slideIn 0.5s ease forwards;
    animation-delay: calc(var(--order-index, 0) * 0.1s);
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.order-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-strong);
    border-color: var(--primary);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 25px 30px;
    background: linear-gradient(135deg, #e8f4ff, #d6eaff); /* Biru lebih kontras */
    border-bottom: 2px solid var(--primary); /* Border lebih tebal */
}

.order-info h3 {
    font-size: 1.3rem;
    color: var(--dark);
    margin-bottom: 8px;
    font-weight: 800; /* Ekstra tebal */
    display: flex;
    align-items: center;
    gap: 10px;
}

.order-info h3::before {
    content: '#';
    color: var(--primary);
    font-weight: 900; /* Ekstra tebal */
}

.order-date {
    color: var(--gray);
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600; /* Lebih tebal */
}

.order-date::before {
    content: '📅';
    font-size: 0.9rem;
}

/* Order Status */
.order-status {
    padding: 10px 25px; /* Padding lebih besar */
    border-radius: 50px;
    font-size: 0.85rem;
    font-weight: 800; /* Ekstra tebal */
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 8px;
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
    border: 2px solid transparent; /* Border untuk semua status */
}

.order-status::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    width: 6px;
    height: 100%;
    background: rgba(255,255,255,0.5); /* Lebih terang */
}

.status-pending {
    background: linear-gradient(135deg, var(--warning), #ff9800);
    color: #5d4037; /* Coklat gelap untuk kontras */
    border-color: var(--warning);
}

.status-processing {
    background: linear-gradient(135deg, var(--info), #0277bd);
    color: white;
    border-color: var(--info);
    font-weight: 800; /* Ekstra tebal */
}

.status-shipped {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: white;
    border-color: var(--primary);
    font-weight: 900; /* Ekstra tebal */
}

.status-delivered {
    background: linear-gradient(135deg, var(--success), #004d00);
    color: white;
    border-color: var(--success);
    font-weight: 900; /* Ekstra tebal */
}

.status-cancelled {
    background: linear-gradient(135deg, var(--danger), #660000);
    color: white;
    border-color: var(--danger);
    font-weight: 900; /* Ekstra tebal */
}

/* Order Body */
.order-body {
    padding: 30px;
}

.order-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
    padding: 20px;
    background: rgba(0, 51, 102, 0.05); /* Biru transparan lebih kelihatan */
    border-radius: var(--border-radius);
    border: 2px solid var(--gray-light); /* Border lebih tebal */
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background: var(--light-bg);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    transition: var(--transition);
    border: 1px solid var(--gray-light); /* Border untuk tiap item */
}

.detail-item:hover {
    transform: translateX(5px);
    box-shadow: var(--shadow-strong);
    border-color: var(--primary); /* Border berubah warna saat hover */
}

.detail-item .label {
    color: var(--dark);
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700; /* Lebih tebal */
}

.detail-item .label::before {
    content: '•';
    color: var(--primary);
    font-weight: bold;
    font-size: 1.2rem;
}

.detail-item .value {
    font-size: 1.1rem;
    font-weight: 800; /* Ekstra tebal */
    color: var(--dark);
}

.detail-item .value.amount {
    color: var(--primary);
    font-size: 1.2rem;
    font-weight: 900; /* Ekstra tebal */
}

.detail-item .value.items {
    color: var(--accent);
    font-weight: 800; /* Ekstra tebal */
}

/* Payment Method */
.payment-method {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 20px; /* Padding lebih besar */
    background: rgba(0, 51, 102, 0.1); /* Lebih kelihatan */
    border-radius: 20px;
    font-weight: 700; /* Lebih tebal */
    color: var(--primary);
    border: 1px solid rgba(0, 51, 102, 0.2); /* Border untuk payment method */
}

.payment-method.transfer::before {
    content: '🏦';
}

.payment-method.cod::before {
    content: '💵';
}

/* Order Actions */
.order-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
    padding-top: 25px;
    border-top: 2px solid var(--gray-light); /* Border lebih tebal */
}

.order-actions .btn {
    padding: 12px 25px;
    font-weight: 700; /* Lebih tebal */
    display: flex;
    align-items: center;
    gap: 8px;
    border-radius: var(--border-radius);
    transition: var(--transition);
    border: 2px solid transparent; /* Border untuk semua tombol */
}

.order-actions .btn:hover {
    transform: translateY(-3px); /* Efek lebih besar */
    box-shadow: 0 8px 20px rgba(0, 51, 102, 0.4); /* Shadow lebih kuat */
}

.btn-detail {
    background: rgba(0, 51, 102, 0.1);
    color: var(--primary);
    border: 2px solid var(--primary);
    font-weight: 700; /* Lebih tebal */
}

.btn-detail:hover {
    background: var(--primary);
    color: white;
}

.btn-pay {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: white;
    border: none;
    animation: pulse 2s infinite;
    font-weight: 800; /* Ekstra tebal */
}

@keyframes pulse {
    0%, 100% {
        box-shadow: 0 0 0 0 rgba(0, 51, 102, 0.6);
    }
    50% {
        box-shadow: 0 0 0 15px rgba(0, 51, 102, 0);
    }
}

/* Progress Bar for Order Status */
.order-progress {
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: relative;
    margin: 30px 0;
    padding: 0 20px;
}

.order-progress::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 5px; /* Lebih tebal */
    background: var(--gray-light);
    transform: translateY(-50%);
    z-index: 1;
}

.progress-step {
    position: relative;
    z-index: 2;
    text-align: center;
    width: 25%;
}

.progress-dot {
    width: 35px; /* Lebih besar */
    height: 35px; /* Lebih besar */
    background: var(--light-bg);
    border: 3px solid var(--gray-light);
    border-radius: 50%;
    margin: 0 auto 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
    font-weight: 900; /* Ekstra tebal */
    transition: var(--transition);
}

.progress-step.active .progress-dot {
    background: var(--primary);
    border-color: var(--primary);
    color: white;
    transform: scale(1.1);
}

.progress-step.completed .progress-dot {
    background: var(--success);
    border-color: var(--success);
    color: white;
    transform: scale(1.1);
}

.progress-label {
    font-size: 0.8rem;
    color: var(--gray);
    font-weight: 700; /* Lebih tebal */
}

/* Order Timeline */
.order-timeline {
    margin: 30px 0;
    padding: 20px;
    background: var(--light-bg);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    border: 2px solid var(--gray-light); /* Border lebih tebal */
}

.timeline-item {
    display: flex;
    gap: 20px;
    padding: 15px 0;
    border-bottom: 2px solid var(--gray-light); /* Border lebih tebal */
    position: relative;
}

.timeline-item:last-child {
    border-bottom: none;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: 30px;
    top: 0;
    bottom: 0;
    width: 3px; /* Lebih tebal */
    background: var(--primary);
}

.timeline-icon {
    width: 60px;
    height: 60px;
    background: rgba(0, 51, 102, 0.15); /* Lebih kelihatan */
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
    font-size: 1.5rem;
    flex-shrink: 0;
    position: relative;
    z-index: 2;
    border: 2px solid rgba(0, 51, 102, 0.3); /* Border untuk icon */
}

.timeline-content {
    flex: 1;
}

.timeline-title {
    font-weight: 800; /* Ekstra tebal */
    color: var(--dark);
    margin-bottom: 5px;
}

.timeline-date {
    color: var(--gray);
    font-size: 0.9rem;
    font-weight: 600; /* Lebih tebal */
}

/* Responsive Design */
@media (max-width: 992px) {
    .order-header {
        flex-direction: column;
        align-items: stretch;
        gap: 20px;
    }
    
    .order-status {
        align-self: flex-start;
    }
    
    .order-progress {
        display: none;
    }
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 2rem;
    }
    
    .order-details {
        grid-template-columns: 1fr;
    }
    
    .order-actions {
        flex-direction: column;
    }
    
    .order-actions .btn {
        width: 100%;
        justify-content: center;
    }
    
    .timeline-item {
        flex-direction: column;
        text-align: center;
    }
    
    .timeline-item::before {
        display: none;
    }
    
    .timeline-icon {
        margin: 0 auto;
    }
}

@media (max-width: 576px) {
    .order-body {
        padding: 20px;
    }
    
    .detail-item {
        flex-direction: column;
        gap: 10px;
        text-align: center;
    }
    
    .empty-orders {
        padding: 40px 20px;
    }
    
    .empty-icon {
        font-size: 4rem;
    }
}

/* Order Summary Box */
.order-summary {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: white;
    padding: 25px;
    border-radius: var(--border-radius);
    margin-bottom: 30px;
    box-shadow: var(--shadow-strong);
    border: 2px solid rgba(255,255,255,0.2); /* Border untuk kontras */
}

.summary-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid rgba(255,255,255,0.3); /* Border lebih tebal */
}

.summary-title {
    font-size: 1.4rem;
    font-weight: 800; /* Ekstra tebal */
}

.summary-badge {
    background: rgba(255,255,255,0.3); /* Lebih transparan */
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 700; /* Lebih tebal */
}

.summary-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.summary-item {
    text-align: center;
    padding: 15px;
    background: rgba(255,255,255,0.15); /* Lebih transparan */
    border-radius: var(--border-radius);
    border: 1px solid rgba(255,255,255,0.2); /* Border untuk tiap item */
}

.summary-label {
    font-size: 0.9rem;
    opacity: 0.9;
    margin-bottom: 5px;
    font-weight: 600; /* Lebih tebal */
}

.summary-value {
    font-size: 1.3rem;
    font-weight: 900; /* Ekstra tebal */
}

/* Loading State */
.orders-loading {
    text-align: center;
    padding: 60px;
}

.loading-spinner {
    width: 60px; /* Lebih besar */
    height: 60px; /* Lebih besar */
    border: 4px solid rgba(0, 51, 102, 0.2); /* Lebih tebal dan kelihatan */
    border-radius: 50%;
    border-top-color: var(--primary);
    animation: spin 1s linear infinite;
    margin: 0 auto 20px;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Print Styles */
@media print {
    .order-actions,
    .empty-orders .btn {
        display: none;
    }
    
    .order-card {
        box-shadow: none;
        border: 2px solid #000; /* Border lebih tebal untuk print */
    }
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-top: 40px;
}

.page-link {
    padding: 10px 18px;
    background: var(--light-bg);
    border: 2px solid var(--gray-light); /* Border lebih tebal */
    border-radius: var(--border-radius);
    color: var(--dark);
    font-weight: 700; /* Lebih tebal */
    text-decoration: none;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 5px;
}

.page-link:hover {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

.page-link.active {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
    font-weight: 800; /* Ekstra tebal */
}

/* Filter Section */
.filter-section {
    background: var(--light-bg);
    padding: 20px;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    margin-bottom: 30px;
    border: 2px solid var(--gray-light); /* Border lebih tebal */
}

.filter-form {
    display: flex;
    gap: 15px;
    align-items: flex-end;
}

.filter-group {
    flex: 1;
}

.filter-group label {
    display: block;
    margin-bottom: 8px;
    color: var(--dark);
    font-weight: 700; /* Lebih tebal */
    font-size: 0.95rem;
}

.filter-group select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid var(--gray-light);
    border-radius: var(--border-radius);
    font-size: 1rem;
    transition: var(--transition);
    background: var(--light-bg);
    font-weight: 500; /* Sedikit lebih tebal */
}

.filter-group select:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(0, 51, 102, 0.1);
}

.filter-btn {
    padding: 12px 30px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: var(--border-radius);
    font-weight: 700; /* Lebih tebal */
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
    border: 2px solid transparent; /* Border untuk tombol */
}

.filter-btn:hover {
    background: var(--primary-light);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 51, 102, 0.3);
    border-color: var(--primary);
}

@media (max-width: 768px) {
    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-btn {
        width: 100%;
        justify-content: center;
    }
}

/* Quick Stats */
.quick-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: var(--light-bg);
    padding: 25px;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    text-align: center;
    transition: var(--transition);
    border: 2px solid var(--gray-light); /* Border lebih tebal */
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-strong);
    border-color: var(--primary);
}

.stat-icon {
    font-size: 2.5rem;
    margin-bottom: 15px;
    color: var(--primary);
    filter: drop-shadow(2px 2px 4px rgba(0,0,0,0.1));
}

.stat-value {
    font-size: 2rem;
    font-weight: 900; /* Ekstra tebal */
    color: var(--primary);
    margin-bottom: 5px;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.1);
}

.stat-label {
    color: var(--gray);
    font-size: 0.95rem;
    font-weight: 600; /* Lebih tebal */
}
</style>

<?php require_once 'includes/footer.php'; ?>