<?php
// File: contact.php
require_once 'config.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hubungi Kami - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        /* ===== VARIABLES - Sama dengan Index ===== */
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
        
        /* ===== RESET & BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            color: var(--dark);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        a {
            text-decoration: none;
            color: var(--primary);
            transition: var(--transition);
        }
        
        a:hover {
            color: var(--primary-light);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* ===== HEADER ===== */
        .header {
            background: white;
            box-shadow: var(--shadow);
            padding: 20px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 3px solid var(--primary);
        }
        
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo i {
            color: var(--accent);
            font-size: 32px;
        }
        
        .logo span {
            background: linear-gradient(90deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
        }
        
        .nav-menu {
            display: flex;
            gap: 30px;
            list-style: none;
        }
        
        .nav-menu a {
            color: var(--dark);
            font-weight: 600;
            padding: 8px 0;
            position: relative;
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
        
        /* ===== MAIN CONTENT ===== */
        .main-content {
            flex: 1;
            padding: 60px 0;
        }
        
        .page-title {
            text-align: center;
            margin-bottom: 60px;
        }
        
        .page-title h1 {
            font-size: 2.8rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }
        
        .page-title h1::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }
        
        .page-title p {
            color: var(--gray);
            font-size: 1.2rem;
            max-width: 600px;
            margin: 30px auto 0;
            line-height: 1.8;
        }
        
        /* ===== CONTACT GRID ===== */
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
        }
        
        /* ===== CONTACT INFO ===== */
        .contact-info {
            background: var(--light-bg);
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-strong);
            border: 1px solid var(--gray-light);
        }
        
        .contact-info h2 {
            font-size: 2rem;
            color: var(--dark);
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--accent);
        }
        
        .info-item {
            margin-bottom: 35px;
        }
        
        .info-item h3 {
            color: var(--dark);
            font-size: 1.3rem;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .info-item h3 i {
            color: var(--accent);
            font-size: 24px;
        }
        
        .info-item p {
            color: var(--gray);
            line-height: 1.8;
            margin-bottom: 20px;
            font-size: 1.05rem;
        }
        
        .btn-contact {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border-radius: var(--border-radius);
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }
        
        .btn-contact:hover {
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 86, 179, 0.3);
        }
        
        /* ===== CONTACT FORM ===== */
        .contact-form {
            background: var(--light-bg);
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-strong);
            border: 1px solid var(--gray-light);
        }
        
        .contact-form h2 {
            font-size: 2rem;
            color: var(--dark);
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--accent);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: var(--dark);
            font-weight: 600;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--gray-light);
            border-radius: var(--border-radius);
            font-size: 1rem;
            font-family: inherit;
            background: var(--light);
            transition: var(--transition);
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            background: var(--light-bg);
            box-shadow: 0 0 0 4px rgba(0, 86, 179, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 140px;
        }
        
        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            border-radius: var(--border-radius);
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn-submit:hover {
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 86, 179, 0.3);
        }
        
        /* ===== MAP SECTION ===== */
        .map-section {
            margin-top: 80px;
            text-align: center;
        }
        
        .map-section h2 {
            font-size: 2rem;
            color: var(--dark);
            margin-bottom: 40px;
            position: relative;
            display: inline-block;
        }
        
        .map-section h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }
        
        .map-container {
            width: 100%;
            height: 350px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-strong);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .map-content {
            text-align: center;
            padding: 40px;
        }
        
        .map-content i {
            font-size: 4rem;
            margin-bottom: 25px;
            color: rgba(255,255,255,0.9);
        }
        
        .map-content h3 {
            color: white;
            margin-bottom: 15px;
            font-size: 1.8rem;
            font-weight: 700;
        }
        
        .map-content p {
            color: rgba(255,255,255,0.9);
            font-size: 1.1rem;
            margin-bottom: 25px;
            max-width: 500px;
        }
        
        /* ===== FOOTER ===== */
        .footer {
            background: #1a1a2e;
            color: white;
            padding: 60px 0 30px;
            margin-top: auto;
            border-top: 5px solid var(--accent);
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 50px;
            margin-bottom: 40px;
        }
        
        .footer-section h3 {
            color: white;
            margin-bottom: 25px;
            font-size: 1.5rem;
            font-weight: 700;
            position: relative;
            padding-bottom: 10px;
        }
        
        .footer-section h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 3px;
            background: var(--accent);
        }
        
        .footer-section p {
            color: #b0b0b0;
            line-height: 1.8;
            font-size: 1rem;
        }
        
        .footer-links {
            list-style: none;
            padding: 0;
        }
        
        .footer-links li {
            margin-bottom: 15px;
        }
        
        .footer-links a {
            color: #b0b0b0;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .footer-links a:hover {
            color: white;
            transform: translateX(5px);
        }
        
        .footer-links a i {
            color: var(--accent);
            font-size: 12px;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: #b0b0b0;
            font-size: 0.95rem;
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .contact-grid {
                gap: 40px;
            }
            
            .footer-content {
                gap: 40px;
            }
        }
        
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 20px;
            }
            
            .nav-menu {
                gap: 20px;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .contact-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            
            .contact-info,
            .contact-form {
                padding: 35px 30px;
            }
            
            .page-title h1 {
                font-size: 2.3rem;
            }
            
            .map-container {
                height: 300px;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                gap: 35px;
            }
        }
        
        @media (max-width: 480px) {
            .page-title h1 {
                font-size: 2rem;
            }
            
            .contact-info,
            .contact-form {
                padding: 30px 25px;
            }
            
            .info-item h3 {
                font-size: 1.2rem;
            }
            
            .btn-contact,
            .btn-submit {
                padding: 14px 20px;
            }
            
            .map-container {
                height: 250px;
            }
            
            .map-content {
                padding: 25px;
            }
            
            .map-content i {
                font-size: 3rem;
            }
            
            .map-content h3 {
                font-size: 1.5rem;
            }
            
            .footer {
                padding: 40px 0 20px;
            }
        }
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
                    <li><a href="contact.php" style="color: var(--primary); font-weight: 700;"><i class="bi bi-envelope"></i> Kontak</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="profile.php"><i class="bi bi-person"></i> Profile</a></li>
                        <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a></li>
                        <li><a href="register.php"><i class="bi bi-person-plus"></i> Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="container">
            <div class="page-title">
                <h1>Hubungi Kami</h1>
                <p>Kami siap membantu Anda. Hubungi kami melalui berbagai cara di bawah ini.</p>
            </div>
            
            <div class="contact-grid">
                <!-- Contact Info -->
                <div class="contact-info">
                    <h2>Informasi Kontak</h2>
                    
                    <div class="info-item">
                        <h3><i class="bi bi-geo-alt"></i> Alamat</h3>
                        <p>Jl. Ahamad Yani No. 23<br>Mojokerto 12345, Jawa Timur</p>
                        <button class="btn-contact" onclick="showDirections()">
                            <i class="bi bi-google"></i> Buka di Google Maps
                        </button>
                    </div>
                    
                    <div class="info-item">
                        <h3><i class="bi bi-whatsapp"></i> WhatsApp</h3>
                        <p>(+62) 123-4567-789</p>
                        <a href="https://wa.me/621234567789" target="_blank" class="btn-contact">
                            <i class="bi bi-whatsapp"></i> Chat via WhatsApp
                        </a>
                    </div>
                    
                    <div class="info-item">
                        <h3><i class="bi bi-envelope"></i> Email</h3>
                        <p>info@fashionstore.com</p>
                        <a href="mailto:info@fashionstore.com" class="btn-contact">
                            <i class="bi bi-envelope"></i> Kirim Email
                        </a>
                    </div>
                    
                    <div class="info-item">
                        <h3><i class="bi bi-clock"></i> Jam Operasional</h3>
                        <p>Senin - Jumat: 09:00 - 21:00<br>
                           Sabtu - Minggu: 10:00 - 22:00</p>
                    </div>
                </div>
                
                <!-- Contact Form -->
                <div class="contact-form">
                    <h2>Kirim Pesan</h2>
                    <form method="POST" id="contactForm">
                        <div class="form-group">
                            <label for="name">Nama Lengkap *</label>
                            <input type="text" id="name" name="name" required 
                                   placeholder="Masukkan nama lengkap Anda">
                        </div>
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" required 
                                   placeholder="contoh: email@domain.com">
                        </div>
                        <div class="form-group">
                            <label for="subject">Subjek *</label>
                            <input type="text" id="subject" name="subject" required 
                                   placeholder="Masukkan subjek pesan">
                        </div>
                        <div class="form-group">
                            <label for="message">Pesan *</label>
                            <textarea id="message" name="message" required 
                                      placeholder="Tulis pesan Anda di sini..."></textarea>
                        </div>
                        <button type="submit" class="btn-submit">
                            <i class="bi bi-send"></i> Kirim Pesan
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Map Section -->
            <div class="map-section">
                <h2>Lokasi Kami</h2>
                <div class="map-container">
                    <div class="map-content">
                        <i class="bi bi-geo-alt"></i>
                        <h3>FashionStore Mojokerto</h3>
                        <p>Jl. Ahamad Yani No. 23, Mojokerto 12345, Jawa Timur</p>
                        <button class="btn-contact" onclick="showDirections()">
                            <i class="bi bi-google"></i> Lihat Peta Lengkap
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>FashionStore</h3>
                    <p>Toko baju online terpercaya dengan kualitas terbaik dan harga terjangkau. Temukan gaya terbaru untuk setiap kesempatan.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Kontak</h3>
                    <ul class="footer-links">
                        <li><a href="mailto:info@fashionstore.com"><i class="bi bi-chevron-right"></i> Email: info@fashionstore.com</a></li>
                        <li><a href="tel:0211234567"><i class="bi bi-chevron-right"></i> Telp: (021) 123-4567</a></li>
                        <li><a href="https://wa.me/621234567789" target="_blank"><i class="bi bi-chevron-right"></i> WhatsApp: (+62) 123-4567-789</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Link Cepat</h3>
                    <ul class="footer-links">
                        <li><a href="index.php"><i class="bi bi-chevron-right"></i> Beranda</a></li>
                        <li><a href="products.php"><i class="bi bi-chevron-right"></i> Produk</a></li>
                        <li><a href="contact.php"><i class="bi bi-chevron-right"></i> Kontak</a></li>
                        <li><a href="about.php"><i class="bi bi-chevron-right"></i> Tentang Kami</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> FashionStore. All rights reserved. <span style="color: var(--accent); font-weight: 700;">Belanja Aman & Nyaman</span></p>
            </div>
        </div>
    </footer>

    <script>
        // Function to open Google Maps
        function showDirections() {
            const address = "Jl. Ahamad Yani No. 23, Mojokerto 12345, Jawa Timur";
            const url = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`;
            window.open(url, '_blank');
        }
        
        // Form validation
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const subject = document.getElementById('subject').value.trim();
            const message = document.getElementById('message').value.trim();
            
            if (!name || !email || !subject || !message) {
                e.preventDefault();
                alert('Silakan lengkapi semua field yang wajib diisi!');
                return false;
            }
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Format email tidak valid!');
                document.getElementById('email').focus();
                return false;
            }
            
            return true;
        });
        
        // Auto-focus on first field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('name').focus();
        });
    </script>
</body>
</html>