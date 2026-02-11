<?php
// admin/customers_create.php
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

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    $_SESSION['redirect_url'] = 'customers_create.php';
    header('Location: login.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        $required_fields = ['fullname', 'email'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Field " . ucfirst($field) . " harus diisi!");
            }
        }
        
        // Validate email format
        if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Format email tidak valid!");
        }
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$_POST['email']]);
        if ($stmt->fetch()) {
            throw new Exception("Email sudah terdaftar!");
        }
        
        // Generate password
        $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : password_hash('password123', PASSWORD_DEFAULT);
        
        // Insert customer
        $stmt = $pdo->prepare("
            INSERT INTO users (
                fullname, 
                email, 
                password, 
                phone, 
                address, 
                role
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $role = $_POST['role'] ?? 'customer';
        
        $stmt->execute([
            $_POST['fullname'],
            $_POST['email'],
            $password,
            $_POST['phone'] ?? '',
            $_POST['address'] ?? '',
            $role
        ]);
        
        $customer_id = $pdo->lastInsertId();
        
        $_SESSION['flash_message'] = "Customer <strong>" . htmlspecialchars($_POST['fullname']) . "</strong> berhasil dibuat!";
        $_SESSION['flash_type'] = 'success';
        
        // Redirect to customers.php with highlight parameter
        redirect("customers.php?highlight=" . $customer_id);
        
    } catch(Exception $e) {
        $error_message = $e->getMessage();
        
        // Store form data in session for repopulation
        $_SESSION['form_data'] = $_POST;
        $_SESSION['flash_message'] = $error_message;
        $_SESSION['flash_type'] = 'danger';
        
        // Stay on the same page to show error
    }
}

// Get form data from session if exists
$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_data']);

// Check for flash messages
$flash_message = $_SESSION['flash_message'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? '';
if (isset($_SESSION['flash_message'])) {
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Customer Baru - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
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
        
        .card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .card-header {
            background-color: white;
            border-bottom: 2px solid #f0f0f0;
            padding: 20px 25px;
            border-radius: 15px 15px 0 0 !important;
        }
        
        .card-title {
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .page-subtitle {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .form-control, .form-select, .form-check-input {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus, .form-check-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }
        
        .required::after {
            content: ' *';
            color: var(--danger);
        }
        
        .back-btn {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 8px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .back-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }
        
        .btn-submit {
            background: var(--success);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-submit:hover {
            background: #05c08d;
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-reset {
            background: var(--warning);
            color: var(--dark);
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-reset:hover {
            background: #e9bc52;
            transform: translateY(-2px);
            color: var(--dark);
        }
        
        .customer-info-card {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .customer-info-card:hover {
            border-color: var(--primary);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.1);
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-note {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            border-left: 4px solid var(--info);
        }
        
        .info-note-title {
            font-weight: 600;
            color: var(--info);
            margin-bottom: 5px;
        }
        
        .info-note-content {
            color: #6c757d;
            font-size: 14px;
        }
        
        .password-field {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .role-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 12px;
            text-transform: uppercase;
        }
        
        .role-customer {
            background: rgba(6, 214, 160, 0.1);
            color: var(--success);
        }
        
        .role-admin {
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary);
        }
        
        .role-staff {
            background: rgba(255, 209, 102, 0.1);
            color: #e6ac00;
        }
        
        @media (max-width: 768px) {
            .page-title {
                font-size: 22px;
            }
            
            .btn-submit, .btn-reset {
                width: 100%;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="admin-header" style="background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 15px 0;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <a href="dashboard.php" class="text-decoration-none d-flex align-items-center gap-2">
                        <i class="bi bi-speedometer2" style="color: var(--primary); font-size: 24px;"></i>
                        <span style="font-size: 20px; font-weight: 700; color: var(--primary);">Admin Panel</span>
                    </a>
                    <span class="text-muted">/</span>
                    <a href="customers.php" class="text-decoration-none text-muted">Customers</a>
                    <span class="text-muted">/</span>
                    <span class="text-dark fw-500">Tambah Customer</span>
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
                                <div class="fw-bold"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></div>
                            </div>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                            <li><a class="dropdown-item" href="customers.php"><i class="bi bi-people"></i> Customers</a></li>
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
            <nav class="col-md-3 col-lg-2 d-md-block sidebar" style="background: white; min-height: calc(100vh - 70px); box-shadow: 2px 0 10px rgba(0,0,0,0.05); padding: 20px 0;">
                <ul class="sidebar-menu" style="list-style: none; padding: 0; margin: 0;">
                    <li class="menu-title" style="padding: 15px 20px 10px; color: #6c757d; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">MAIN MENU</li>
                    <li style="margin-bottom: 5px;">
                        <a href="dashboard.php" style="display: flex; align-items: center; padding: 12px 20px; color: var(--dark); text-decoration: none; transition: all 0.3s; border-left: 3px solid transparent;">
                            <i class="bi bi-speedometer2" style="width: 24px; margin-right: 10px; font-size: 18px;"></i>
                            Dashboard
                        </a>
                    </li>
                    
                    <li class="menu-title" style="padding: 15px 20px 10px; color: #6c757d; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">MANAGEMENT</li>
                    <li style="margin-bottom: 5px;">
                        <a href="products.php" style="display: flex; align-items: center; padding: 12px 20px; color: var(--dark); text-decoration: none; transition: all 0.3s; border-left: 3px solid transparent;">
                            <i class="bi bi-tshirt" style="width: 24px; margin-right: 10px; font-size: 18px;"></i>
                            Products
                        </a>
                    </li>
                    <li style="margin-bottom: 5px;">
                        <a href="orders.php" style="display: flex; align-items: center; padding: 12px 20px; color: var(--dark); text-decoration: none; transition: all 0.3s; border-left: 3px solid transparent;">
                            <i class="bi bi-cart-check" style="width: 24px; margin-right: 10px; font-size: 18px;"></i>
                            Orders
                        </a>
                    </li>
                    <li style="margin-bottom: 5px;">
                        <a href="customers.php" class="active" style="display: flex; align-items: center; padding: 12px 20px; background: rgba(67, 97, 238, 0.1); color: var(--primary); text-decoration: none; border-left: 3px solid var(--primary);">
                            <i class="bi bi-people" style="width: 24px; margin-right: 10px; font-size: 18px;"></i>
                            Customers
                        </a>
                    </li>
                    
                    <li class="menu-title" style="padding: 15px 20px 10px; color: #6c757d; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">SYSTEM</li>
                    <li style="margin-bottom: 5px;">
                        <a href="settings.php" style="display: flex; align-items: center; padding: 12px 20px; color: var(--dark); text-decoration: none; transition: all 0.3s; border-left: 3px solid transparent;">
                            <i class="bi bi-gear" style="width: 24px; margin-right: 10px; font-size: 18px;"></i>
                            Settings
                        </a>
                    </li>
                    <li style="margin-bottom: 5px;">
                        <a href="logout.php" style="display: flex; align-items: center; padding: 12px 20px; color: var(--danger); text-decoration: none; transition: all 0.3s; border-left: 3px solid transparent;">
                            <i class="bi bi-box-arrow-right" style="width: 24px; margin-right: 10px; font-size: 18px;"></i>
                            <span>Logout</span>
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
                            <h1 class="page-title">Tambah Customer Baru</h1>
                            <p class="page-subtitle">Lengkapi informasi customer di bawah ini</p>
                        </div>
                        <div>
                            <a href="customers.php" class="back-btn">
                                <i class="bi bi-arrow-left"></i> Kembali ke Daftar Customer
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Flash Message -->
                <?php if ($flash_message): ?>
                    <div class="alert alert-<?php echo $flash_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $flash_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Create Customer Form -->
                <form method="POST" id="customerForm">
                    <div class="row">
                        <!-- Left Column: Basic Information -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title"><i class="bi bi-person-badge"></i> Informasi Dasar</h5>
                                </div>
                                <div class="card-body">
                                    <div class="customer-info-card">
                                        <h6 class="section-title"><i class="bi bi-person"></i> Data Pribadi</h6>
                                        
                                        <div class="form-group">
                                            <label class="form-label required">Nama Lengkap</label>
                                            <input type="text" name="fullname" class="form-control" 
                                                   placeholder="Masukkan nama lengkap customer"
                                                   value="<?php echo htmlspecialchars($form_data['fullname'] ?? ''); ?>"
                                                   required>
                                            <small class="text-muted">Contoh: John Doe, Jane Smith</small>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label required">Email</label>
                                            <input type="email" name="email" class="form-control" 
                                                   placeholder="customer@example.com"
                                                   value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>"
                                                   required>
                                            <small class="text-muted">Email harus unik dan valid</small>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Nomor Telepon</label>
                                            <input type="tel" name="phone" class="form-control" 
                                                   placeholder="081234567890"
                                                   value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>">
                                            <small class="text-muted">Format: 08xxxxxxxxxx</small>
                                        </div>
                                    </div>
                                    
                                    <div class="customer-info-card">
                                        <h6 class="section-title"><i class="bi bi-key"></i> Keamanan Akun</h6>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Password</label>
                                            <div class="password-field">
                                                <input type="password" name="password" id="password" 
                                                       class="form-control" 
                                                       placeholder="Masukkan password (opsional)"
                                                       autocomplete="new-password">
                                                <button type="button" class="toggle-password" onclick="togglePassword()">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                            <small class="text-muted">
                                                Kosongkan untuk menggunakan password default: <code>password123</code><br>
                                                Customer akan diminta mengganti password saat login pertama
                                            </small>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Konfirmasi Password</label>
                                            <input type="password" name="confirm_password" id="confirm_password" 
                                                   class="form-control" 
                                                   placeholder="Konfirmasi password"
                                                   autocomplete="new-password">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column: Additional Information -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title"><i class="bi bi-geo-alt"></i> Informasi Tambahan</h5>
                                </div>
                                <div class="card-body">
                                    <div class="customer-info-card">
                                        <h6 class="section-title"><i class="bi bi-house-door"></i> Alamat</h6>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Alamat Lengkap</label>
                                            <textarea name="address" class="form-control" rows="4" 
                                                      placeholder="Masukkan alamat lengkap customer"><?php echo htmlspecialchars($form_data['address'] ?? ''); ?></textarea>
                                            <small class="text-muted">Termasuk jalan, nomor, RT/RW, kecamatan, kota, kode pos</small>
                                        </div>
                                    </div>
                                    
                                    <div class="customer-info-card">
                                        <h6 class="section-title"><i class="bi bi-person-gear"></i> Hak Akses</h6>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Role / Jabatan</label>
                                            <div class="d-flex gap-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="role" 
                                                           id="role_customer" value="customer" 
                                                           <?php echo ($form_data['role'] ?? 'customer') == 'customer' ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="role_customer">
                                                        <span class="role-badge role-customer">Customer</span>
                                                    </label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="role" 
                                                           id="role_admin" value="admin"
                                                           <?php echo ($form_data['role'] ?? '') == 'admin' ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="role_admin">
                                                        <span class="role-badge role-admin">Admin</span>
                                                    </label>
                                                </div>
                                            </div>
                                            <small class="text-muted">
                                                • <strong>Customer:</strong> Hanya dapat melihat dan membeli produk<br>
                                                • <strong>Admin:</strong> Akses penuh ke semua fitur sistem
                                            </small>
                                        </div>
                                    </div>
                                    
                                    <!-- Information Note -->
                                    <div class="info-note">
                                        <div class="info-note-title">
                                            <i class="bi bi-info-circle"></i> Informasi Penting
                                        </div>
                                        <div class="info-note-content">
                                            <ul class="mb-0">
                                                <li>Field dengan tanda <span class="text-danger">*</span> wajib diisi</li>
                                                <li>Email harus unik dan belum terdaftar sebelumnya</li>
                                                <li>Password akan dienkripsi dan tidak dapat dilihat oleh siapapun</li>
                                                <li>Customer dapat mengganti password melalui halaman profile</li>
                                                <li>Pastikan role yang dipilih sesuai dengan kebutuhan akses</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="card mt-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <a href="customers.php" class="btn btn-outline-secondary">
                                                <i class="bi bi-x-circle"></i> Batal
                                            </a>
                                        </div>
                                        <div class="d-flex gap-3">
                                            <button type="reset" class="btn-reset">
                                                <i class="bi bi-arrow-clockwise"></i> Reset Form
                                            </button>
                                            <button type="submit" class="btn-submit">
                                                <i class="bi bi-check-circle"></i> Simpan Customer
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alert after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.classList.remove('show');
                    setTimeout(() => alert.remove(), 150);
                }, 5000);
            });
            
            // Initialize form validation
            initializeFormValidation();
            
            // Set focus to first input
            document.querySelector('input[name="fullname"]')?.focus();
        });
        
        // Toggle password visibility
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const confirmField = document.getElementById('confirm_password');
            const toggleButton = document.querySelector('.toggle-password i');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                if (confirmField) confirmField.type = 'text';
                toggleButton.classList.remove('bi-eye');
                toggleButton.classList.add('bi-eye-slash');
            } else {
                passwordField.type = 'password';
                if (confirmField) confirmField.type = 'password';
                toggleButton.classList.remove('bi-eye-slash');
                toggleButton.classList.add('bi-eye');
            }
        }
        
        // Initialize form validation
        function initializeFormValidation() {
            const form = document.getElementById('customerForm');
            
            if (form) {
                form.addEventListener('submit', function(e) {
                    const emailField = document.querySelector('input[name="email"]');
                    const passwordField = document.getElementById('password');
                    const confirmPasswordField = document.getElementById('confirm_password');
                    
                    // Email validation
                    if (emailField && emailField.value) {
                        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(emailField.value)) {
                            e.preventDefault();
                            alert('Format email tidak valid!');
                            emailField.focus();
                            return false;
                        }
                    }
                    
                    // Password confirmation validation
                    if (passwordField && passwordField.value && confirmPasswordField) {
                        if (passwordField.value !== confirmPasswordField.value) {
                            e.preventDefault();
                            alert('Password dan konfirmasi password tidak cocok!');
                            passwordField.focus();
                            return false;
                        }
                    }
                    
                    // Password length validation
                    if (passwordField && passwordField.value) {
                        if (passwordField.value.length < 6 && passwordField.value.length > 0) {
                            e.preventDefault();
                            alert('Password minimal 6 karakter!');
                            passwordField.focus();
                            return false;
                        }
                    }
                    
                    // Confirm before submitting
                    if (!confirm('Simpan data customer ini?')) {
                        e.preventDefault();
                        return false;
                    }
                    
                    return true;
                });
            }
        }
        
        // Generate random password
        function generatePassword() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
            let password = '';
            for (let i = 0; i < 12; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            
            const passwordField = document.getElementById('password');
            const confirmField = document.getElementById('confirm_password');
            
            if (passwordField) {
                passwordField.value = password;
                passwordField.type = 'text'; // Show generated password
            }
            
            if (confirmField) {
                confirmField.value = password;
                confirmField.type = 'text'; // Show generated password
            }
            
            // Update toggle button icon
            const toggleButton = document.querySelector('.toggle-password i');
            if (toggleButton) {
                toggleButton.classList.remove('bi-eye');
                toggleButton.classList.add('bi-eye-slash');
            }
            
            alert('Password berhasil digenerate: ' + password);
        }
        
        // Phone number formatting
        document.querySelector('input[name="phone"]')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.startsWith('0')) {
                value = value.substring(0, 13); // Max 13 digits for Indonesian numbers
            } else if (value.startsWith('62')) {
                value = '0' + value.substring(2);
                value = value.substring(0, 13);
            } else if (value.length > 0) {
                value = '0' + value.substring(0, 12);
            }
            
            e.target.value = value;
        });
    </script>
</body>
</html>