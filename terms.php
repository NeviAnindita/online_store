<?php
// File: terms.php
require_once 'config.php';

$page_title = "Syarat & Ketentuan";
require_once 'includes/header.php';

// Cek jika datang dari checkout
$from_checkout = isset($_GET['from']) && $_GET['from'] == 'checkout';
$redirect_to = isset($_GET['redirect']) ? urldecode($_GET['redirect']) : 'checkout.php';
?>

<div class="container py-4">
    <?php if ($from_checkout): ?>
    <div class="alert alert-primary d-flex align-items-center border-3 border-start" role="alert" style="background: linear-gradient(135deg, #1a237e, #283593); color: white;">
        <i class="fas fa-shopping-cart me-3 fs-4"></i>
        <div>
            <h5 class="mb-1 fw-bold">Penyelesaian Checkout</h5>
            <p class="mb-0">Anda harus menyetujui Syarat & Ketentuan untuk melanjutkan.</p>
        </div>
    </div>
    <?php endif; ?>

    <div class="text-center mb-5">
        <h1 class="fw-bold mb-2 text-dark">Syarat & Ketentuan</h1>
        <p class="text-dark fw-medium">Terakhir diperbarui: <?php echo date('d F Y'); ?></p>
    </div>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card border-2 border-dark shadow-lg mb-4">
                <div class="card-body p-4">
                    <!-- Section 1 -->
                    <div class="mb-5">
                        <h3 class="mb-3 fw-bold" style="color: #0d47a1;">1. Penerimaan Syarat dan Ketentuan</h3>
                        <p class="text-dark">Dengan mengakses dan menggunakan FashionStore, Anda setuju untuk terikat dengan syarat dan ketentuan ini.</p>
                        <div class="alert alert-warning border-3 border-start border-warning" style="background-color: #fff3cd; color: #856404;">
                            <strong class="text-dark">⚠ PENTING:</strong> Syarat dan Ketentuan ini merupakan perjanjian yang mengikat secara hukum antara Anda dan FashionStore.
                        </div>
                    </div>

                    <!-- Section 2 -->
                    <div class="mb-5">
                        <h3 class="mb-3 fw-bold" style="color: #0d47a1;">2. Pendaftaran & Akun Pengguna</h3>
                        <p class="text-dark fw-bold">Persyaratan Pendaftaran:</p>
                        <ul class="list-unstyled">
                            <li class="mb-2"><span class="badge bg-primary me-2">✓</span>Berusia minimal 17 tahun atau dengan izin orang tua/wali</li>
                            <li class="mb-2"><span class="badge bg-primary me-2">✓</span>Menyediakan informasi yang akurat dan lengkap</li>
                            <li class="mb-2"><span class="badge bg-primary me-2">✓</span>Memiliki alamat email yang valid</li>
                        </ul>
                        <p class="text-dark fw-bold mt-4">Tanggung Jawab Akun:</p>
                        <ul class="list-unstyled">
                            <li class="mb-2"><span class="badge bg-dark me-2">•</span>Menjaga kerahasiaan informasi akun</li>
                            <li class="mb-2"><span class="badge bg-dark me-2">•</span>Laporkan aktivitas mencurigakan</li>
                            <li class="mb-2"><span class="badge bg-dark me-2">•</span>Bertanggung jawab atas semua aktivitas akun</li>
                        </ul>
                    </div>

                    <!-- Section 3 -->
                    <div class="mb-5">
                        <h3 class="mb-3 fw-bold" style="color: #0d47a1;">3. Pemesanan & Pembayaran</h3>
                        <p class="text-dark fw-bold">Proses Pemesanan:</p>
                        <ol class="list-unstyled">
                            <li class="mb-2"><span class="badge bg-success me-2">1</span>Pilih produk dan tambahkan ke keranjang</li>
                            <li class="mb-2"><span class="badge bg-success me-2">2</span>Isi informasi pengiriman dan pembayaran</li>
                            <li class="mb-2"><span class="badge bg-success me-2">3</span>Konfirmasi pemesanan</li>
                            <li class="mb-2"><span class="badge bg-success me-2">4</span>Tunggu konfirmasi dari FashionStore</li>
                        </ol>
                        <p class="text-dark fw-bold mt-4">Metode Pembayaran:</p>
                        <ul class="list-unstyled">
                            <li class="mb-2"><span class="badge bg-info text-dark me-2">🏦</span>Transfer Bank (BCA, Mandiri, BNI)</li>
                            <li class="mb-2"><span class="badge bg-info text-dark me-2">💵</span>COD (Cash on Delivery)</li>
                        </ul>
                    </div>

                    <!-- Section 4 -->
                    <div class="mb-5">
                        <h3 class="mb-3 fw-bold" style="color: #0d47a1;">4. Privasi & Keamanan</h3>
                        <p class="text-dark">Kami melindungi data pribadi Anda sesuai dengan kebijakan privasi kami.</p>
                        <ul class="list-unstyled">
                            <li class="mb-2"><span class="badge bg-secondary me-2">🔒</span>Data disimpan dengan enkripsi SSL</li>
                            <li class="mb-2"><span class="badge bg-secondary me-2">📊</span>Informasi hanya digunakan untuk keperluan layanan</li>
                            <li class="mb-2"><span class="badge bg-secondary me-2">🚫</span>Tidak membagikan data ke pihak ketiga tanpa izin</li>
                        </ul>
                    </div>

                    <!-- Accept Section -->
                    <div class="border-top border-2 border-dark pt-4 mt-5">
                        <?php if (isLoggedIn()): ?>
                            <div class="mb-4 p-3 bg-light border border-dark rounded">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="agreeTerms" style="width: 1.5rem; height: 1.5rem;">
                                    <label class="form-check-label fw-bold text-dark" for="agreeTerms" style="font-size: 1.1rem;">
                                        ✅ Saya telah membaca dan menyetujui Syarat dan Ketentuan FashionStore
                                    </label>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-3 d-md-flex justify-content-md-center">
                                <!-- Tombol Setujui (tetap ada tapi disabled tanpa centang) -->
                                <button id="acceptBtn" class="btn btn-primary px-5 py-3 fw-bold" disabled>
                                    <i class="fas fa-check-circle me-2"></i>
                                    <?php echo $from_checkout ? 'Setujui & Lanjutkan Checkout' : 'Setujui'; ?>
                                </button>
                                
                                <!-- Tombol Kembali ke checkout.php -->
                                <a href="checkout.php" class="btn btn-outline-dark border-2 px-5 py-3 fw-bold">
                                    <i class="fas fa-arrow-left me-2"></i> Kembali ke Checkout
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="text-center p-4 bg-light border border-dark rounded">
                                <p class="mb-3 fw-bold text-dark">Silakan login untuk menyetujui Syarat dan Ketentuan</p>
                                <a href="login.php?redirect=<?php echo urlencode('terms.php' . ($from_checkout ? '?from=checkout&redirect=' . urlencode($redirect_to) : '')); ?>" 
                                   class="btn btn-dark px-5 py-2 fw-bold">
                                    <i class="fas fa-sign-in-alt me-2"></i> Login Sekarang
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const agreeCheckbox = document.getElementById('agreeTerms');
    const acceptBtn = document.getElementById('acceptBtn');
    const urlParams = new URLSearchParams(window.location.search);
    const fromCheckout = urlParams.get('from') === 'checkout';
    const redirectTo = urlParams.get('redirect') || 'checkout.php';
    
    // Checkbox validation
    if (agreeCheckbox && acceptBtn) {
        agreeCheckbox.addEventListener('change', function() {
            acceptBtn.disabled = !this.checked;
            if (this.checked) {
                acceptBtn.classList.remove('btn-secondary');
                acceptBtn.classList.add('btn-success');
            } else {
                acceptBtn.classList.remove('btn-success');
                acceptBtn.classList.add('btn-primary');
            }
        });
        
        acceptBtn.addEventListener('click', function() {
            if (!this.disabled) {
                // Save to localStorage
                localStorage.setItem('termsAccepted', 'true');
                localStorage.setItem('termsAcceptedDate', new Date().toISOString());
                
                // Show loading
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Memproses...';
                this.disabled = true;
                
                // Simulate API call
                setTimeout(() => {
                    // Show success
                    const successAlert = document.createElement('div');
                    successAlert.className = 'alert alert-success alert-dismissible fade show position-fixed top-0 end-0 m-3';
                    successAlert.style.zIndex = '9999';
                    successAlert.innerHTML = `
                        <strong>Berhasil!</strong> Anda telah menyetujui Syarat dan Ketentuan.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    `;
                    document.body.appendChild(successAlert);
                    
                    // Redirect after delay
                    setTimeout(() => {
                        if (fromCheckout) {
                            window.location.href = redirectTo + '?terms_accepted=true';
                        } else {
                            window.location.href = 'index.php';
                        }
                    }, 1500);
                }, 1000);
            }
        });
        
        // Auto-check if previously accepted
        if (localStorage.getItem('termsAccepted') === 'true') {
            agreeCheckbox.checked = true;
            acceptBtn.disabled = false;
            acceptBtn.classList.add('btn-success');
        }
    }
    
    // Keyboard shortcut
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + Enter to accept
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            if (acceptBtn && !acceptBtn.disabled) {
                acceptBtn.click();
            }
        }
        // Escape to go back
        if (e.key === 'Escape') {
            window.location.href = 'checkout.php';
        }
    });
});
</script>

<style>
/* HIGH CONTRAST STYLING */
:root {
    --primary-dark: #0d47a1;      /* Dark blue for better contrast */
    --primary: #1565c0;           /* Primary blue */
    --secondary-dark: #212121;    /* Dark gray */
    --light-bg: #f8f9fa;          /* Light background */
    --dark-text: #000000;         /* Black text */
    --white: #ffffff;             /* White */
    --success-dark: #1b5e20;      /* Dark green */
    --warning-dark: #ff6f00;      /* Dark orange */
}

body {
    background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
    color: var(--dark-text);
}

.card {
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
    border: 2px solid var(--dark-text);
    background: var(--white);
}

.card-body {
    padding: 2.5rem !important;
}

h1 {
    color: var(--dark-text);
    font-weight: 900;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
    position: relative;
    display: inline-block;
    padding-bottom: 15px;
}

h1::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 120px;
    height: 5px;
    background: linear-gradient(90deg, var(--primary-dark), #1565c0);
    border-radius: 3px;
}

h3 {
    color: var(--primary-dark) !important;
    border-bottom: 3px solid var(--primary-dark);
    padding-bottom: 12px;
    margin-bottom: 25px;
    font-weight: 800;
}

.alert {
    border-radius: 10px;
    border: 2px solid;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.alert-primary {
    background: linear-gradient(135deg, #1a237e, #283593);
    color: white;
    border-left: 5px solid #ff4081;
}

.alert-warning {
    background-color: #fff8e1;
    color: #5d4037;
    border-color: #ffb300;
}

.alert-success {
    background-color: #e8f5e9;
    color: #1b5e20;
    border-color: #4caf50;
}

/* List Styling */
.list-unstyled li {
    margin-bottom: 12px;
    padding: 10px 15px;
    background: var(--light-bg);
    border-radius: 8px;
    border-left: 4px solid var(--primary);
    font-weight: 500;
    color: var(--dark-text);
    display: flex;
    align-items: center;
}

.list-unstyled li .badge {
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
}

/* Button Styling */
.btn {
    border-radius: 10px;
    padding: 12px 30px;
    font-weight: 700;
    transition: all 0.3s ease;
    border: 2px solid;
    min-width: 220px;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary-dark), #1976d2);
    border-color: var(--primary-dark);
    color: white;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #1976d2, var(--primary-dark));
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(13, 71, 161, 0.3);
    color: white;
}

.btn-success {
    background: linear-gradient(135deg, #1b5e20, #2e7d32);
    border-color: #1b5e20;
    color: white;
}

.btn-success:hover {
    background: linear-gradient(135deg, #2e7d32, #1b5e20);
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(27, 94, 32, 0.3);
    color: white;
}

.btn-outline-dark {
    background: transparent;
    border-color: var(--secondary-dark);
    color: var(--secondary-dark);
}

.btn-outline-dark:hover {
    background: var(--secondary-dark);
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(33, 33, 33, 0.3);
}

.btn-dark {
    background: var(--secondary-dark);
    border-color: var(--secondary-dark);
    color: white;
}

.btn-dark:hover {
    background: #424242;
    border-color: #424242;
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(33, 33, 33, 0.3);
}

/* Form Check Styling */
.form-check {
    padding: 20px;
    background: var(--light-bg);
    border-radius: 10px;
    margin: 20px 0;
    border: 2px solid var(--dark-text);
}

.form-check-input {
    width: 1.8rem;
    height: 1.8rem;
    cursor: pointer;
    border: 3px solid var(--dark-text);
    margin-right: 15px;
}

.form-check-input:checked {
    background-color: var(--success-dark);
    border-color: var(--success-dark);
    box-shadow: 0 0 0 0.3rem rgba(27, 94, 32, 0.25);
}

.form-check-input:focus {
    border-color: var(--primary-dark);
    box-shadow: 0 0 0 0.3rem rgba(13, 71, 161, 0.25);
}

.form-check-label {
    font-size: 1.2rem;
    color: var(--dark-text);
    font-weight: 700;
    cursor: pointer;
    line-height: 1.5;
}

/* Scrollbar Styling */
.card-body {
    max-height: 600px;
    overflow-y: auto;
    scrollbar-width: thick;
    scrollbar-color: var(--primary-dark) var(--light-bg);
}

.card-body::-webkit-scrollbar {
    width: 12px;
}

.card-body::-webkit-scrollbar-track {
    background: var(--light-bg);
    border-radius: 6px;
    border: 2px solid #ddd;
}

.card-body::-webkit-scrollbar-thumb {
    background: var(--primary-dark);
    border-radius: 6px;
    border: 2px solid var(--light-bg);
}

.card-body::-webkit-scrollbar-thumb:hover {
    background: #0a3d91;
}

/* Loading animation */
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.fa-spinner {
    animation: spin 1s linear infinite;
}

/* Responsive Design */
@media (max-width: 768px) {
    .container {
        padding-left: 20px;
        padding-right: 20px;
    }
    
    .d-md-flex {
        flex-direction: column;
        gap: 15px !important;
    }
    
    .btn {
        width: 100%;
        margin-bottom: 10px;
        min-width: auto;
    }
    
    .card-body {
        padding: 1.5rem !important;
    }
    
    h1 {
        font-size: 1.8rem;
    }
    
    h3 {
        font-size: 1.4rem;
    }
}

/* Print Styles */
@media print {
    .btn, .alert:not(.print-keep), .form-check, .d-flex {
        display: none !important;
    }
    
    h1, h3 {
        color: #000 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .card {
        border: 1px solid #000 !important;
        box-shadow: none !important;
    }
    
    .list-unstyled li {
        border: 1px solid #ddd;
        background: white !important;
        color: #000 !important;
    }
}

/* Focus states for accessibility */
:focus {
    outline: 3px solid #ff4081 !important;
    outline-offset: 2px;
}

/* Badge styling */
.badge {
    font-weight: 700;
    border: 1px solid rgba(0,0,0,0.1);
}

.badge.bg-primary {
    background: linear-gradient(135deg, var(--primary-dark), #1976d2) !important;
}

.badge.bg-success {
    background: linear-gradient(135deg, #1b5e20, #2e7d32) !important;
}

.badge.bg-dark {
    background: linear-gradient(135deg, #212121, #424242) !important;
}

.badge.bg-secondary {
    background: linear-gradient(135deg, #546e7a, #78909c) !important;
}

/* Border utilities */
.border-2 {
    border-width: 2px !important;
}

.border-3 {
    border-width: 3px !important;
}
</style>

<?php require_once 'includes/footer.php'; ?>