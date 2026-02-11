<?php
// admin/login.php - SIMPLE FIXED VERSION
session_start();

// Database configuration - PASTIKAN SESUAI DENGAN SETUP ANDA
$host = 'localhost';
$dbname = 'toko_online';  // NAMA DATABASE YANG ANDA PAKAI
$username = 'root';
$password = '';

try {
    // Coba connect ke database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Test connection
    $pdo->query("SELECT 1");
    
} catch(PDOException $e) {
    // Jika database tidak ada, buat database
    try {
        $pdo = new PDO("mysql:host=$host", $username, $password);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
        $pdo->exec("USE $dbname");
        
        // Buat tabel users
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
        
        // Tambah admin default
        $check = $pdo->query("SELECT COUNT(*) as count FROM users WHERE email = 'admin@toko.com'");
        $result = $check->fetch();
        
        if ($result['count'] == 0) {
            $stmt = $pdo->prepare("INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute(['Administrator', 'admin@toko.com', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
        }
        
    } catch(PDOException $e2) {
        die("Database setup failed: " . $e2->getMessage());
    }
}

// Cek jika sudah login
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

// Cek dan buat admin jika belum ada
$checkAdmin = $pdo->query("SELECT COUNT(*) as count FROM users WHERE email = 'admin@toko.com' AND role = 'admin'");
$adminCount = $checkAdmin->fetch()['count'];

if ($adminCount == 0) {
    // Hapus dulu jika ada duplicate
    $pdo->exec("DELETE FROM users WHERE email = 'admin@toko.com'");
    
    // Tambah admin
    $stmt = $pdo->prepare("INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute(['Administrator', 'admin@toko.com', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
    
    $successMessage = "Admin default berhasil dibuat!";
}

$error = '';
$success = $successMessage ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = "Email dan password harus diisi!";
    } else {
        // Cari user dengan role admin
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Cek password
            if (password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_email'] = $user['email'];
                $_SESSION['admin_name'] = $user['fullname'];
                $_SESSION['admin_role'] = $user['role'];
                
                // Redirect ke dashboard
                header('Location: dashboard.php');
                exit();
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Email tidak ditemukan atau anda bukan admin!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px;
        }
        .login-box {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 400px;
            width: 100%;
            margin: auto;
        }
        .alert {
            margin-bottom: 20px;
        }
        .credentials-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
            border-left: 4px solid #007bff;
        }
        .btn-login {
            background: linear-gradient(to right, #6a11cb, #2575fc);
            border: none;
            padding: 12px;
            font-weight: 600;
            width: 100%;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        .form-control {
            padding: 12px 15px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
        }
        .form-control:focus {
            border-color: #6a11cb;
            box-shadow: 0 0 0 0.25rem rgba(106, 17, 203, 0.25);
        }
        .brand-logo {
            text-align: center;
            margin-bottom: 30px;
            color: #6a11cb;
            font-weight: bold;
            font-size: 24px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="login-box">
                    <div class="brand-logo">
                        <i class="bi bi-shop"></i> Toko Online Admin
                    </div>
                    
                    <h2 class="text-center mb-4">🔐 Admin Login</h2>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" 
                                   value="admin@toko.com" required autofocus>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" 
                                   value="admin123" required>
                            <div class="form-text">Password sudah diisi untuk testing</div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-login mt-3">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                    </form>
                    
                    <div class="credentials-box">
                        <h6>📋 Akun Admin Default:</h6>
                        <p><strong>Email:</strong> admin@toko.com</p>
                        <p><strong>Password:</strong> admin123</p>
                        <p class="mb-0"><small><i>Gunakan akun ini untuk login pertama kali</i></small></p>
                    </div>
                    
                    <div class="text-center mt-3">
                        <a href="../index.php" class="text-decoration-none">
                            <i class="bi bi-arrow-left"></i> Kembali ke Toko
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.querySelector('input[name="password"]');
            const form = document.querySelector('form');
            
            // Add toggle button
            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'btn btn-sm btn-outline-secondary position-absolute';
            toggleBtn.style.right = '10px';
            toggleBtn.style.top = '50%';
            toggleBtn.style.transform = 'translateY(-50%)';
            toggleBtn.innerHTML = '<i class="bi bi-eye"></i>';
            
            const passwordContainer = passwordInput.parentElement;
            passwordContainer.style.position = 'relative';
            passwordContainer.appendChild(toggleBtn);
            
            toggleBtn.addEventListener('click', function() {
                const type = passwordInput.type === 'password' ? 'text' : 'password';
                passwordInput.type = type;
                this.innerHTML = type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
            });
            
            // Auto submit on Enter
            passwordInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    form.submit();
                }
            });
        });
    </script>
</body>
</html>