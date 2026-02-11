<?php
// admin/orders_create.php - VERSI DIPERBAIKI
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = 'localhost';
$dbname = 'online_store';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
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

function formatRupiah($number) {
    if (empty($number) || !is_numeric($number)) $number = 0;
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    $_SESSION['redirect_url'] = 'orders_create.php';
    header('Location: login.php');
    exit();
}

// Set default admin info if not set
if (!isset($_SESSION['admin_name'])) {
    $_SESSION['admin_name'] = 'Administrator';
    $_SESSION['admin_email'] = 'admin@toko.com';
    $_SESSION['admin_role'] = 'admin';
    $_SESSION['admin_id'] = 1;
}

// Initialize variables
$error = '';
$success = '';
$customer_id = '';
$payment_method = 'transfer';
$shipping_address = '';
$order_items = [];

// Fetch customers for dropdown
try {
    $stmt = $pdo->query("SELECT id, fullname, email, phone FROM users WHERE role = 'customer' ORDER BY fullname");
    $customers = $stmt->fetchAll();
} catch(PDOException $e) {
    $customers = [];
    $error = "Gagal mengambil data pelanggan: " . $e->getMessage();
}

// Fetch products for order items
try {
    $stmt = $pdo->query("SELECT id, name, price, stock FROM products WHERE stock > 0 ORDER BY name");
    $products = $stmt->fetchAll();
} catch(PDOException $e) {
    $products = [];
    if (empty($error)) {
        $error = "Gagal mengambil data produk: " . $e->getMessage();
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_order'])) {
        $customer_id = $_POST['customer_id'] ?? '';
        $payment_method = $_POST['payment_method'] ?? 'transfer';
        $shipping_address = trim($_POST['shipping_address'] ?? '');
        
        // Get order items from form
        $product_ids = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $prices = $_POST['price'] ?? [];
        
        // Validate required fields
        if (empty($customer_id)) {
            $error = "Silakan pilih pelanggan";
        } elseif (empty($product_ids)) {
            $error = "Tambahkan minimal 1 produk ke order";
        } elseif (empty($shipping_address)) {
            $error = "Alamat pengiriman harus diisi";
        } else {
            try {
                // Start transaction
                $pdo->beginTransaction();
                
                // Generate order number
                $order_number = 'ORD-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                
                // Calculate total amount
                $total_amount = 0;
                $order_items_data = [];
                
                for ($i = 0; $i < count($product_ids); $i++) {
                    $product_id = intval($product_ids[$i]);
                    $quantity = intval($quantities[$i]);
                    $price = floatval($prices[$i]);
                    
                    if ($product_id > 0 && $quantity > 0 && $price > 0) {
                        // Check product stock
                        $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
                        $stmt->execute([$product_id]);
                        $product = $stmt->fetch();
                        
                        if ($product && $product['stock'] >= $quantity) {
                            $subtotal = $quantity * $price;
                            $total_amount += $subtotal;
                            
                            $order_items_data[] = [
                                'product_id' => $product_id,
                                'quantity' => $quantity,
                                'price' => $price,
                                'subtotal' => $subtotal
                            ];
                        } else {
                            throw new Exception("Stok produk tidak mencukupi untuk produk ID: $product_id");
                        }
                    }
                }
                
                if (empty($order_items_data)) {
                    throw new Exception("Tidak ada item yang valid untuk order");
                }
                
                // Insert order
                $stmt = $pdo->prepare("
                    INSERT INTO orders 
                    (user_id, order_number, total_amount, status, payment_method, shipping_address, order_date) 
                    VALUES (?, ?, ?, 'pending', ?, ?, NOW())
                ");
                
                $stmt->execute([
                    $customer_id,
                    $order_number,
                    $total_amount,
                    $payment_method,
                    $shipping_address
                ]);
                
                $order_id = $pdo->lastInsertId();
                
                // Insert order items
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, quantity, price) 
                    VALUES (?, ?, ?, ?)
                ");
                
                foreach ($order_items_data as $item) {
                    $stmt->execute([
                        $order_id,
                        $item['product_id'],
                        $item['quantity'],
                        $item['price']
                    ]);
                    
                    // Update product stock
                    $updateStmt = $pdo->prepare("
                        UPDATE products 
                        SET stock = stock - ? 
                        WHERE id = ?
                    ");
                    $updateStmt->execute([$item['quantity'], $item['product_id']]);
                }
                
                // Commit transaction
                $pdo->commit();
                
                $_SESSION['flash_message'] = "Order berhasil dibuat dengan nomor: $order_number";
                $_SESSION['flash_type'] = 'success';
                
                redirect("orders_detail.php?id=$order_id");
                
            } catch(Exception $e) {
                // Rollback only if transaction is active
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = "Gagal membuat order: " . $e->getMessage();
            }
        }
    }
    
    // Handle adding product to order (AJAX-like)
    if (isset($_POST['add_product'])) {
        $product_id = $_POST['add_product_id'] ?? '';
        $quantity = $_POST['add_quantity'] ?? 1;
        
        if ($product_id) {
            try {
                $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch();
                
                if ($product) {
                    $order_items[] = [
                        'id' => $product['id'],
                        'name' => $product['name'],
                        'price' => $product['price'],
                        'quantity' => $quantity,
                        'stock' => $product['stock']
                    ];
                }
            } catch(Exception $e) {
                // Ignore for now
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Order Baru - Admin Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a56d4;
            --success: #06d6a0;
            --warning: #ffd166;
            --danger: #ef476f;
            --dark: #2b2d42;
            --light: #f8f9fa;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .btn-admin {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
        }
        
        .btn-admin:hover {
            background: var(--secondary);
            color: white;
        }
        
        .table-items th {
            background: #f8f9fa;
            font-weight: 600;
        }
        
        .required::after {
            content: " *";
            color: var(--danger);
        }
    </style>
</head>
<body>
    <!-- Simple Header -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Admin Panel
            </a>
            <div class="d-flex align-items-center">
                <span class="me-3"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">Buat Order Baru</h2>
                <p class="text-muted">Tambahkan order baru untuk pelanggan</p>
            </div>
            <div>
                <a href="orders.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar Order
                </a>
            </div>
        </div>
        
        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Success Message -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="orderForm">
            <div class="row">
                <!-- Left Column: Customer & Shipping -->
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="bi bi-person"></i> Informasi Pelanggan</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label required">Pilih Pelanggan</label>
                                <select class="form-select" name="customer_id" required>
                                    <option value="">-- Pilih Pelanggan --</option>
                                    <?php foreach ($customers as $customer): ?>
                                        <option value="<?php echo $customer['id']; ?>" 
                                                <?php echo $customer_id == $customer['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($customer['fullname'] . ' - ' . $customer['email']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Alamat Pengiriman</label>
                                <textarea class="form-control" name="shipping_address" rows="4" 
                                          placeholder="Alamat lengkap pengiriman..." required><?php echo htmlspecialchars($shipping_address); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Metode Pembayaran</label>
                                <select class="form-select" name="payment_method" required>
                                    <option value="transfer" <?php echo $payment_method == 'transfer' ? 'selected' : ''; ?>>Transfer Bank</option>
                                    <option value="cod" <?php echo $payment_method == 'cod' ? 'selected' : ''; ?>>Cash on Delivery (COD)</option>
                                    <option value="ewallet" <?php echo $payment_method == 'ewallet' ? 'selected' : ''; ?>>E-Wallet</option>
                                    <option value="credit_card" <?php echo $payment_method == 'credit_card' ? 'selected' : ''; ?>>Kartu Kredit</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Add Product Form -->
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Tambah Produk</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Produk</label>
                                    <select class="form-select" id="productSelect">
                                        <option value="">-- Pilih Produk --</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>" 
                                                    data-price="<?php echo $product['price']; ?>"
                                                    data-stock="<?php echo $product['stock']; ?>">
                                                <?php echo htmlspecialchars($product['name'] . ' - Rp ' . number_format($product['price'], 0, ',', '.') . ' (Stok: ' . $product['stock'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Jumlah</label>
                                    <input type="number" class="form-control" id="quantityInput" min="1" value="1">
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="button" class="btn btn-admin w-100" onclick="addProduct()">
                                        <i class="bi bi-plus-lg"></i> Tambah
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Right Column: Order Items -->
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-cart"></i> Items Order</h5>
                            <span class="badge bg-primary" id="itemCount">0 items</span>
                        </div>
                        <div class="card-body">
                            <!-- Items will be added here dynamically -->
                            <div class="table-responsive">
                                <table class="table table-items" id="orderItemsTable">
                                    <thead>
                                        <tr>
                                            <th width="40%">Produk</th>
                                            <th width="15%">Harga</th>
                                            <th width="15%">Jumlah</th>
                                            <th width="20%">Subtotal</th>
                                            <th width="10%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="orderItemsBody">
                                        <!-- Items will be added here -->
                                    </tbody>
                                    <tfoot id="orderItemsFooter" style="display: none;">
                                        <tr>
                                            <td colspan="3" class="text-end fw-bold">Total:</td>
                                            <td class="fw-bold" id="totalAmount">Rp 0</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            
                            <div class="text-center py-4" id="emptyCartMessage">
                                <i class="bi bi-cart-x" style="font-size: 48px; color: #dee2e6;"></i>
                                <p class="text-muted mt-2">Belum ada produk ditambahkan</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="card">
                        <div class="card-body">
                            <div class="d-grid">
                                <button type="submit" name="create_order" class="btn btn-admin btn-lg">
                                    <i class="bi bi-check-circle"></i> Buat Order
                                </button>
                            </div>
                            <div class="text-center mt-3">
                                <small class="text-muted">
                                    <i class="bi bi-info-circle"></i> Pastikan semua data sudah benar sebelum membuat order.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let orderItems = [];
        let itemCounter = 0;
        
        function addProduct() {
            const productSelect = document.getElementById('productSelect');
            const quantityInput = document.getElementById('quantityInput');
            
            const productId = productSelect.value;
            const productName = productSelect.options[productSelect.selectedIndex].text.split(' - ')[0];
            const price = parseFloat(productSelect.options[productSelect.selectedIndex].dataset.price);
            const stock = parseInt(productSelect.options[productSelect.selectedIndex].dataset.stock);
            const quantity = parseInt(quantityInput.value);
            
            if (!productId) {
                alert('Pilih produk terlebih dahulu');
                return;
            }
            
            if (quantity < 1) {
                alert('Jumlah minimal 1');
                return;
            }
            
            if (quantity > stock) {
                alert(`Stok tidak mencukupi. Stok tersedia: ${stock}`);
                return;
            }
            
            // Check if product already exists
            const existingIndex = orderItems.findIndex(item => item.productId == productId);
            if (existingIndex >= 0) {
                // Update quantity
                orderItems[existingIndex].quantity += quantity;
                if (orderItems[existingIndex].quantity > stock) {
                    alert(`Total jumlah melebihi stok. Stok tersedia: ${stock}`);
                    orderItems[existingIndex].quantity -= quantity;
                    return;
                }
            } else {
                // Add new item
                orderItems.push({
                    id: ++itemCounter,
                    productId: productId,
                    productName: productName,
                    price: price,
                    quantity: quantity,
                    stock: stock
                });
            }
            
            updateOrderItemsTable();
            
            // Reset form
            productSelect.value = '';
            quantityInput.value = 1;
        }
        
        function removeProduct(itemId) {
            orderItems = orderItems.filter(item => item.id != itemId);
            updateOrderItemsTable();
        }
        
        function updateQuantity(itemId, newQuantity) {
            const item = orderItems.find(item => item.id == itemId);
            if (item && newQuantity > 0 && newQuantity <= item.stock) {
                item.quantity = newQuantity;
                updateOrderItemsTable();
            } else if (newQuantity > item.stock) {
                alert(`Stok tidak mencukupi. Stok tersedia: ${item.stock}`);
                document.querySelector(`input[name="quantity[${itemId}]"]`).value = item.quantity;
            }
        }
        
        function updateOrderItemsTable() {
            const tbody = document.getElementById('orderItemsBody');
            const tfoot = document.getElementById('orderItemsFooter');
            const emptyMessage = document.getElementById('emptyCartMessage');
            const itemCount = document.getElementById('itemCount');
            
            if (orderItems.length === 0) {
                tbody.innerHTML = '';
                tfoot.style.display = 'none';
                emptyMessage.style.display = 'block';
                itemCount.textContent = '0 items';
                return;
            }
            
            // Hide empty message
            emptyMessage.style.display = 'none';
            tfoot.style.display = '';
            itemCount.textContent = orderItems.length + ' items';
            
            // Build table rows
            let html = '';
            let totalAmount = 0;
            
            orderItems.forEach(item => {
                const subtotal = item.price * item.quantity;
                totalAmount += subtotal;
                
                html += `
                    <tr>
                        <td>
                            <input type="hidden" name="product_id[]" value="${item.productId}">
                            <input type="hidden" name="price[]" value="${item.price}">
                            ${item.productName}
                        </td>
                        <td>Rp ${item.price.toLocaleString('id-ID')}</td>
                        <td>
                            <input type="number" 
                                   class="form-control form-control-sm" 
                                   name="quantity[]" 
                                   value="${item.quantity}" 
                                   min="1" 
                                   max="${item.stock}"
                                   onchange="updateQuantity(${item.id}, this.value)"
                                   style="width: 70px;">
                        </td>
                        <td>Rp ${subtotal.toLocaleString('id-ID')}</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeProduct(${item.id})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            
            tbody.innerHTML = html;
            document.getElementById('totalAmount').textContent = 'Rp ' + totalAmount.toLocaleString('id-ID');
        }
        
        // Form validation
        document.getElementById('orderForm').addEventListener('submit', function(e) {
            if (orderItems.length === 0) {
                e.preventDefault();
                alert('Tambahkan minimal 1 produk ke order');
                return false;
            }
            
            const customerSelect = document.querySelector('select[name="customer_id"]');
            if (!customerSelect.value) {
                e.preventDefault();
                alert('Pilih pelanggan terlebih dahulu');
                return false;
            }
            
            const shippingAddress = document.querySelector('textarea[name="shipping_address"]');
            if (!shippingAddress.value.trim()) {
                e.preventDefault();
                alert('Alamat pengiriman harus diisi');
                return false;
            }
            
            // Check stock availability one more time
            let stockValid = true;
            orderItems.forEach(item => {
                if (item.quantity > item.stock) {
                    stockValid = false;
                    alert(`Stok tidak mencukupi untuk ${item.productName}. Stok tersedia: ${item.stock}`);
                }
            });
            
            if (!stockValid) {
                e.preventDefault();
                return false;
            }
            
            return true;
        });
        
        // Initialize
        updateOrderItemsTable();
    </script>
</body>
</html>