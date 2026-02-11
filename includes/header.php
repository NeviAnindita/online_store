<?php
// File: includes/header.php
// JANGAN mulai dengan session_start() di sini!
// Asumsikan config.php sudah di-include sebelumnya
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toko Baju Online</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

    <style> script ini ditambahkan dimana?
/* ===== NAVBAR STYLES ===== */
:root {
    --primary: #4361ee;
    --secondary: #3f37c9;
    --accent: #7209b7;
    --success: #4cc9f0;
    --danger: #f72585;
    --warning: #f8961e;
    --info: #4895ef;
    --dark: #212529;
    --gray: #6c757d;
    --light: #f8f9fa;
    --white: #ffffff;
    
    --border-radius: 8px;
    --border-radius-lg: 12px;
    --transition: 0.3s ease;
    --shadow: 0 4px 12px rgba(0,0,0,0.08);
    --shadow-lg: 0 10px 30px rgba(0,0,0,0.15);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    line-height: 1.6;
    color: var(--dark);
    background: #f5f7fa;
}

/* Header Styles */
header {
    background: var(--white);
    box-shadow: var(--shadow);
    position: sticky;
    top: 0;
    z-index: 1000;
    padding: 15px 0;
    border-bottom: 1px solid #e9ecef;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    width: 100%;
}

/* Navigation */
nav {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

/* Logo */
.logo h1 {
    font-size: 1.8rem;
    font-weight: 800;
    margin: 0;
}

.logo a {
    text-decoration: none;
    color: var(--primary);
    display: flex;
    align-items: center;
    gap: 10px;
}

.logo a:hover {
    color: var(--secondary);
}

/* Navigation Menu */
.nav-menu {
    display: flex;
    list-style: none;
    align-items: center;
    gap: 30px;
    margin: 0;
    padding: 0;
}

.nav-menu li {
    position: relative;
}

.nav-menu a {
    text-decoration: none;
    color: var(--dark);
    font-weight: 600;
    font-size: 1rem;
    padding: 10px 15px;
    border-radius: var(--border-radius);
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 8px;
}

.nav-menu a:hover {
    color: var(--primary);
    background: rgba(67, 97, 238, 0.05);
}

.nav-menu a.active {
    color: var(--primary);
    background: rgba(67, 97, 238, 0.1);
}

/* User Menu */
.user-menu {
    position: relative;
    cursor: pointer;
}

.user-menu > span {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 15px;
    border-radius: var(--border-radius);
    font-weight: 600;
    color: var(--dark);
    background: rgba(67, 97, 238, 0.05);
    transition: var(--transition);
}

.user-menu > span:hover {
    background: rgba(67, 97, 238, 0.1);
}

.user-menu .dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    background: var(--white);
    min-width: 200px;
    box-shadow: var(--shadow-lg);
    border-radius: var(--border-radius);
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: var(--transition);
    z-index: 100;
    border: 1px solid #e9ecef;
}

.user-menu:hover .dropdown {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown li {
    list-style: none;
}

.dropdown a {
    display: block;
    padding: 12px 20px;
    color: var(--dark);
    text-decoration: none;
    border-bottom: 1px solid #e9ecef;
    transition: var(--transition);
    font-weight: 500;
}

.dropdown a:hover {
    background: rgba(67, 97, 238, 0.05);
    color: var(--primary);
    padding-left: 25px;
}

.dropdown a:last-child {
    border-bottom: none;
}

.dropdown a[href="logout.php"] {
    color: var(--danger);
}

.dropdown a[href="logout.php"]:hover {
    background: rgba(247, 37, 133, 0.1);
}

.dropdown a[href="admin/"] {
    color: var(--accent);
    border-top: 1px solid #e9ecef;
    margin-top: 5px;
    padding-top: 15px;
}

/* Message Styles */
.message {
    padding: 15px 20px;
    border-radius: var(--border-radius);
    margin: 20px 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.message.success {
    background: #d4edda;
    color: #155724;
    border-left: 4px solid #28a745;
}

.message.error {
    background: #f8d7da;
    color: #721c24;
    border-left: 4px solid #dc3545;
}

.message.warning {
    background: #fff3cd;
    color: #856404;
    border-left: 4px solid #ffc107;
}

.message.info {
    background: #d1ecf1;
    color: #0c5460;
    border-left: 4px solid #17a2b8;
}

/* Mobile Menu Toggle */
.menu-toggle {
    display: none;
    background: none;
    border: none;
    font-size: 1.5rem;
    color: var(--dark);
    cursor: pointer;
    padding: 10px;
    border-radius: var(--border-radius);
}

.menu-toggle:hover {
    background: rgba(67, 97, 238, 0.1);
}

/* Responsive Design */
@media (max-width: 992px) {
    .nav-menu {
        gap: 20px;
    }
    
    .nav-menu a {
        padding: 8px 12px;
        font-size: 0.95rem;
    }
}

@media (max-width: 768px) {
    .menu-toggle {
        display: block;
    }
    
    .nav-menu {
        position: fixed;
        top: 70px;
        left: 0;
        right: 0;
        background: var(--white);
        flex-direction: column;
        padding: 20px;
        box-shadow: var(--shadow-lg);
        border-radius: 0 0 var(--border-radius-lg) var(--border-radius-lg);
        gap: 10px;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-20px);
        transition: var(--transition);
        z-index: 999;
    }
    
    .nav-menu.active {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }
    
    .nav-menu li {
        width: 100%;
    }
    
    .nav-menu a {
        padding: 15px;
        border-radius: var(--border-radius);
        justify-content: flex-start;
    }
    
    .user-menu {
        width: 100%;
    }
    
    .user-menu > span {
        width: 100%;
        justify-content: space-between;
        padding: 15px;
    }
    
    .user-menu .dropdown {
        position: static;
        opacity: 1;
        visibility: visible;
        transform: none;
        box-shadow: none;
        border: 1px solid #e9ecef;
        margin-top: 10px;
        display: none;
    }
    
    .user-menu:hover .dropdown,
    .user-menu.active .dropdown {
        display: block;
    }
}

@media (max-width: 480px) {
    .logo h1 {
        font-size: 1.5rem;
    }
    
    .container {
        padding: 0 15px;
    }
}

/* Cart Badge */
.cart-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: var(--danger);
    color: white;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    font-size: 0.7rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid var(--white);
}

/* Navbar Animations */
@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

header {
    animation: slideDown 0.5s ease forwards;
}

/* Icons */
.nav-menu a i {
    font-size: 1.1rem;
}

/* Active Page Indicator */
.nav-menu li.active a {
    color: var(--primary);
    background: rgba(67, 97, 238, 0.1);
    position: relative;
}

.nav-menu li.active a::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 50%;
    transform: translateX(-50%);
    width: 20px;
    height: 3px;
    background: var(--primary);
    border-radius: 2px;
}

/* Search Bar in Navbar */
.nav-search {
    flex: 1;
    max-width: 400px;
    margin: 0 30px;
    position: relative;
}

.search-input {
    width: 100%;
    padding: 10px 15px 10px 40px;
    border: 2px solid #e1e5eb;
    border-radius: 25px;
    font-size: 0.95rem;
    transition: var(--transition);
    background: rgba(67, 97, 238, 0.05);
}

.search-input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
    background: var(--white);
}

.search-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray);
}

@media (max-width: 768px) {
    .nav-search {
        order: 3;
        width: 100%;
        margin: 15px 0 0 0;
    }
}

/* Floating Cart Button for Mobile */
.floating-cart {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 60px;
    height: 60px;
    background: var(--primary);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    box-shadow: var(--shadow-lg);
    z-index: 100;
    display: none;
    transition: var(--transition);
}

.floating-cart:hover {
    transform: scale(1.1);
    background: var(--secondary);
}

.floating-cart .cart-badge {
    top: -5px;
    right: -5px;
}

@media (max-width: 768px) {
    .floating-cart {
        display: flex;
    }
}

/* Login/Register buttons */
.nav-menu a[href*="login"],
.nav-menu a[href*="register"] {
    background: rgba(67, 97, 238, 0.1);
    color: var(--primary);
    font-weight: 600;
}

.nav-menu a[href*="login"]:hover,
.nav-menu a[href*="register"]:hover {
    background: var(--primary);
    color: white;
}

/* Admin Panel Style */
.dropdown a[href="admin/"] {
    background: linear-gradient(135deg, #4361ee, #7209b7);
    color: white;
    margin: 5px;
    border-radius: var(--border-radius);
    text-align: center;
}

.dropdown a[href="admin/"]:hover {
    background: linear-gradient(135deg, #3f37c9, #5a08a1);
    color: white;
}
</style>
</head>
<body>
    <header>
        <div class="container">
            <nav>
                <div class="logo">
                    <h1><a href="index.php">FashionStore</a></h1>
                </div>
                <ul class="nav-menu">
                    <li><a href="index.php">Beranda</a></li>
                    <li><a href="contact.php">Kontak</a></li>
                    
                    <?php if (isLoggedIn()): ?>
                        <li><a href="cart.php">Keranjang</a></li>
                        <li><a href="orders.php">Pesanan</a></li>
                        <li class="user-menu">
                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            <ul class="dropdown">
                                <li><a href="profile.php">Profile</a></li>
                                <li><a href="logout.php">Logout</a></li>
                                <?php if (isAdmin()): ?>
                                    <li><a href="admin/">Admin Panel</a></li>
                                <?php endif; ?>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <!-- Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message <?php echo $_SESSION['message_type']; ?>">
                <?php 
                echo $_SESSION['message'];
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>