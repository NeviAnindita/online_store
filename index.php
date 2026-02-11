<?php
// File: index.php
session_start();

// Database configuration - GANTI JIKA PERLU
define('DB_HOST', 'localhost');
define('DB_NAME', 'online_store');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
}

// Create tables if not exists
$pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fullname VARCHAR(100),
        email VARCHAR(100) UNIQUE,
        password VARCHAR(255),
        phone VARCHAR(20),
        address TEXT,
        role VARCHAR(20) DEFAULT 'customer',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// Add default admin if not exists
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$result = $stmt->fetch();

if ($result['count'] == 0) {
    $stmt = $pdo->prepare("INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute(['Administrator', 'admin@fashionstore.com', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
    $stmt->execute(['Super Admin', 'super@fashionstore.com', md5('super123'), 'admin']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FashionStore - Toko Baju Online Terpercaya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        /* ===== VARIABLES DENGAN KONTRASTING YANG LEBIH TINGGI ===== */
        :root {
            --primary: #0056b3;       /* Biru lebih gelap untuk kontras lebih baik */
            --primary-light: #3a7bd5;  /* Biru lebih terang untuk hover */
            --secondary: #343a40;      /* Abu-abu gelap untuk teks utama */
            --accent: #ff6b35;         /* Oranye terang untuk aksen */
            --accent-dark: #e55a2b;    /* Oranye lebih gelap untuk hover */
            --dark: #212529;           /* Hitam untuk teks utama */
            --light: #f8f9fa;          /* Abu-abu sangat terang */
            --light-bg: #ffffff;       /* Putih untuk background */
            --success: #28a745;        /* Hijau terang */
            --warning: #ffc107;        /* Kuning */
            --danger: #dc3545;         /* Merah */
            --info: #17a2b8;           /* Biru langit */
            --gray: #6c757d;           /* Abu-abu untuk teks sekunder */
            --gray-light: #e9ecef;     /* Abu-abu sangat terang untuk border */
            --border-radius: 10px;
            --shadow: 0 4px 12px rgba(0,0,0,0.1);
            --shadow-strong: 0 6px 20px rgba(0,0,0,0.15);
            --transition: all 0.3s ease;
        }
        
        /* ===== GLOBAL STYLES ===== */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--dark);
            background-color: #f0f2f5;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        
        .page-content {
            flex: 1;
            padding: 40px 0;
        }
        
        a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }
        
        a:hover {
            color: var(--primary-light);
            text-decoration: underline;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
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
            padding: 15px 0;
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
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn {
            padding: 10px 24px;
            border-radius: var(--border-radius);
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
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
            color: white;
            text-decoration: none;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
            text-decoration: none;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            background: var(--light);
            border-radius: var(--border-radius);
            border-left: 4px solid var(--accent);
            font-weight: 600;
        }
        
        /* ===== HERO SECTION ===== */
        .hero {
            background: linear-gradient(135deg, var(--primary) 0%, #1e3c72 100%);
            color: white;
            padding: 100px 0;
            text-align: center;
            margin-bottom: 60px;
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.05)"/></svg>');
            background-size: cover;
        }
        
        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.3);
            position: relative;
        }
        
        .hero p {
            font-size: 1.25rem;
            max-width: 700px;
            margin: 0 auto 30px;
            opacity: 0.95;
            line-height: 1.8;
            position: relative;
        }
        
        .hero-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            position: relative;
        }
        
        .hero-buttons .btn {
            padding: 14px 34px;
            font-size: 1.1rem;
            font-weight: 700;
            border-radius: 12px;
        }
        
        /* ===== CONTENT ===== */
        .welcome-message {
            background: var(--light-bg);
            padding: 50px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-strong);
            margin-bottom: 50px;
            text-align: center;
            border-top: 6px solid var(--accent);
        }
        
        .welcome-message h2 {
            color: var(--primary);
            margin-bottom: 20px;
            font-size: 2.5rem;
        }
        
        .welcome-message p {
            font-size: 1.15rem;
            color: var(--secondary);
            margin-bottom: 20px;
            line-height: 1.8;
        }
        
        /* ===== PRODUCTS SECTION ===== */
        .products-section {
            margin: 60px 0;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 50px;
            color: var(--dark);
        }
        
        .section-title h2 {
            font-size: 2.8rem;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
            color: var(--dark);
        }
        
        .section-title h2::after {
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
        
        .section-title p {
            color: var(--gray);
            font-size: 1.2rem;
            margin-top: 25px;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
        }
        
        .product-card {
            background: var(--light-bg);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-light);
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
        }
        
        .product-info {
            padding: 25px;
        }
        
        .product-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 12px;
            line-height: 1.3;
        }
        
        .product-price {
            color: var(--primary);
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 15px;
        }
        
        /* ===== FILTER BOX ===== */
        .filter-box {
            background: var(--light-bg);
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 40px;
            border: 2px solid var(--gray-light);
        }
        
        .filter-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .filter-form input[type="text"] {
            flex: 1;
            padding: 14px 18px;
            border-radius: 10px;
            border: 2px solid var(--gray-light);
            font-size: 1rem;
            transition: var(--transition);
            background: var(--light);
        }
        
        .filter-form input[type="text"]:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 86, 179, 0.1);
            background: white;
        }
        
        .filter-form select {
            padding: 14px;
            border-radius: 10px;
            border: 2px solid var(--gray-light);
            font-size: 1rem;
            background: var(--light);
            transition: var(--transition);
            min-width: 180px;
        }
        
        .filter-form select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 86, 179, 0.1);
            background: white;
        }
        
        .filter-form button {
            padding: 14px 34px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 1rem;
            transition: var(--transition);
        }
        
        .filter-form button:hover {
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 86, 179, 0.3);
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
        
        .footer-section {
            padding: 0 10px;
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
        
        .footer-brand p {
            color: #c2c7cc;
            line-height: 1.8;
            font-size: 16px;
        }
        
        .footer-contact h3,
        .footer-links h3 {
            color: white;
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 25px;
            padding-bottom: 12px;
            position: relative;
        }
        
        .footer-contact h3::after,
        .footer-links h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }
        
        .contact-info {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .contact-item i {
            color: var(--accent);
            font-size: 22px;
            margin-top: 3px;
            min-width: 28px;
        }
        
        .contact-label {
            display: block;
            color: var(--accent);
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .contact-value {
            color: #c2c7cc;
            font-size: 16px;
            font-weight: 500;
        }
        
        .contact-value a {
            color: #c2c7cc;
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
        }
        
        .contact-value a:hover {
            color: white;
            text-decoration: underline;
        }
        
        .footer-links ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .footer-links li {
            margin-bottom: 16px;
        }
        
        .footer-links a {
            color: #c2c7cc;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: var(--transition);
            font-size: 16px;
            font-weight: 500;
        }
        
        .footer-links a:hover {
            color: white;
            transform: translateX(8px);
            text-decoration: none;
        }
        
        .footer-links a i {
            font-size: 14px;
            color: var(--accent);
        }
        
        .footer-separator {
            grid-column: 1 / -1;
            height: 2px;
            background: rgba(255, 255, 255, 0.15);
            margin: 30px 0;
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
        
        .copyright {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        
        .copyright span {
            color: #c2c7cc;
            font-weight: 500;
        }
        
        .copyright a {
            color: var(--accent);
            text-decoration: none;
            transition: var(--transition);
            font-weight: 600;
        }
        
        .copyright a:hover {
            color: white;
            text-decoration: underline;
        }
        
        .footer-bottom p {
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 1200px) {
            .footer-container {
                gap: 40px;
            }
        }
        
        @media (max-width: 992px) {
            .hero h1 {
                font-size: 2.8rem;
            }
            
            .header-container {
                flex-direction: column;
                gap: 20px;
                padding: 20px 0;
            }
            
            .nav-menu {
                gap: 20px;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .footer-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 40px;
            }
            
            .footer-brand {
                grid-column: 1 / -1;
            }
            
            .section-title h2 {
                font-size: 2.3rem;
            }
        }
        
        @media (max-width: 768px) {
            .hero {
                padding: 70px 0;
            }
            
            .hero h1 {
                font-size: 2.3rem;
            }
            
            .hero p {
                font-size: 1.1rem;
                padding: 0 20px;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
                gap: 15px;
            }
            
            .hero-buttons .btn {
                width: 80%;
                justify-content: center;
            }
            
            .nav-menu {
                flex-direction: column;
                text-align: center;
                gap: 15px;
                width: 100%;
            }
            
            .user-menu {
                flex-direction: column;
                gap: 15px;
                width: 100%;
            }
            
            .user-menu .btn {
                width: 100%;
                justify-content: center;
            }
            
            .section-title h2 {
                font-size: 2rem;
            }
            
            .welcome-message {
                padding: 30px 20px;
            }
            
            .welcome-message h2 {
                font-size: 2rem;
            }
            
            .filter-form {
                flex-direction: column;
            }
            
            .filter-form input[type="text"],
            .filter-form select,
            .filter-form button {
                width: 100%;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
                gap: 35px;
            }
            
            .footer-brand {
                grid-column: auto;
            }
            
            .footer-section {
                padding: 0;
            }
        }
        
        @media (max-width: 576px) {
            .container {
                padding: 0 15px;
            }
            
            .hero h1 {
                font-size: 1.9rem;
            }
            
            .hero p {
                font-size: 1rem;
            }
            
            .welcome-message {
                padding: 25px 15px;
            }
            
            .section-title h2 {
                font-size: 1.8rem;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .product-card {
                margin: 0 10px;
            }
            
            .copyright {
                flex-direction: column;
                gap: 12px;
            }
        }
        
        /* ===== UTILITY CLASSES ===== */
        .text-center { text-align: center; }
        .text-primary { color: var(--primary); }
        .text-success { color: var(--success); }
        .text-warning { color: var(--warning); }
        .text-danger { color: var(--danger); }
        .text-accent { color: var(--accent); }
        .bg-light { background: var(--light); }
        .bg-primary { background: var(--primary); }
        .mt-20 { margin-top: 20px; }
        .mt-30 { margin-top: 30px; }
        .mt-40 { margin-top: 40px; }
        .mb-20 { margin-bottom: 20px; }
        .mb-30 { margin-bottom: 30px; }
        .mb-40 { margin-bottom: 40px; }
        .p-20 { padding: 20px; }
        .p-30 { padding: 30px; }
        .rounded { border-radius: var(--border-radius); }
        .shadow { box-shadow: var(--shadow); }
        .shadow-strong { box-shadow: var(--shadow-strong); }
        
        /* ===== ACCESSIBILITY ===== */
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        
        .focus-visible:focus {
            outline: 3px solid var(--accent);
            outline-offset: 3px;
        }
        
        /* ===== BADGES ===== */
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .bg-primary { background: var(--primary); color: white; }
        .bg-success { background: var(--success); color: white; }
        .bg-warning { background: var(--warning); color: var(--dark); }
        .bg-danger { background: var(--danger); color: white; }
        .bg-accent { background: var(--accent); color: white; }
    </style>
</head>
<body>
    <!-- HEADER -->
    <header class="header">
        <div class="container header-container">
            <a href="index.php" class="logo">
                <i class="bi bi-shop"></i>
                <span>FashionStore</span>
            </a>
            
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.php"><i class="bi bi-house"></i> Beranda</a></li>
                    <li><a href="products.php"><i class="bi bi-tags"></i> Produk</a></li>
                    <li><a href="about.php"><i class="bi bi-info-circle"></i> Tentang</a></li>
                    <li><a href="orders.php"><i class="bi bi-cart-check"></i> Order Saya</a></li>
                    <li><a href="contact.php"><i class="bi bi-envelope"></i> Kontak</a></li>
                </ul>
            </nav>
            
            <div class="user-menu">
                <?php if (isLoggedIn()): ?>
                    <div class="user-info">
                        <i class="bi bi-person-circle"></i>
                        <span>
                            <?php 
                            if (isset($_SESSION['username'])) {
                                echo htmlspecialchars($_SESSION['username']);
                            } elseif (isset($_SESSION['user_email'])) {
                                echo htmlspecialchars($_SESSION['user_email']);
                            }
                            ?>
                            <?php if (isAdmin()): ?>
                                <span class="badge bg-danger ms-2">Admin</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <a href="logout.php" class="btn btn-outline">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </a>
                    <a href="register.php" class="btn btn-primary">
                        <i class="bi bi-person-plus"></i> Daftar
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="container">
            <h1>Selamat Datang di FashionStore</h1>
            <p>Toko baju online terpercaya dengan kualitas terbaik dan harga terjangkau. Temukan gaya terbaru untuk setiap kesempatan.</p>
            
            <?php if (!isLoggedIn()): ?>
                <div class="hero-buttons">
                    <a href="login.php" class="btn btn-primary">
                        <i class="bi bi-box-arrow-in-right"></i> Mulai Belanja
                    </a>
                    <a href="register.php" class="btn btn-outline" style="background: rgba(255,255,255,0.15); color: white; border-color: white;">
                        <i class="bi bi-person-plus"></i> Daftar Gratis
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- MAIN CONTENT -->
    <main class="container page-content">
        <!-- Welcome Message -->
        <div class="welcome-message">
            <?php if (isLoggedIn()): ?>
                <h2>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>! 👋</h2>
                <p>Selamat datang kembali di FashionStore. Kami punya koleksi terbaru yang pasti Anda sukai!</p>
                <p>Jelajahi produk terbaru kami dan temukan gaya yang sesuai dengan kepribadian Anda.</p>
                <a href="products.php" class="btn btn-primary mt-30">
                    <i class="bi bi-arrow-right"></i> Lihat Koleksi
                </a>
            <?php else: ?>
                <h2>Mulai Belanja Sekarang! 🛍️</h2>
                <p>Temukan berbagai pilihan baju dengan kualitas terbaik dan harga terjangkau.</p>
                <p>Silakan <a href="login.php">login</a> atau <a href="register.php">daftar</a> untuk mulai berbelanja dan nikmati pengalaman berbelanja yang menyenangkan.</p>
                <div class="hero-buttons mt-30">
                    <a href="login.php" class="btn btn-primary">Login</a>
                    <a href="register.php" class="btn btn-outline">Daftar Sekarang</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Featured Products -->
        <section class="products-section">
            <div class="section-title">
                <h2>Produk Kami</h2>
                <p>Koleksi terbaik dengan harga terjangkau</p>
            </div>

            <!-- Filter Box -->
            <div class="filter-box">
                <form method="GET" class="filter-form">
                    <input type="text" name="search" placeholder="Cari produk..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    <select name="category" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        <option value="kaos" <?= ($_GET['category'] ?? '') == 'kaos' ? 'selected' : '' ?>>Kaos</option>
                        <option value="kemeja" <?= ($_GET['category'] ?? '') == 'kemeja' ? 'selected' : '' ?>>Kemeja</option>
                        <option value="jaket" <?= ($_GET['category'] ?? '') == 'jaket' ? 'selected' : '' ?>>Jaket</option>
                        <option value="gaun" <?= ($_GET['category'] ?? '') == 'gaun' ? 'selected' : '' ?>>Gaun</option>
                        <option value="vest" <?= ($_GET['category'] ?? '') == 'vest' ? 'selected' : '' ?>>Vest</option>
                        <option value="cardigan" <?= ($_GET['category'] ?? '') == 'cardigan' ? 'selected' : '' ?>>Cardigan</option>
                        <option value="blouse" <?= ($_GET['category'] ?? '') == 'blouse' ? 'selected' : '' ?>>Blouse</option>
                    </select>
                    <button type="submit">
                        <i class="bi bi-search"></i> Cari
                    </button>
                </form>
            </div>
            
            <div class="products-grid">
                <?php
                // Ambil parameter filter
                $search = $_GET['search'] ?? '';
                $category = $_GET['category'] ?? '';
                
                // Query untuk mendapatkan produk
                $sql = "SELECT * FROM products WHERE 1=1";
                $params = [];
                
                // Filter search
                if (!empty($search)) {
                    $sql .= " AND (name LIKE ? OR description LIKE ?)";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                }
                
                // Filter kategori
                if (!empty($category)) {
                    $sql .= " AND category = ?";
                    $params[] = $category;
                }
                
                // Limit untuk halaman utama (tampilkan 8 produk)
                $sql .= " ORDER BY created_at DESC LIMIT 8";
                
                try {
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($products)): ?>
                        <div class="empty" style="grid-column: 1/-1; background: white; padding: 60px; text-align: center; border-radius: var(--border-radius); box-shadow: var(--shadow); border: 2px solid var(--gray-light);">
                            <h2 style="color: var(--dark); margin-bottom: 15px;">Produk tidak ditemukan</h2>
                            <p style="color: var(--gray); font-size: 1.1rem;">Coba kata kunci lain</p>
                            <a href="products.php" class="btn btn-primary mt-20">Lihat Semua Produk</a>
                        </div>
                    <?php else: 
                        foreach ($products as $product): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <?php if (!empty($product['image'])): ?>
                                        <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" 
                                             style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <i class="bi bi-tshirt" style="font-size: 3.5rem; color: white;"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
                                    <p class="product-price">Rp <?= number_format($product['price'], 0, ',', '.') ?></p>
                                    <p style="color: var(--gray); font-size: 0.95rem; margin-bottom: 15px; line-height: 1.6;">
                                        <?= htmlspecialchars(substr($product['description'], 0, 80)) ?>...
                                    </p>
                                    <div style="font-size: 0.95rem; margin-bottom: 20px; color: var(--success); font-weight: 600;">
                                        <i class="bi bi-check-circle"></i> Stok: <?= $product['stock'] ?>
                                    </div>
                                    <div style="display: flex; gap: 12px;">
                                        <a href="product-detail.php?id=<?= $product['id'] ?>" 
                                           class="btn btn-outline" style="flex: 1; padding: 12px; text-align: center; border-radius: 8px; font-weight: 600;">
                                            <i class="bi bi-eye"></i> Detail
                                        </a>
                                        <a href="cart.php?add=<?= $product['id'] ?>" 
                                           class="btn btn-primary" style="flex: 1; padding: 12px; text-align: center; border-radius: 8px; font-weight: 600;">
                                            <i class="bi bi-cart-plus"></i> Beli
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; 
                    endif;
                    
                } catch (PDOException $e) {
                    echo '<div class="empty" style="grid-column: 1/-1; background: white; padding: 60px; text-align: center; border-radius: var(--border-radius); box-shadow: var(--shadow); border: 2px solid var(--gray-light);">';
                    echo '<h2 style="color: var(--danger); margin-bottom: 15px;">Error loading products</h2>';
                    echo '<p style="color: var(--gray); font-size: 1.1rem;">' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '</div>';
                }
                ?>
            </div>
            
            <?php if (!empty($products) && count($products) >= 8): ?>
                <div class="text-center mt-40">
                    <a href="products.php" class="btn btn-primary" style="padding: 15px 50px; font-size: 1.2rem;">
                        <i class="bi bi-arrow-right"></i> Lihat Semua Produk
                    </a>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-container">
            <!-- Brand Section -->
            <div class="footer-section footer-brand">
                <h2><i class="bi bi-shop"></i> FashionStore</h2>
                <p>Toko baju online terpercaya dengan kualitas terbaik. Kami menyediakan berbagai pilihan fashion terkini dengan harga terjangkau.</p>
            </div>
            
            <!-- Contact Section -->
            <div class="footer-section footer-contact">
                <h3>Kontak</h3>
                <ul class="contact-info">
                    <li class="contact-item">
                        <i class="bi bi-envelope"></i>
                        <div>
                            <span class="contact-label">Email</span>
                            <span class="contact-value">
                                <a href="mailto:info@fashionstore.com">info@fashionstore.com</a>
                            </span>
                        </div>
                    </li>
                    <li class="contact-item">
                        <i class="bi bi-telephone"></i>
                        <div>
                            <span class="contact-label">Telepon</span>
                            <span class="contact-value">
                                <a href="tel:0211234567">(021) 123-4567</a>
                            </span>
                        </div>
                    </li>
                    <li class="contact-item">
                        <i class="bi bi-geo-alt"></i>
                        <div>
                            <span class="contact-label">Alamat</span>
                            <span class="contact-value">Jl. Fashion No. 123, Jakarta</span>
                        </div>
                    </li>
                </ul>
            </div>
            
            <!-- Quick Links Section -->
            <div class="footer-section footer-links">
                <h3>Link Cepat</h3>
                <ul>
                    <li><a href="index.php"><i class="bi bi-chevron-right"></i> Beranda</a></li>
                    <li><a href="products.php"><i class="bi bi-chevron-right"></i> Produk</a></li>
                    <li><a href="about.php"><i class="bi bi-chevron-right"></i> Tentang Kami</a></li>
                    <li><a href="contact.php"><i class="bi bi-chevron-right"></i> Kontak</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="profile.php"><i class="bi bi-chevron-right"></i> Profile</a></li>
                        <li><a href="orders.php"><i class="bi bi-chevron-right"></i> Order Saya</a></li>
                        <li><a href="logout.php"><i class="bi bi-chevron-right"></i> Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php"><i class="bi bi-chevron-right"></i> Login</a></li>
                        <li><a href="register.php"><i class="bi bi-chevron-right"></i> Daftar</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <!-- Separator Line -->
            <div class="footer-separator"></div>
            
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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Script -->
    <script>
        // Simple script for cart functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Add to cart buttons
            const addToCartButtons = document.querySelectorAll('.btn-primary[href*="cart.php"]');
            
            addToCartButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const productTitle = this.closest('.product-card').querySelector('.product-title').textContent;
                    const productPrice = this.closest('.product-card').querySelector('.product-price').textContent;
                    
                    alert(`✅ ${productTitle} telah ditambahkan ke keranjang!\nHarga: ${productPrice}`);
                    
                    // Simpan ke localStorage sebagai contoh sederhana
                    const cart = JSON.parse(localStorage.getItem('cart') || '[]');
                    cart.push({
                        title: productTitle,
                        price: productPrice,
                        time: new Date().toLocaleString()
                    });
                    localStorage.setItem('cart', JSON.stringify(cart));
                    
                    // Update button state
                    const originalHTML = this.innerHTML;
                    this.innerHTML = '<i class="bi bi-check-circle"></i> Ditambahkan';
                    this.style.background = 'var(--success)';
                    this.disabled = true;
                    
                    // Reset after 2 seconds
                    setTimeout(() => {
                        this.innerHTML = originalHTML;
                        this.style.background = '';
                        this.disabled = false;
                    }, 2000);
                });
            });
            
            // Smooth scroll for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        window.scrollTo({
                            top: targetElement.offsetTop - 100,
                            behavior: 'smooth'
                        });
                    }
                });
            });
            
            // Form validation
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const inputs = this.querySelectorAll('input[required], select[required]');
                    let valid = true;
                    
                    inputs.forEach(input => {
                        if (!input.value.trim()) {
                            input.style.borderColor = 'var(--danger)';
                            valid = false;
                        } else {
                            input.style.borderColor = '';
                        }
                    });
                    
                    if (!valid) {
                        e.preventDefault();
                        alert('Harap lengkapi semua field yang wajib diisi!');
                    }
                });
            });
        });
    </script>
</body>
</html>