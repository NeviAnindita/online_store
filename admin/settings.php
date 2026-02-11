<?php
// admin/settings.php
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
    $_SESSION['redirect_url'] = 'settings.php';
    header('Location: login.php');
    exit();
}

// Initialize settings array
$settings = [
    'store_name' => 'Toko Online',
    'store_email' => 'admin@toko.com',
    'store_phone' => '081234567890',
    'store_address' => 'Jl. Contoh No. 123, Jakarta',
    'currency' => 'IDR',
    'tax_rate' => 10,
    'shipping_cost' => 15000,
    'logo_url' => 'logo.png',
    'favicon_url' => 'favicon.ico',
    'maintenance_mode' => 0,
    'order_notification' => 1,
    'low_stock_notification' => 1,
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_username' => '',
    'smtp_password' => '',
    'timezone' => 'Asia/Jakarta',
    'date_format' => 'd/m/Y',
    'items_per_page' => 10
];

// Try to load settings from database
try {
    // Create settings table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    // Load settings from database
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $db_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Merge with default settings
    if ($db_settings) {
        $settings = array_merge($settings, $db_settings);
    }
    
} catch(Exception $e) {
    // Continue with default settings if error
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $section = $_POST['section'] ?? 'general';
        
        if ($section === 'general') {
            // General Settings
            $general_settings = [
                'store_name' => $_POST['store_name'] ?? $settings['store_name'],
                'store_email' => $_POST['store_email'] ?? $settings['store_email'],
                'store_phone' => $_POST['store_phone'] ?? $settings['store_phone'],
                'store_address' => $_POST['store_address'] ?? $settings['store_address'],
                'currency' => $_POST['currency'] ?? $settings['currency'],
                'tax_rate' => floatval($_POST['tax_rate'] ?? $settings['tax_rate']),
                'shipping_cost' => intval($_POST['shipping_cost'] ?? $settings['shipping_cost']),
                'timezone' => $_POST['timezone'] ?? $settings['timezone'],
                'date_format' => $_POST['date_format'] ?? $settings['date_format'],
                'items_per_page' => intval($_POST['items_per_page'] ?? $settings['items_per_page'])
            ];
            
            foreach ($general_settings as $key => $value) {
                $stmt = $pdo->prepare("
                    INSERT INTO settings (setting_key, setting_value) 
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE setting_value = ?
                ");
                $stmt->execute([$key, $value, $value]);
            }
            
            $_SESSION['flash_message'] = 'Pengaturan umum berhasil diperbarui!';
            $_SESSION['flash_type'] = 'success';
            
        } elseif ($section === 'appearance') {
            // Appearance Settings
            $appearance_settings = [
                'logo_url' => $_POST['logo_url'] ?? $settings['logo_url'],
                'favicon_url' => $_POST['favicon_url'] ?? $settings['favicon_url'],
                'maintenance_mode' => isset($_POST['maintenance_mode']) ? 1 : 0
            ];
            
            foreach ($appearance_settings as $key => $value) {
                $stmt = $pdo->prepare("
                    INSERT INTO settings (setting_key, setting_value) 
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE setting_value = ?
                ");
                $stmt->execute([$key, $value, $value]);
            }
            
            $_SESSION['flash_message'] = 'Pengaturan tampilan berhasil diperbarui!';
            $_SESSION['flash_type'] = 'success';
            
        } elseif ($section === 'notifications') {
            // Notification Settings
            $notification_settings = [
                'order_notification' => isset($_POST['order_notification']) ? 1 : 0,
                'low_stock_notification' => isset($_POST['low_stock_notification']) ? 1 : 0
            ];
            
            foreach ($notification_settings as $key => $value) {
                $stmt = $pdo->prepare("
                    INSERT INTO settings (setting_key, setting_value) 
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE setting_value = ?
                ");
                $stmt->execute([$key, $value, $value]);
            }
            
            $_SESSION['flash_message'] = 'Pengaturan notifikasi berhasil diperbarui!';
            $_SESSION['flash_type'] = 'success';
            
        } elseif ($section === 'email') {
            // Email Settings
            $email_settings = [
                'smtp_host' => $_POST['smtp_host'] ?? $settings['smtp_host'],
                'smtp_port' => intval($_POST['smtp_port'] ?? $settings['smtp_port']),
                'smtp_username' => $_POST['smtp_username'] ?? $settings['smtp_username'],
                'smtp_password' => $_POST['smtp_password'] ?? $settings['smtp_password']
            ];
            
            foreach ($email_settings as $key => $value) {
                $stmt = $pdo->prepare("
                    INSERT INTO settings (setting_key, setting_value) 
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE setting_value = ?
                ");
                $stmt->execute([$key, $value, $value]);
            }
            
            $_SESSION['flash_message'] = 'Pengaturan email berhasil diperbarui!';
            $_SESSION['flash_type'] = 'success';
            
        } elseif ($section === 'security') {
            // Security Settings
            // Handle password change
            if (!empty($_POST['current_password']) && !empty($_POST['new_password'])) {
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                // Get current admin password
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['admin_id']]);
                $admin = $stmt->fetch();
                
                if (!$admin || !password_verify($current_password, $admin['password'])) {
                    throw new Exception('Password saat ini salah!');
                }
                
                if ($new_password !== $confirm_password) {
                    throw new Exception('Password baru tidak cocok!');
                }
                
                if (strlen($new_password) < 6) {
                    throw new Exception('Password minimal 6 karakter!');
                }
                
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $_SESSION['admin_id']]);
                
                $_SESSION['flash_message'] = 'Password berhasil diubah!';
                $_SESSION['flash_type'] = 'success';
            }
        }
        
        // Reload settings
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        $db_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        if ($db_settings) {
            $settings = array_merge($settings, $db_settings);
        }
        
    } catch(Exception $e) {
        $_SESSION['flash_message'] = 'Error: ' . $e->getMessage();
        $_SESSION['flash_type'] = 'danger';
    }
    
    // Redirect to prevent form resubmission
    header('Location: settings.php');
    exit();
}

// Timezone options
$timezones = [
    'Asia/Jakarta' => 'Jakarta (WIB)',
    'Asia/Makassar' => 'Makassar (WITA)',
    'Asia/Jayapura' => 'Jayapura (WIT)',
    'Asia/Singapore' => 'Singapore',
    'UTC' => 'UTC'
];

// Date format options
$date_formats = [
    'd/m/Y' => 'DD/MM/YYYY',
    'm/d/Y' => 'MM/DD/YYYY',
    'Y-m-d' => 'YYYY-MM-DD',
    'd F Y' => 'DD Month YYYY'
];

// Currency options
$currencies = [
    'IDR' => 'Rupiah (Rp)',
    'USD' => 'US Dollar ($)',
    'EUR' => 'Euro (€)',
    'SGD' => 'Singapore Dollar (S$)'
];

// Items per page options
$items_per_page_options = [5, 10, 15, 20, 25, 30, 50, 100];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem - Admin Panel</title>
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
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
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
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-submit:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            color: white;
        }
        
        .settings-nav {
            position: sticky;
            top: 100px;
        }
        
        .nav-pills .nav-link {
            border-radius: 10px;
            padding: 12px 20px;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 500;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .nav-pills .nav-link:hover {
            background: rgba(67, 97, 238, 0.05);
            color: var(--primary);
        }
        
        .nav-pills .nav-link.active {
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary);
            border-left-color: var(--primary);
        }
        
        .settings-section {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .settings-section.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .setting-group {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            transition: all 0.3s;
        }
        
        .setting-group:hover {
            border-color: var(--primary);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.1);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-text {
            font-size: 14px;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 30px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: var(--success);
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(30px);
        }
        
        .maintenance-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 12px;
        }
        
        .maintenance-on {
            background: rgba(239, 71, 111, 0.1);
            color: var(--danger);
        }
        
        .maintenance-off {
            background: rgba(6, 214, 160, 0.1);
            color: var(--success);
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
        
        .preview-logo {
            max-width: 200px;
            max-height: 100px;
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 10px;
            background: white;
        }
        
        .system-info-card {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 500;
            opacity: 0.9;
        }
        
        .info-value {
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .settings-nav {
                position: static;
                margin-bottom: 20px;
            }
            
            .nav-pills {
                display: flex;
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 10px;
            }
            
            .nav-pills .nav-link {
                white-space: nowrap;
                margin-right: 10px;
                margin-bottom: 0;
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
                    <span class="text-dark fw-500">Settings</span>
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
                        <a href="customers.php" style="display: flex; align-items: center; padding: 12px 20px; color: var(--dark); text-decoration: none; transition: all 0.3s; border-left: 3px solid transparent;">
                            <i class="bi bi-people" style="width: 24px; margin-right: 10px; font-size: 18px;"></i>
                            Customers
                        </a>
                    </li>
                    
                    <li class="menu-title" style="padding: 15px 20px 10px; color: #6c757d; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">SYSTEM</li>
                    <li style="margin-bottom: 5px;">
                        <a href="settings.php" class="active" style="display: flex; align-items: center; padding: 12px 20px; background: rgba(67, 97, 238, 0.1); color: var(--primary); text-decoration: none; border-left: 3px solid var(--primary);">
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
                            <h1 class="page-title">Pengaturan Sistem</h1>
                            <p class="page-subtitle">Kelola pengaturan toko online Anda</p>
                        </div>
                        <div class="d-flex gap-2">
                            <span class="maintenance-badge <?php echo $settings['maintenance_mode'] ? 'maintenance-on' : 'maintenance-off'; ?>">
                                <i class="bi bi-<?php echo $settings['maintenance_mode'] ? 'hammer' : 'check-circle'; ?>"></i>
                                <?php echo $settings['maintenance_mode'] ? 'Maintenance Mode ON' : 'System Running'; ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Flash Message -->
                <?php if (isset($_SESSION['flash_message'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['flash_type'] ?? 'success'; ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($_SESSION['flash_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php 
                    unset($_SESSION['flash_message']);
                    unset($_SESSION['flash_type']);
                    ?>
                <?php endif; ?>
                
                <div class="row">
                    <!-- Settings Navigation -->
                    <div class="col-lg-3">
                        <div class="settings-nav">
                            <div class="card">
                                <div class="card-body">
                                    <div class="nav flex-column nav-pills" id="settingsTab" role="tablist">
                                        <a class="nav-link active" data-section="general">
                                            <i class="bi bi-shop"></i> Umum
                                        </a>
                                        <a class="nav-link" data-section="appearance">
                                            <i class="bi bi-palette"></i> Tampilan
                                        </a>
                                        <a class="nav-link" data-section="notifications">
                                            <i class="bi bi-bell"></i> Notifikasi
                                        </a>
                                        <a class="nav-link" data-section="email">
                                            <i class="bi bi-envelope"></i> Email
                                        </a>
                                        <a class="nav-link" data-section="security">
                                            <i class="bi bi-shield-lock"></i> Keamanan
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- System Information -->
                            <div class="system-info-card">
                                <h6 class="fw-bold mb-3"><i class="bi bi-info-circle"></i> Info Sistem</h6>
                                <div class="info-row">
                                    <span class="info-label">PHP Version</span>
                                    <span class="info-value"><?php echo phpversion(); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Database</span>
                                    <span class="info-value">MySQL</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Server Time</span>
                                    <span class="info-value"><?php echo date('H:i:s'); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Status</span>
                                    <span class="info-value"><?php echo $settings['maintenance_mode'] ? 'Maintenance' : 'Active'; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Settings Content -->
                    <div class="col-lg-9">
                        <!-- General Settings -->
                        <div class="settings-section active" id="generalSection">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title"><i class="bi bi-shop"></i> Pengaturan Umum</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="section" value="general">
                                        
                                        <div class="setting-group">
                                            <h6 class="section-title"><i class="bi bi-building"></i> Informasi Toko</h6>
                                            
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label required">Nama Toko</label>
                                                        <input type="text" name="store_name" class="form-control" 
                                                               value="<?php echo htmlspecialchars($settings['store_name']); ?>" required>
                                                        <small class="form-text">Nama toko yang akan ditampilkan di website</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label required">Email Toko</label>
                                                        <input type="email" name="store_email" class="form-control" 
                                                               value="<?php echo htmlspecialchars($settings['store_email']); ?>" required>
                                                        <small class="form-text">Email utama untuk komunikasi</small>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Telepon Toko</label>
                                                        <input type="tel" name="store_phone" class="form-control" 
                                                               value="<?php echo htmlspecialchars($settings['store_phone']); ?>">
                                                        <small class="form-text">Nomor telepon customer service</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Mata Uang</label>
                                                        <select name="currency" class="form-select">
                                                            <?php foreach ($currencies as $code => $name): ?>
                                                                <option value="<?php echo $code; ?>" <?php echo $settings['currency'] == $code ? 'selected' : ''; ?>>
                                                                    <?php echo $name; ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label class="form-label">Alamat Toko</label>
                                                <textarea name="store_address" class="form-control" rows="3"><?php echo htmlspecialchars($settings['store_address']); ?></textarea>
                                            </div>
                                        </div>
                                        
                                        <div class="setting-group">
                                            <h6 class="section-title"><i class="bi bi-calculator"></i> Pengaturan Biaya</h6>
                                            
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Tarif Pajak (%)</label>
                                                        <input type="number" name="tax_rate" class="form-control" 
                                                               value="<?php echo $settings['tax_rate']; ?>" min="0" max="100" step="0.1">
                                                        <small class="form-text">Persentase pajak untuk setiap transaksi</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Biaya Pengiriman</label>
                                                        <input type="number" name="shipping_cost" class="form-control" 
                                                               value="<?php echo $settings['shipping_cost']; ?>" min="0">
                                                        <small class="form-text">Biaya pengiriman default</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="setting-group">
                                            <h6 class="section-title"><i class="bi bi-calendar"></i> Pengaturan Sistem</h6>
                                            
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Zona Waktu</label>
                                                        <select name="timezone" class="form-select">
                                                            <?php foreach ($timezones as $tz => $label): ?>
                                                                <option value="<?php echo $tz; ?>" <?php echo $settings['timezone'] == $tz ? 'selected' : ''; ?>>
                                                                    <?php echo $label; ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Format Tanggal</label>
                                                        <select name="date_format" class="form-select">
                                                            <?php foreach ($date_formats as $format => $label): ?>
                                                                <option value="<?php echo $format; ?>" <?php echo $settings['date_format'] == $format ? 'selected' : ''; ?>>
                                                                    <?php echo $label; ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Item per Halaman</label>
                                                        <select name="items_per_page" class="form-select">
                                                            <?php foreach ($items_per_page_options as $count): ?>
                                                                <option value="<?php echo $count; ?>" <?php echo $settings['items_per_page'] == $count ? 'selected' : ''; ?>>
                                                                    <?php echo $count; ?> items
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="text-end">
                                            <button type="submit" class="btn-submit">
                                                <i class="bi bi-save"></i> Simpan Pengaturan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Appearance Settings -->
                        <div class="settings-section" id="appearanceSection">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title"><i class="bi bi-palette"></i> Pengaturan Tampilan</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="section" value="appearance">
                                        
                                        <div class="setting-group">
                                            <h6 class="section-title"><i class="bi bi-image"></i> Logo & Favicon</h6>
                                            
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">URL Logo</label>
                                                        <input type="text" name="logo_url" class="form-control" 
                                                               value="<?php echo htmlspecialchars($settings['logo_url']); ?>">
                                                        <small class="form-text">URL logo toko (contoh: /images/logo.png)</small>
                                                    </div>
                                                    <?php if (!empty($settings['logo_url'])): ?>
                                                        <div class="mt-3">
                                                            <label class="form-label">Preview Logo:</label>
                                                            <div class="preview-logo">
                                                                <img src="<?php echo htmlspecialchars($settings['logo_url']); ?>" 
                                                                     alt="Logo Preview" class="img-fluid" onerror="this.style.display='none'">
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">URL Favicon</label>
                                                        <input type="text" name="favicon_url" class="form-control" 
                                                               value="<?php echo htmlspecialchars($settings['favicon_url']); ?>">
                                                        <small class="form-text">URL favicon (16x16 atau 32x32 pixel)</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="setting-group">
                                            <h6 class="section-title"><i class="bi bi-tools"></i> Mode Pemeliharaan</h6>
                                            
                                            <div class="form-group">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div>
                                                        <label class="form-label mb-0">Aktifkan Mode Pemeliharaan</label>
                                                        <p class="form-text mb-0">Situs akan ditutup untuk pengunjung biasa</p>
                                                    </div>
                                                    <div>
                                                        <label class="toggle-switch">
                                                            <input type="checkbox" name="maintenance_mode" 
                                                                   <?php echo $settings['maintenance_mode'] ? 'checked' : ''; ?>>
                                                            <span class="toggle-slider"></span>
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="alert alert-warning mt-3">
                                                    <i class="bi bi-exclamation-triangle"></i>
                                                    Saat mode pemeliharaan aktif, hanya admin yang bisa mengakses situs.
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="text-end">
                                            <button type="submit" class="btn-submit">
                                                <i class="bi bi-save"></i> Simpan Pengaturan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Notification Settings -->
                        <div class="settings-section" id="notificationsSection">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title"><i class="bi bi-bell"></i> Pengaturan Notifikasi</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="section" value="notifications">
                                        
                                        <div class="setting-group">
                                            <h6 class="section-title"><i class="bi bi-cart-check"></i> Notifikasi Order</h6>
                                            
                                            <div class="form-group">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div>
                                                        <label class="form-label mb-0">Notifikasi Order Baru</label>
                                                        <p class="form-text mb-0">Dapatkan notifikasi ketika ada order baru</p>
                                                    </div>
                                                    <div>
                                                        <label class="toggle-switch">
                                                            <input type="checkbox" name="order_notification" 
                                                                   <?php echo $settings['order_notification'] ? 'checked' : ''; ?>>
                                                            <span class="toggle-slider"></span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="setting-group">
                                            <h6 class="section-title"><i class="bi bi-exclamation-triangle"></i> Notifikasi Stok</h6>
                                            
                                            <div class="form-group">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div>
                                                        <label class="form-label mb-0">Notifikasi Stok Menipis</label>
                                                        <p class="form-text mb-0">Dapatkan notifikasi ketika stok produk menipis</p>
                                                    </div>
                                                    <div>
                                                        <label class="toggle-switch">
                                                            <input type="checkbox" name="low_stock_notification" 
                                                                   <?php echo $settings['low_stock_notification'] ? 'checked' : ''; ?>>
                                                            <span class="toggle-slider"></span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="text-end">
                                            <button type="submit" class="btn-submit">
                                                <i class="bi bi-save"></i> Simpan Pengaturan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Email Settings -->
                        <div class="settings-section" id="emailSection">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title"><i class="bi bi-envelope"></i> Pengaturan Email</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="section" value="email">
                                        
                                        <div class="setting-group">
                                            <h6 class="section-title"><i class="bi bi-server"></i> Konfigurasi SMTP</h6>
                                            
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">SMTP Host</label>
                                                        <input type="text" name="smtp_host" class="form-control" 
                                                               value="<?php echo htmlspecialchars($settings['smtp_host']); ?>">
                                                        <small class="form-text">Contoh: smtp.gmail.com, smtp.yahoo.com</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">SMTP Port</label>
                                                        <input type="number" name="smtp_port" class="form-control" 
                                                               value="<?php echo $settings['smtp_port']; ?>">
                                                        <small class="form-text">Biasanya 587 (TLS) atau 465 (SSL)</small>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">SMTP Username</label>
                                                        <input type="text" name="smtp_username" class="form-control" 
                                                               value="<?php echo htmlspecialchars($settings['smtp_username']); ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">SMTP Password</label>
                                                        <div class="password-field">
                                                            <input type="password" name="smtp_password" class="form-control" 
                                                                   value="<?php echo htmlspecialchars($settings['smtp_password']); ?>">
                                                            <button type="button" class="toggle-password" onclick="togglePassword(this)">
                                                                <i class="bi bi-eye"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="alert alert-info">
                                                <i class="bi bi-info-circle"></i>
                                                Pengaturan email digunakan untuk mengirim notifikasi ke customer dan admin.
                                            </div>
                                        </div>
                                        
                                        <div class="text-end">
                                            <button type="submit" class="btn-submit">
                                                <i class="bi bi-save"></i> Simpan Pengaturan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Security Settings -->
                        <div class="settings-section" id="securitySection">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title"><i class="bi bi-shield-lock"></i> Pengaturan Keamanan</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="section" value="security">
                                        
                                        <div class="setting-group">
                                            <h6 class="section-title"><i class="bi bi-key"></i> Ganti Password</h6>
                                            
                                            <div class="alert alert-warning">
                                                <i class="bi bi-exclamation-triangle"></i>
                                                Ganti password akun admin Anda secara berkala untuk keamanan.
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Password Saat Ini</label>
                                                        <div class="password-field">
                                                            <input type="password" name="current_password" class="form-control">
                                                            <button type="button" class="toggle-password" onclick="togglePassword(this)">
                                                                <i class="bi bi-eye"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Password Baru</label>
                                                        <div class="password-field">
                                                            <input type="password" name="new_password" class="form-control">
                                                            <button type="button" class="toggle-password" onclick="togglePassword(this)">
                                                                <i class="bi bi-eye"></i>
                                                            </button>
                                                        </div>
                                                        <small class="form-text">Minimal 6 karakter</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Konfirmasi Password Baru</label>
                                                        <div class="password-field">
                                                            <input type="password" name="confirm_password" class="form-control">
                                                            <button type="button" class="toggle-password" onclick="togglePassword(this)">
                                                                <i class="bi bi-eye"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="text-end">
                                            <button type="submit" class="btn-submit">
                                                <i class="bi bi-save"></i> Ganti Password
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
            
            // Initialize settings navigation
            initializeSettingsNavigation();
            
            // Initialize form validation
            initializeFormValidation();
        });
        
        // Settings navigation
        function initializeSettingsNavigation() {
            const navLinks = document.querySelectorAll('.nav-pills .nav-link');
            const sections = document.querySelectorAll('.settings-section');
            
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Get target section
                    const targetSection = this.getAttribute('data-section');
                    
                    // Update active nav link
                    navLinks.forEach(navLink => {
                        navLink.classList.remove('active');
                    });
                    this.classList.add('active');
                    
                    // Show target section
                    sections.forEach(section => {
                        section.classList.remove('active');
                        if (section.id === targetSection + 'Section') {
                            section.classList.add('active');
                        }
                    });
                    
                    // Update URL hash
                    window.location.hash = targetSection;
                });
            });
            
            // Check hash on page load
            const hash = window.location.hash.substring(1);
            if (hash) {
                const targetLink = document.querySelector(`.nav-link[data-section="${hash}"]`);
                if (targetLink) {
                    targetLink.click();
                }
            }
        }
        
        // Toggle password visibility
        function togglePassword(button) {
            const passwordField = button.parentElement.querySelector('input');
            const icon = button.querySelector('i');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                passwordField.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
        
        // Form validation
        function initializeFormValidation() {
            const forms = document.querySelectorAll('form');
            
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const section = this.querySelector('input[name="section"]').value;
                    
                    if (section === 'security') {
                        const currentPassword = this.querySelector('input[name="current_password"]');
                        const newPassword = this.querySelector('input[name="new_password"]');
                        const confirmPassword = this.querySelector('input[name="confirm_password"]');
                        
                        // Check if password fields are filled
                        if (currentPassword.value || newPassword.value || confirmPassword.value) {
                            if (!currentPassword.value) {
                                e.preventDefault();
                                alert('Harap masukkan password saat ini!');
                                currentPassword.focus();
                                return;
                            }
                            
                            if (!newPassword.value) {
                                e.preventDefault();
                                alert('Harap masukkan password baru!');
                                newPassword.focus();
                                return;
                            }
                            
                            if (!confirmPassword.value) {
                                e.preventDefault();
                                alert('Harap konfirmasi password baru!');
                                confirmPassword.focus();
                                return;
                            }
                            
                            if (newPassword.value !== confirmPassword.value) {
                                e.preventDefault();
                                alert('Password baru tidak cocok!');
                                newPassword.focus();
                                return;
                            }
                            
                            if (newPassword.value.length < 6) {
                                e.preventDefault();
                                alert('Password baru minimal 6 karakter!');
                                newPassword.focus();
                                return;
                            }
                            
                            if (!confirm('Yakin ingin mengganti password?')) {
                                e.preventDefault();
                                return;
                            }
                        }
                    } else {
                        // General confirmation for other sections
                        if (!confirm('Simpan pengaturan?')) {
                            e.preventDefault();
                        }
                    }
                });
            });
        }
        
        // Preview logo when URL changes
        document.querySelector('input[name="logo_url"]')?.addEventListener('input', function(e) {
            const preview = document.querySelector('.preview-logo img');
            if (preview) {
                preview.src = e.target.value;
                preview.style.display = 'block';
                preview.onerror = function() {
                    this.style.display = 'none';
                };
            }
        });
    </script>
</body>
</html>