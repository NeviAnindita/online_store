<?php
// File: login.php
require_once 'config.php';

// Jika sudah login, redirect
if (isLoggedIn()) {
    redirect('index.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Cari user di database
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['fullname'] = $user['fullname'];
        
        // Set message
        $_SESSION['message'] = "Login berhasil! Selamat datang " . $user['fullname'];
        $_SESSION['message_type'] = 'success';
        
        // Redirect berdasarkan role
        if ($user['role'] == 'admin') {
            redirect('admin/');
        } else {
            redirect('index.php');
        }
    } else {
        $_SESSION['message'] = "Username atau password salah!";
        $_SESSION['message_type'] = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        /* ===== VARIABLES - Sama dengan Register ===== */
        :root {
            --primary: #0056b3;       /* Biru gelap untuk kontras tinggi */
            --primary-light: #3a7bd5; /* Biru lebih terang untuk hover */
            --secondary: #343a40;     /* Abu-abu gelap untuk teks utama */
            --accent: #ff6b35;        /* Oranye terang untuk aksen */
            --accent-dark: #e55a2b;   /* Oranye lebih gelap untuk hover */
            --dark: #212529;          /* Hitam untuk teks kontras tinggi */
            --light: #f8f9fa;         /* Abu-abu sangat terang */
            --light-bg: #ffffff;      /* Putih untuk background */
            --gray: #495057;          /* Abu-abu gelap untuk teks sekunder */
            --gray-light: #e9ecef;    /* Abu-abu sangat terang untuk border */
            --success: #28a745;       /* Hijau terang */
            --danger: #dc3545;        /* Merah terang */
            --warning: #ffc107;       /* Kuning */
            --border-radius: 12px;    /* Radius sudut */
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            --shadow-strong: 0 8px 30px rgba(0, 0, 0, 0.2);
        }
        
        /* ===== GLOBAL STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #f0f2f5 0%, #e8eaed 100%);
            color: var(--dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        a {
            text-decoration: none;
        }
        
        /* ===== HEADER - Sama dengan Register ===== */
        .header {
            background: var(--light-bg);
            border-bottom: 3px solid var(--primary);
            padding: 20px 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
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
        }
        
        .nav-menu {
            display: flex;
            gap: 30px;
            list-style: none;
        }
        
        .nav-menu a {
            color: var(--dark);
            font-weight: 600;
            font-size: 16px;
            padding: 8px 0;
            position: relative;
            transition: color 0.2s ease;
        }
        
        .nav-menu a:hover {
            color: var(--primary);
        }
        
        .nav-menu a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 3px;
            background: var(--accent);
            transition: width 0.3s ease;
        }
        
        .nav-menu a:hover::after {
            width: 100%;
        }
        
        /* ===== MAIN CONTENT - CENTERED ===== */
        .main-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 20px;
        }
        
        /* ===== LOGIN CARD - Style mirip Register ===== */
        .login-card {
            width: 100%;
            max-width: 450px;
            background: var(--light-bg);
            padding: 50px 45px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-strong);
            text-align: center;
            border: 1px solid var(--gray-light);
        }
        
        .login-title {
            font-size: 36px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 15px;
            position: relative;
        }
        
        .login-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }
        
        .login-subtitle {
            color: var(--gray);
            font-size: 16px;
            margin: 30px 0 40px;
            line-height: 1.6;
        }
        
        /* ===== FORM STYLES - Sama dengan Register ===== */
        .form-group {
            margin-bottom: 28px;
            text-align: left;
        }
        
        .form-label {
            display: block;
            margin-bottom: 10px;
            color: var(--dark);
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-input {
            width: 100%;
            padding: 15px 18px;
            border: 2px solid var(--gray-light);
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: var(--light);
            color: var(--dark);
            font-weight: 500;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(0, 86, 179, 0.15);
        }
        
        .form-input::placeholder {
            color: #adb5bd;
            font-weight: normal;
        }
        
        .password-wrapper {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            font-size: 20px;
            padding: 5px;
            transition: color 0.2s ease;
        }
        
        .password-toggle:hover {
            color: var(--primary);
        }
        
        /* ===== BUTTON - Sama dengan Register ===== */
        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        
        .btn-login:hover {
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 86, 179, 0.3);
        }
        
        /* ===== LINKS - Sama dengan Register ===== */
        .login-links {
            margin-top: 30px;
            font-size: 15px;
            color: var(--gray);
            font-weight: 500;
        }
        
        .login-links a {
            color: var(--primary);
            font-weight: 700;
            transition: color 0.2s ease;
        }
        
        .login-links a:hover {
            color: var(--primary-light);
            text-decoration: underline;
        }
        
        .link-row {
            margin-bottom: 12px;
        }
        
        /* ===== MESSAGES - Sama dengan Register ===== */
        .alert {
            padding: 18px 22px;
            border-radius: 10px;
            margin-bottom: 30px;
            font-size: 14px;
            text-align: left;
            border: 2px solid;
            animation: fadeIn 0.3s ease;
            font-weight: 500;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: var(--success);
            border-color: rgba(40, 167, 69, 0.3);
            border-left: 4px solid var(--success);
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fee 0%, #fdd 100%);
            color: var(--danger);
            border-color: rgba(220, 53, 69, 0.3);
            border-left: 4px solid var(--danger);
        }
        
        /* ===== FOOTER - Sama dengan Register ===== */
        .footer {
            text-align: center;
            padding: 25px 0;
            color: var(--gray);
            font-size: 14px;
            border-top: 2px solid var(--gray-light);
            background: var(--light-bg);
            font-weight: 500;
        }
        
        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .nav-menu {
                gap: 20px;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .login-card {
                padding: 40px 30px;
                margin: 0 20px;
            }
            
            .login-title {
                font-size: 32px;
            }
        }
        
        @media (max-width: 480px) {
            .login-card {
                padding: 35px 25px;
            }
            
            .login-title {
                font-size: 28px;
            }
            
            .form-input {
                padding: 14px 16px;
                font-size: 15px;
            }
            
            .btn-login {
                padding: 15px;
            }
            
            .nav-menu {
                gap: 15px;
                font-size: 14px;
            }
            
            .logo {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <header class="header">
        <div class="header-container">
            <div class="logo">
                <i class="bi bi-shop"></i>
                <span>FashionStore</span>
            </div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.php">Beranda</a></li>
                    <li><a href="contact.php">Kontak</a></li>
                    <li><a href="login.php" style="color: var(--primary); font-weight: 700; position: relative;">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </a></li>
                    <li><a href="register.php">Register</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- MAIN CONTENT - CENTERED -->
    <main class="main-content">
        <div class="login-card">
            <h1 class="login-title">Login</h1>
            <p class="login-subtitle">Masuk ke akun FashionStore Anda</p>
            
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message_type'] ?? 'error'; ?>">
                    <?php echo $_SESSION['message']; ?>
                </div>
                <?php 
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
                ?>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label for="username" class="form-label">Username atau Email</label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-input" 
                           required 
                           placeholder="admin@toko.com"
                           autocomplete="username"
                           autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="password-wrapper">
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="form-input" 
                               required 
                               placeholder="••••••••"
                               autocomplete="current-password">
                        <button type="button" class="password-toggle" onclick="togglePassword()">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn-login">Login</button>
            </form>
            
            <div class="login-links">
                <div class="link-row">
                    Belum punya akun? <a href="register.php">Daftar di sini</a>
                </div>
                <div class="link-row">
                    <a href="forgot-password.php">Lupa password?</a>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-container">
            <p>&copy; <?php echo date('Y'); ?> FashionStore. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            }
        }
        
        // Auto focus pada username field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').focus();
        });
        
        // Submit form dengan Enter key
        document.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && e.target.id === 'password') {
                document.getElementById('loginForm').submit();
            }
        });
        
        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username) {
                e.preventDefault();
                alert('Silakan masukkan username atau email');
                document.getElementById('username').focus();
                return false;
            }
            
            if (!password) {
                e.preventDefault();
                alert('Silakan masukkan password');
                document.getElementById('password').focus();
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>