<?php
// File: register.php
require_once 'config.php';

// Jika sudah login, redirect ke home
if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $email = trim($_POST['email']);
    $fullname = trim($_POST['fullname']);
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    
    // Validasi
    if (empty($username)) {
        $errors[] = "Username harus diisi";
    } elseif (strlen($username) < 3) {
        $errors[] = "Username minimal 3 karakter";
    } elseif (!validateUsername($username)) {
        $errors[] = "Username hanya boleh berisi huruf, angka, dan underscore";
    }
    
    if (empty($email)) {
        $errors[] = "Email harus diisi";
    } elseif (!validateEmail($email)) {
        $errors[] = "Format email tidak valid";
    }
    
    if (empty($password)) {
        $errors[] = "Password harus diisi";
    } elseif (!validatePassword($password)) {
        $errors[] = "Password minimal 6 karakter";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Konfirmasi password tidak cocok";
    }
    
    if (empty($fullname)) {
        $errors[] = "Nama lengkap harus diisi";
    }
    
    // Cek apakah username/email sudah ada
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->rowCount() > 0) {
            $errors[] = "Username atau email sudah terdaftar";
        }
    }
    
    // Jika tidak ada error, simpan ke database
    if (empty($errors)) {
        try {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert ke database
            $stmt = $pdo->prepare("INSERT INTO users (username, password, email, fullname, address, phone) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $hashed_password, $email, $fullname, $address, $phone]);
            
            // Auto login setelah registrasi
            $user_id = $pdo->lastInsertId();
            
            // Ambil data user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['fullname'] = $user['fullname'];
            
            // Set message success
            $_SESSION['message'] = "Registrasi berhasil! Selamat datang " . $user['fullname'];
            $_SESSION['message_type'] = 'success';
            
            // Redirect ke home
            redirect('index.php');
            
        } catch (PDOException $e) {
            $errors[] = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - FashionStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        /* ===== VARIABLES - Warna Kontras Tinggi ===== */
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
        
        /* ===== HEADER ===== */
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
        
        /* ===== REGISTER CARD ===== */
        .register-card {
            width: 100%;
            max-width: 520px;
            background: var(--light-bg);
            padding: 50px 45px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-strong);
            text-align: center;
            border: 1px solid var(--gray-light);
        }
        
        .register-title {
            font-size: 36px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 10px;
            position: relative;
        }
        
        .register-title::after {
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
        
        .register-subtitle {
            color: var(--gray);
            font-size: 16px;
            margin: 25px 0 40px;
            line-height: 1.6;
        }
        
        /* ===== FORM STYLES ===== */
        .form-group {
            margin-bottom: 25px;
            text-align: left;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-label.required::after {
            content: " *";
            color: var(--danger);
        }
        
        .form-input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--gray-light);
            border-radius: 10px;
            font-size: 15px;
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
        
        textarea.form-input {
            resize: vertical;
            min-height: 90px;
            line-height: 1.5;
        }
        
        .form-help {
            display: block;
            margin-top: 6px;
            color: var(--gray);
            font-size: 12px;
            font-weight: 500;
        }
        
        /* Password wrapper */
        .password-wrapper {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            font-size: 18px;
            padding: 4px;
            transition: color 0.2s ease;
        }
        
        .password-toggle:hover {
            color: var(--primary);
        }
        
        /* Checkbox */
        .form-check {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-top: 15px;
            padding: 15px;
            background: var(--light);
            border-radius: 10px;
            border: 2px solid var(--gray-light);
        }
        
        .form-check input[type="checkbox"] {
            margin-top: 5px;
            accent-color: var(--primary);
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .form-check label {
            font-size: 14px;
            color: var(--dark);
            text-align: left;
            line-height: 1.6;
            font-weight: 500;
            flex: 1;
        }
        
        .form-check a {
            color: var(--primary);
            font-weight: 600;
            transition: color 0.2s ease;
        }
        
        .form-check a:hover {
            color: var(--primary-light);
            text-decoration: underline;
        }
        
        /* ===== BUTTON ===== */
        .btn-register {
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
            margin-top: 20px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        
        .btn-register:hover {
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 86, 179, 0.3);
        }
        
        /* ===== ERROR MESSAGES ===== */
        .error-messages {
            background: linear-gradient(135deg, #fee 0%, #fdd 100%);
            color: var(--danger);
            border-left: 4px solid var(--danger);
            padding: 18px 22px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: left;
            animation: fadeIn 0.3s ease;
            border: 2px solid rgba(220, 53, 69, 0.2);
        }
        
        .error-messages ul {
            margin: 0;
            padding-left: 20px;
        }
        
        .error-messages li {
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .error-messages li:last-child {
            margin-bottom: 0;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* ===== SUCCESS MESSAGES ===== */
        .success-messages {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: var(--success);
            border-left: 4px solid var(--success);
            padding: 18px 22px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: left;
            animation: fadeIn 0.3s ease;
            border: 2px solid rgba(40, 167, 69, 0.2);
        }
        
        /* ===== LINKS ===== */
        .register-links {
            margin-top: 30px;
            font-size: 15px;
            color: var(--gray);
            font-weight: 500;
        }
        
        .register-links a {
            color: var(--primary);
            font-weight: 700;
            transition: color 0.2s ease;
        }
        
        .register-links a:hover {
            color: var(--primary-light);
            text-decoration: underline;
        }
        
        /* ===== FOOTER ===== */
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
            
            .register-card {
                padding: 40px 30px;
                margin: 0 20px;
            }
            
            .register-title {
                font-size: 32px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
        
        @media (max-width: 480px) {
            .register-card {
                padding: 35px 25px;
            }
            
            .register-title {
                font-size: 28px;
            }
            
            .form-input {
                padding: 13px 15px;
                font-size: 14px;
            }
            
            .btn-register {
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
        
        /* ===== UTILITY ===== */
        .text-danger {
            color: var(--danger);
            font-weight: 600;
        }
        
        .text-success {
            color: var(--success);
            font-weight: 600;
        }
        
        .text-warning {
            color: var(--warning);
            font-weight: 600;
        }
        
        /* ===== PASSWORD STRENGTH ===== */
        .password-strength {
            margin-top: 8px;
            height: 4px;
            border-radius: 2px;
            background: var(--gray-light);
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s ease, background 0.3s ease;
        }
        
        .strength-weak {
            background: var(--danger);
            width: 33%;
        }
        
        .strength-medium {
            background: var(--warning);
            width: 66%;
        }
        
        .strength-strong {
            background: var(--success);
            width: 100%;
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
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php" style="color: var(--primary); font-weight: 700; position: relative;">
                        <i class="bi bi-person-plus"></i> Register
                    </a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- MAIN CONTENT - CENTERED -->
    <main class="main-content">
        <div class="register-card">
            <h1 class="register-title">Registrasi</h1>
            <p class="register-subtitle">Bergabunglah dengan ribuan pelanggan FashionStore dan nikmati pengalaman belanja terbaik</p>
            
            <?php if (!empty($errors)): ?>
                <div class="error-messages">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="registerForm">
                <!-- Username -->
                <div class="form-group">
                    <label for="username" class="form-label required">Username</label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-input" 
                           required 
                           placeholder="contoh: johndoe"
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                           pattern="[a-zA-Z0-9_]{3,}"
                           title="Minimal 3 karakter, hanya huruf, angka, underscore">
                    <small class="form-help">Minimal 3 karakter, hanya huruf, angka, underscore</small>
                </div>
                
                <!-- Email -->
                <div class="form-group">
                    <label for="email" class="form-label required">Email</label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           class="form-input" 
                           required 
                           placeholder="contoh: email@domain.com"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <!-- Password -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="password" class="form-label required">Password</label>
                        <div class="password-wrapper">
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-input" 
                                   required 
                                   placeholder="••••••••"
                                   minlength="6"
                                   oninput="checkPasswordStrength(this.value)">
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength">
                            <div class="strength-bar" id="passwordStrength"></div>
                        </div>
                        <small class="form-help">Minimal 6 karakter</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="form-label required">Konfirmasi Password</label>
                        <div class="password-wrapper">
                            <input type="password" 
                                   id="confirm_password" 
                                   name="confirm_password" 
                                   class="form-input" 
                                   required 
                                   placeholder="••••••••"
                                   minlength="6">
                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <small id="passwordMatch" class="form-help"></small>
                    </div>
                </div>
                
                <!-- Fullname -->
                <div class="form-group">
                    <label for="fullname" class="form-label required">Nama Lengkap</label>
                    <input type="text" 
                           id="fullname" 
                           name="fullname" 
                           class="form-input" 
                           required 
                           placeholder="Contoh: John Doe"
                           value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ''; ?>">
                </div>
                
                <!-- Phone -->
                <div class="form-group">
                    <label for="phone" class="form-label">Nomor Telepon</label>
                    <input type="tel" 
                           id="phone" 
                           name="phone" 
                           class="form-input" 
                           placeholder="Contoh: 081234567890"
                           pattern="[0-9]{10,13}"
                           title="Masukkan nomor telepon yang valid (10-13 digit)"
                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    <small class="form-help">Opsional, 10-13 digit angka</small>
                </div>
                
                <!-- Address -->
                <div class="form-group">
                    <label for="address" class="form-label">Alamat</label>
                    <textarea id="address" 
                              name="address" 
                              class="form-input" 
                              rows="4"
                              placeholder="Masukkan alamat lengkap untuk pengiriman barang"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    <small class="form-help">Opsional, tetapi diperlukan untuk pengiriman</small>
                </div>
                
                <!-- Terms Checkbox -->
                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">
                            Saya menyetujui <a href="terms.php">Syarat & Ketentuan</a>*
                        </label>
                    </div>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="btn-register">Daftar Sekarang</button>
            </form>
            
            <div class="register-links">
                <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
                <p style="margin-top: 10px;">Kembali ke <a href="index.php">Beranda</a></p>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-container">
            <p>&copy; <?php echo date('Y'); ?> FashionStore. All rights reserved. <span style="color: var(--accent); font-weight: 700;">Belanja Aman & Nyaman</span></p>
        </div>
    </footer>

    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const passwordInput = document.getElementById(fieldId);
            const toggleIcon = passwordInput.nextElementSibling.querySelector('i');
            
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
        
        // Check password strength
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('passwordStrength');
            let strength = 0;
            
            // Check length
            if (password.length >= 6) strength++;
            if (password.length >= 8) strength++;
            
            // Check for mixed case
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            
            // Check for numbers
            if (password.match(/\d/)) strength++;
            
            // Check for special characters
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            // Update strength bar
            strengthBar.className = 'strength-bar';
            if (strength === 0) {
                strengthBar.style.width = '0';
            } else if (strength <= 2) {
                strengthBar.className += ' strength-weak';
            } else if (strength <= 4) {
                strengthBar.className += ' strength-medium';
            } else {
                strengthBar.className += ' strength-strong';
            }
        }
        
        // Real-time password validation
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            const passwordMatch = document.getElementById('passwordMatch');
            
            function validatePassword() {
                if (password.value && confirmPassword.value) {
                    if (password.value !== confirmPassword.value) {
                        confirmPassword.style.borderColor = 'var(--danger)';
                        confirmPassword.style.boxShadow = '0 0 0 4px rgba(220, 53, 69, 0.15)';
                        passwordMatch.textContent = 'Password tidak cocok!';
                        passwordMatch.style.color = 'var(--danger)';
                        passwordMatch.style.fontWeight = '600';
                        return false;
                    } else {
                        confirmPassword.style.borderColor = 'var(--success)';
                        confirmPassword.style.boxShadow = '0 0 0 4px rgba(40, 167, 69, 0.15)';
                        passwordMatch.textContent = '✓ Password cocok';
                        passwordMatch.style.color = 'var(--success)';
                        passwordMatch.style.fontWeight = '600';
                        return true;
                    }
                } else {
                    confirmPassword.style.borderColor = 'var(--gray-light)';
                    confirmPassword.style.boxShadow = 'none';
                    passwordMatch.textContent = '';
                    return true;
                }
            }
            
            if (password && confirmPassword) {
                password.addEventListener('input', validatePassword);
                confirmPassword.addEventListener('input', validatePassword);
                password.addEventListener('input', function() {
                    checkPasswordStrength(this.value);
                });
            }
            
            // Auto focus on first field
            document.getElementById('username').focus();
            
            // Form validation before submit
            const form = document.getElementById('registerForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const terms = document.getElementById('terms');
                    let hasError = false;
                    
                    // Validate password match
                    if (password && confirmPassword && !validatePassword()) {
                        e.preventDefault();
                        alert('Password dan konfirmasi password harus sama!');
                        confirmPassword.focus();
                        hasError = true;
                    }
                    
                    // Validate terms
                    if (terms && !terms.checked) {
                        if (!hasError) {
                            e.preventDefault();
                            alert('Anda harus menyetujui syarat dan ketentuan!');
                            terms.focus();
                            hasError = true;
                        }
                    }
                    
                    // Validate all required fields
                    const requiredFields = form.querySelectorAll('[required]');
                    requiredFields.forEach(field => {
                        if (!field.value.trim() && !hasError) {
                            e.preventDefault();
                            alert('Harap lengkapi semua field yang wajib diisi!');
                            field.focus();
                            hasError = true;
                        }
                    });
                    
                    return !hasError;
                });
            }
        });
        
        // Enter key support
        document.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT') {
                if (e.target.type === 'checkbox') return;
                if (e.target.id !== 'confirm_password' && e.target.id !== 'address') {
                    // Find next input
                    const inputs = Array.from(document.querySelectorAll('input, textarea'));
                    const currentIndex = inputs.indexOf(e.target);
                    if (currentIndex < inputs.length - 1) {
                        e.preventDefault();
                        inputs[currentIndex + 1].focus();
                    }
                    return;
                }
                if (e.target.id === 'confirm_password') {
                    e.preventDefault();
                    document.getElementById('registerForm').submit();
                }
            }
        });
    </script>
</body>
</html>