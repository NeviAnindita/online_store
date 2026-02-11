<?php
// admin/products_create.php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'online_store';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper functions
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_role']) && $_SESSION['admin_role'] == 'admin';
}

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Process form submission
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    
    // Validation
    if (empty($name)) {
        $errors[] = "Nama produk harus diisi";
    }
    
    if (empty($description)) {
        $errors[] = "Deskripsi produk harus diisi";
    }
    
    if ($price <= 0) {
        $errors[] = "Harga produk harus lebih dari 0";
    }
    
    if ($stock < 0) {
        $errors[] = "Stok tidak boleh negatif";
    }
    
    // Handle image upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (in_array($_FILES['image']['type'], $allowed_types)) {
            if ($_FILES['image']['size'] <= $max_size) {
                $upload_dir = '../uploads/products/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '_' . time() . '.' . $file_extension;
                $target_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                    $image_path = 'uploads/products/' . $filename;
                } else {
                    $errors[] = "Gagal mengupload gambar";
                }
            } else {
                $errors[] = "Ukuran gambar terlalu besar (maksimal 2MB)";
            }
        } else {
            $errors[] = "Format gambar tidak didukung (hanya JPEG, JPG, PNG, GIF, WEBP)";
        }
    }
    
    // If no errors, insert product
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO products (name, description, price, stock, image, category) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([$name, $description, $price, $stock, $image_path, $category]);
            
            $product_id = $pdo->lastInsertId();
            
            $_SESSION['flash_message'] = "Produk berhasil ditambahkan!";
            $_SESSION['flash_type'] = 'success';
            header("Location: products_detail.php?id=$product_id");
            exit();
            
        } catch(Exception $e) {
            $errors[] = "Gagal menambahkan produk: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk Baru - Admin Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a56d4;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .form-card {
            max-width: 800px;
            margin: 0 auto;
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            border-radius: 15px;
        }
        
        .btn-admin {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .btn-admin:hover {
            background: var(--secondary);
            color: white;
        }
        
        .image-preview {
            width: 200px;
            height: 200px;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #f8f9fa;
            margin-bottom: 20px;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Admin Panel
            </a>
            <div class="d-flex align-items-center">
                <a href="products.php" class="btn btn-outline-primary me-2">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="mb-0">Tambah Produk Baru</h4>
                    <div>
                        <span class="badge bg-primary">ID Baru</span>
                    </div>
                </div>
                
                <!-- Form -->
                <div class="card form-card">
                    <div class="card-body p-5">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo $error; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <!-- Product Image -->
                                <div class="col-md-4 mb-4">
                                    <div class="image-preview" id="imagePreview">
                                        <i class="bi bi-image" style="font-size: 48px; color: #dee2e6;"></i>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Gambar Produk</label>
                                        <input type="file" class="form-control" name="image" id="imageInput" accept="image/*">
                                        <small class="text-muted">Format: JPEG, JPG, PNG, GIF, WEBP (Maksimal 2MB)</small>
                                    </div>
                                </div>
                                
                                <!-- Product Details -->
                                <div class="col-md-8">
                                    <div class="row">
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Nama Produk *</label>
                                            <input type="text" class="form-control" name="name" 
                                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                                   required placeholder="Contoh: Kaos Polos Premium">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Harga (Rp) *</label>
                                            <input type="number" class="form-control" name="price" 
                                                   value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>" 
                                                   required min="0" step="1000" placeholder="129000">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Stok *</label>
                                            <input type="number" class="form-control" name="stock" 
                                                   value="<?php echo htmlspecialchars($_POST['stock'] ?? '0'); ?>" 
                                                   required min="0" placeholder="50">
                                        </div>
                                        
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Kategori</label>
                                            <input type="text" class="form-control" name="category" 
                                                   value="<?php echo htmlspecialchars($_POST['category'] ?? ''); ?>" 
                                                   placeholder="Contoh: T-Shirt, Jacket, Pants">
                                        </div>
                                        
                                        <div class="col-12 mb-4">
                                            <label class="form-label">Deskripsi Produk *</label>
                                            <textarea class="form-control" name="description" rows="5" required 
                                                      placeholder="Deskripsi lengkap produk..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="d-flex justify-content-between">
                                                <a href="products.php" class="btn btn-secondary">Batal</a>
                                                <button type="submit" class="btn btn-admin">
                                                    <i class="bi bi-check-circle"></i> Simpan Produk
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Quick Tips -->
                <div class="alert alert-info mt-4">
                    <h6><i class="bi bi-lightbulb"></i> Tips:</h6>
                    <ul class="mb-0">
                        <li>Gunakan nama produk yang deskriptif dan mudah dicari</li>
                        <li>Upload gambar dengan kualitas baik untuk meningkatkan konversi penjualan</li>
                        <li>Perbarui stok secara berkala untuk menghindari kehabisan stok</li>
                        <li>Gunakan kategori untuk memudahkan pengelompokan produk</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image preview
        document.getElementById('imageInput').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            const file = e.target.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                }
                
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = `<i class="bi bi-image" style="font-size: 48px; color: #dee2e6;"></i>`;
            }
        });
        
        // Auto format price
        document.querySelector('input[name="price"]').addEventListener('blur', function(e) {
            const value = parseFloat(e.target.value);
            if (!isNaN(value)) {
                e.target.value = Math.round(value);
            }
        });
        
        // Auto save draft (optional)
        let draftTimer;
        const form = document.querySelector('form');
        
        form.addEventListener('input', function() {
            clearTimeout(draftTimer);
            draftTimer = setTimeout(() => {
                const formData = new FormData(form);
                const draft = {};
                for (let [key, value] of formData.entries()) {
                    draft[key] = value;
                }
                localStorage.setItem('product_draft', JSON.stringify(draft));
                console.log('Draft disimpan');
            }, 1000);
        });
        
        // Load draft on page load
        window.addEventListener('load', function() {
            const draft = localStorage.getItem('product_draft');
            if (draft) {
                const draftData = JSON.parse(draft);
                for (const [key, value] of Object.entries(draftData)) {
                    const element = form.querySelector(`[name="${key}"]`);
                    if (element) {
                        element.value = value;
                    }
                }
            }
        });
        
        // Clear draft on successful submit
        form.addEventListener('submit', function() {
            localStorage.removeItem('product_draft');
        });
    </script>
</body>
</html>