<?php
// File: profile.php
require_once 'config.php';

// Jika belum login, redirect ke login
if (!isLoggedIn()) {
    $_SESSION['message'] = "Silakan login terlebih dahulu";
    $_SESSION['message_type'] = 'error';
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Ambil data user dari database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    redirect('login.php');
}

// Update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Validasi
    if (empty($fullname)) {
        $errors[] = "Nama lengkap harus diisi";
    }
    
    if (empty($email)) {
        $errors[] = "Email harus diisi";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid";
    }
    
    // Cek jika email sudah digunakan oleh user lain
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        
        if ($stmt->rowCount() > 0) {
            $errors[] = "Email sudah digunakan oleh user lain";
        }
    }
    
    // Update jika tidak ada error
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET fullname = ?, email = ?, phone = ?, address = ? 
                WHERE id = ?
            ");
            $stmt->execute([$fullname, $email, $phone, $address, $user_id]);
            
            // Update session
            $_SESSION['fullname'] = $fullname;
            
            $success = "Profil berhasil diperbarui";
            
            // Refresh data user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
        } catch (PDOException $e) {
            $errors[] = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// Update password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi
    if (empty($current_password)) {
        $errors[] = "Password saat ini harus diisi";
    } elseif (!password_verify($current_password, $user['password'])) {
        $errors[] = "Password saat ini salah";
    }
    
    if (empty($new_password)) {
        $errors[] = "Password baru harus diisi";
    } elseif (strlen($new_password) < 6) {
        $errors[] = "Password baru minimal 6 karakter";
    } elseif ($new_password !== $confirm_password) {
        $errors[] = "Konfirmasi password tidak cocok";
    }
    
    // Update password jika tidak ada error
    if (empty($errors)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $user_id]);
        
        $success = "Password berhasil diubah";
    }
}

require_once 'includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <h1 class="section-title">Profil Saya</h1>
        
        <!-- Notifikasi -->
        <?php if ($success): ?>
            <div class="message success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="message error">
                <ul style="text-align: left; margin-left: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="profile-grid">
            <!-- Informasi Profil -->
            <div class="profile-card">
                <div class="profile-header">
                    <h2>Informasi Profil</h2>
                    <span class="member-since">
                        Member sejak: <?php echo date('d M Y', strtotime($user['created_at'])); ?>
                    </span>
                </div>
                
                <div class="profile-info">
                    <div class="info-item">
                        <span class="label">Username:</span>
                        <span class="value"><?php echo htmlspecialchars($user['username']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Role:</span>
                        <span class="value role-badge">
                            <?php echo $user['role'] == 'admin' ? 'Administrator' : 'Member'; ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Nama Lengkap:</span>
                        <span class="value"><?php echo htmlspecialchars($user['fullname']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Telepon:</span>
                        <span class="value"><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Alamat:</span>
                        <span class="value"><?php echo nl2br(htmlspecialchars($user['address'] ?? '-'));; ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Form Edit Profil -->
            <div class="profile-card">
                <h2>Edit Profil</h2>
                
                <form method="POST" class="profile-form">
                    <div class="form-group">
                        <label for="fullname">Nama Lengkap *</label>
                        <input type="text" id="fullname" name="fullname" 
                               value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Telepon</label>
                        <input type="text" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Alamat</label>
                        <textarea id="address" name="address" rows="4"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Ganti Password -->
        <div class="profile-card">
            <h2>Ganti Password</h2>
            
            <form method="POST" class="password-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="current_password">Password Saat Ini *</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">Password Baru *</label>
                        <input type="password" id="new_password" name="new_password" required>
                        <small class="form-help">Minimal 6 karakter</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password Baru *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
                
                <button type="submit" name="change_password" class="btn btn-primary">
                    Ganti Password
                </button>
            </form>
        </div>
        
        <!-- Statistik (Opsional) -->
        <div class="profile-stats">
            <div class="stat-card">
                <div class="stat-icon">🛒</div>
                <div class="stat-info">
                    <h3>Total Pesanan</h3>
                    <?php
                    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    $order_count = $stmt->fetch()['total'];
                    ?>
                    <p class="stat-number"><?php echo $order_count; ?></p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div class="stat-info">
                    <h3>Status</h3>
                    <p class="stat-text">
                        <?php echo $user['role'] == 'admin' ? 'Administrator' : 'Member Reguler'; ?>
                    </p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-info">
                    <h3>Member Sejak</h3>
                    <p class="stat-text">
                        <?php echo date('d M Y', strtotime($user['created_at'])); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* ===== VARIABLES CSS - Sama dengan Index ===== */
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

.section-title {
    text-align: center;
    margin-bottom: 40px;
    color: var(--dark);
    font-size: 2.5rem;
    position: relative;
    display: inline-block;
    left: 50%;
    transform: translateX(-50%);
}

.section-title::after {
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

.profile-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

@media (max-width: 992px) {
    .profile-grid {
        grid-template-columns: 1fr;
    }
}

.profile-card {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 30px;
    margin-bottom: 30px;
    border: 1px solid var(--gray-light);
    transition: var(--transition);
}

.profile-card:hover {
    box-shadow: var(--shadow-strong);
    border-color: var(--primary);
}

.profile-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 20px;
    border-bottom: 2px solid var(--accent);
}

.profile-header h2 {
    margin: 0;
    color: var(--dark);
    font-size: 1.8rem;
    font-weight: 700;
}

.member-since {
    color: var(--gray);
    font-size: 0.9rem;
    font-weight: 500;
    padding: 5px 12px;
    background: var(--light);
    border-radius: 20px;
}

.profile-info {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid var(--gray-light);
    transition: var(--transition);
}

.info-item:hover {
    background: rgba(0, 86, 179, 0.02);
    padding-left: 10px;
    padding-right: 10px;
    border-radius: 8px;
}

.info-item:last-child {
    border-bottom: none;
}

.label {
    color: var(--dark);
    font-weight: 600;
    min-width: 120px;
    font-size: 0.95rem;
}

.value {
    color: var(--gray);
    font-weight: 500;
    text-align: right;
    flex: 1;
    line-height: 1.5;
}

.role-badge {
    display: inline-block;
    padding: 5px 15px;
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: white;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Form Styles */
.profile-form, .password-form {
    margin-top: 25px;
}

.form-group {
    margin-bottom: 20px;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: var(--dark);
    font-size: 0.95rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid var(--gray-light);
    border-radius: var(--border-radius);
    font-size: 1rem;
    font-family: inherit;
    background: var(--light);
    transition: var(--transition);
    color: var(--dark);
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--primary);
    background: var(--light-bg);
    box-shadow: 0 0 0 4px rgba(0, 86, 179, 0.1);
}

.form-group textarea {
    resize: vertical;
    min-height: 120px;
}

.form-help {
    display: block;
    color: var(--gray);
    font-size: 0.85rem;
    margin-top: 5px;
    font-weight: 500;
}

/* Buttons */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 30px;
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: white;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    text-decoration: none;
    font-size: 1rem;
    font-weight: 700;
    transition: var(--transition);
    font-family: inherit;
}

.btn:hover {
    background: linear-gradient(135deg, var(--primary-light), var(--primary));
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 86, 179, 0.3);
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--primary-light), var(--primary));
}

/* Profile Stats */
.profile-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 25px;
    margin-top: 40px;
}

.stat-card {
    background: var(--light-bg);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
    transition: var(--transition);
    border: 1px solid var(--gray-light);
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-strong);
    border-color: var(--primary);
}

.stat-icon {
    font-size: 2.5rem;
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    flex-shrink: 0;
}

.stat-info h3 {
    margin: 0 0 10px 0;
    font-size: 1rem;
    color: var(--gray);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-number {
    margin: 0;
    font-size: 2rem;
    font-weight: bold;
    color: var(--dark);
    background: linear-gradient(135deg, var(--primary), var(--accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.stat-text {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--dark);
}

/* Messages */
.message {
    padding: 20px 25px;
    margin: 20px 0;
    border-radius: var(--border-radius);
    text-align: center;
    font-weight: 600;
    box-shadow: var(--shadow);
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.message.success {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: var(--success);
    border: 2px solid rgba(40, 167, 69, 0.3);
    border-left: 4px solid var(--success);
}

.message.error {
    background: linear-gradient(135deg, #fee, #fdd);
    color: var(--danger);
    border: 2px solid rgba(220, 53, 69, 0.3);
    border-left: 4px solid var(--danger);
}

@media (max-width: 768px) {
    .info-item {
        flex-direction: column;
        gap: 5px;
    }
    
    .label {
        min-width: auto;
    }
    
    .value {
        text-align: left;
    }
    
    .profile-stats {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .section-title {
        font-size: 2rem;
    }
}

@media (max-width: 480px) {
    .profile-card {
        padding: 20px;
    }
    
    .profile-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .stat-card {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .section-title {
        font-size: 1.8rem;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>