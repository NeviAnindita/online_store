<?php
// admin/products_export.php
session_start();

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

function formatRupiah($number) {
    if (empty($number) || !is_numeric($number)) $number = 0;
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    $_SESSION['flash_message'] = "Anda harus login terlebih dahulu!";
    $_SESSION['flash_type'] = 'danger';
    header('Location: login.php');
    exit();
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$stock_filter = $_GET['stock'] ?? '';
$export_type = $_GET['type'] ?? 'excel'; // excel, csv, html

// Build query
$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (name LIKE ? OR description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($category) && $category != 'all') {
    $where .= " AND category = ?";
    $params[] = $category;
}

if (!empty($stock_filter)) {
    if ($stock_filter == 'low') {
        $where .= " AND stock < 10 AND stock > 0";
    } elseif ($stock_filter == 'out') {
        $where .= " AND stock = 0";
    } elseif ($stock_filter == 'in') {
        $where .= " AND stock >= 10";
    }
}

// Get all products based on filter
$sql = "SELECT * FROM products $where ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}
$products = $stmt->fetchAll();

// If no products found
if (empty($products)) {
    $_SESSION['flash_message'] = "Tidak ada data produk untuk diexport!";
    $_SESSION['flash_type'] = 'warning';
    header('Location: products.php');
    exit();
}

// Generate filename
$timestamp = date('Ymd_His');
$filename = "data_produk_{$timestamp}";

// Export based on type
switch ($export_type) {
    case 'csv':
        exportCSV($products, $filename);
        break;
    case 'html':
        exportHTML($products, $filename);
        break;
    case 'excel':
    default:
        exportExcel($products, $filename);
        break;
}

// Function to export to Excel (XLS)
function exportExcel($products, $filename) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    header('Cache-Control: max-age=0');
    
    // Start HTML output
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Export Data Produk</title>
        <style>
            body { font-family: Arial, sans-serif; }
            table { width: 100%; border-collapse: collapse; }
            th { background-color: #4361ee; color: white; padding: 10px; text-align: left; font-weight: bold; }
            td { padding: 8px; border: 1px solid #ddd; }
            .header { text-align: center; margin-bottom: 20px; }
            .footer { margin-top: 30px; font-size: 12px; color: #666; }
            .summary { background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0; }
            .stock-good { color: #16a34a; }
            .stock-low { color: #ca8a04; }
            .stock-out { color: #dc2626; }
        </style>
    </head>
    <body>';
    
    // Header section
    echo '<div class="header">
        <h2>DATA PRODUK TOKO ONLINE</h2>
        <p>Tanggal Export: ' . date('d F Y H:i:s') . '</p>
        <p>Total Produk: ' . count($products) . '</p>
    </div>';
    
    // Summary statistics
    $in_stock = 0;
    $low_stock = 0;
    $out_stock = 0;
    $total_value = 0;
    
    foreach ($products as $product) {
        if ($product['stock'] == 0) {
            $out_stock++;
        } elseif ($product['stock'] < 10) {
            $low_stock++;
        } else {
            $in_stock++;
        }
        $total_value += $product['price'] * $product['stock'];
    }
    
    echo '<div class="summary">
        <h4>STATISTIK PRODUK</h4>
        <table>
            <tr>
                <td><strong>Stok Tersedia (≥10):</strong></td>
                <td>' . $in_stock . ' produk</td>
                <td><strong>Stok Menipis (<10):</strong></td>
                <td>' . $low_stock . ' produk</td>
            </tr>
            <tr>
                <td><strong>Stok Habis:</strong></td>
                <td>' . $out_stock . ' produk</td>
                <td><strong>Nilai Total Stok:</strong></td>
                <td>' . formatRupiah($total_value) . '</td>
            </tr>
        </table>
    </div>';
    
    // Main data table
    echo '<table border="1">
        <thead>
            <tr>
                <th>No</th>
                <th>ID</th>
                <th>Nama Produk</th>
                <th>Deskripsi</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Status Stok</th>
                <th>Kategori</th>
                <th>Tanggal Ditambahkan</th>
            </tr>
        </thead>
        <tbody>';
    
    $counter = 1;
    foreach ($products as $product) {
        $stock_status = 'Tersedia';
        $stock_class = 'stock-good';
        
        if ($product['stock'] == 0) {
            $stock_status = 'Habis';
            $stock_class = 'stock-out';
        } elseif ($product['stock'] < 10) {
            $stock_status = 'Menipis';
            $stock_class = 'stock-low';
        }
        
        echo '<tr>
            <td>' . $counter . '</td>
            <td>' . $product['id'] . '</td>
            <td>' . htmlspecialchars($product['name']) . '</td>
            <td>' . htmlspecialchars(substr($product['description'], 0, 100)) . '...</td>
            <td>' . formatRupiah($product['price']) . '</td>
            <td>' . $product['stock'] . '</td>
            <td class="' . $stock_class . '"><strong>' . $stock_status . '</strong></td>
            <td>' . htmlspecialchars($product['category'] ?? '-') . '</td>
            <td>' . date('d/m/Y H:i', strtotime($product['created_at'])) . '</td>
        </tr>';
        
        $counter++;
    }
    
    echo '</tbody>
    </table>';
    
    // Footer
    echo '<div class="footer">
        <hr>
        <p><strong>Catatan:</strong></p>
        <ul>
            <li>Data ini bersifat rahasia dan hanya untuk keperluan internal</li>
            <li>Stok Tersedia: ≥10 unit, Stok Menipis: 1-9 unit, Stok Habis: 0 unit</li>
            <li>Export dilakukan pada: ' . date('d F Y H:i:s') . '</li>
            <li>Total nilai stok dihitung berdasarkan harga beli × jumlah stok</li>
        </ul>
        <p>© ' . date('Y') . ' Toko Online - Admin Panel</p>
    </div>';
    
    echo '</body></html>';
    exit();
}

// Function to export to CSV
function exportCSV($products, $filename) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    header('Cache-Control: max-age=0');
    
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Header row
    $headers = [
        'No',
        'ID',
        'Nama Produk',
        'Deskripsi',
        'Harga',
        'Stok',
        'Status Stok',
        'Kategori',
        'Tanggal Ditambahkan'
    ];
    
    fputcsv($output, $headers);
    
    // Data rows
    $counter = 1;
    foreach ($products as $product) {
        $stock_status = 'Tersedia';
        
        if ($product['stock'] == 0) {
            $stock_status = 'Habis';
        } elseif ($product['stock'] < 10) {
            $stock_status = 'Menipis';
        }
        
        $row = [
            $counter,
            $product['id'],
            $product['name'],
            $product['description'],
            'Rp ' . number_format($product['price'], 0, ',', '.'),
            $product['stock'],
            $stock_status,
            $product['category'] ?? '-',
            date('d/m/Y H:i', strtotime($product['created_at']))
        ];
        
        fputcsv($output, $row);
        $counter++;
    }
    
    // Summary rows
    fputcsv($output, []); // Empty row
    
    $in_stock = 0;
    $low_stock = 0;
    $out_stock = 0;
    $total_value = 0;
    
    foreach ($products as $product) {
        if ($product['stock'] == 0) {
            $out_stock++;
        } elseif ($product['stock'] < 10) {
            $low_stock++;
        } else {
            $in_stock++;
        }
        $total_value += $product['price'] * $product['stock'];
    }
    
    fputcsv($output, ['STATISTIK PRODUK']);
    fputcsv($output, ['Total Produk:', count($products)]);
    fputcsv($output, ['Stok Tersedia (≥10):', $in_stock]);
    fputcsv($output, ['Stok Menipis (<10):', $low_stock]);
    fputcsv($output, ['Stok Habis:', $out_stock]);
    fputcsv($output, ['Nilai Total Stok:', 'Rp ' . number_format($total_value, 0, ',', '.')]);
    fputcsv($output, ['Tanggal Export:', date('d/m/Y H:i:s')]);
    
    fclose($output);
    exit();
}

// Function to export to HTML
function exportHTML($products, $filename) {
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="' . $filename . '.html"');
    
    echo '<!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Export Data Produk</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
                line-height: 1.6;
                color: #333;
                background-color: #fff;
                padding: 20px;
            }
            
            .container {
                max-width: 1200px;
                margin: 0 auto;
            }
            
            .header {
                text-align: center;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 3px solid #4361ee;
            }
            
            .header h1 {
                color: #4361ee;
                margin-bottom: 10px;
                font-size: 28px;
            }
            
            .header p {
                color: #666;
            }
            
            .summary-cards {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }
            
            .summary-card {
                background: #f8f9fa;
                border-radius: 10px;
                padding: 20px;
                text-align: center;
                box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            }
            
            .summary-card h3 {
                color: #4361ee;
                margin-bottom: 10px;
                font-size: 16px;
            }
            
            .summary-card .value {
                font-size: 24px;
                font-weight: bold;
                color: #333;
            }
            
            .summary-card.good .value { color: #16a34a; }
            .summary-card.warning .value { color: #ca8a04; }
            .summary-card.danger .value { color: #dc2626; }
            .summary-card.info .value { color: #4361ee; }
            
            .products-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 30px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            }
            
            .products-table th {
                background: linear-gradient(135deg, #4361ee, #3a56d4);
                color: white;
                padding: 12px 15px;
                text-align: left;
                font-weight: 600;
                border: none;
            }
            
            .products-table td {
                padding: 10px 15px;
                border-bottom: 1px solid #e9ecef;
            }
            
            .products-table tr:hover {
                background-color: rgba(67, 97, 238, 0.05);
            }
            
            .products-table tr:nth-child(even) {
                background-color: #f8f9fa;
            }
            
            .stock-badge {
                display: inline-block;
                padding: 4px 12px;
                border-radius: 20px;
                font-size: 12px;
                font-weight: 600;
            }
            
            .stock-good {
                background: #dcfce7;
                color: #16a34a;
            }
            
            .stock-low {
                background: #fef3c7;
                color: #ca8a04;
            }
            
            .stock-out {
                background: #fee2e2;
                color: #dc2626;
            }
            
            .price {
                font-weight: bold;
                color: #4361ee;
            }
            
            .footer {
                margin-top: 40px;
                padding-top: 20px;
                border-top: 2px solid #e9ecef;
                text-align: center;
                color: #666;
                font-size: 14px;
            }
            
            .footer p {
                margin-bottom: 5px;
            }
            
            @media print {
                body {
                    padding: 0;
                }
                
                .summary-cards {
                    grid-template-columns: repeat(4, 1fr);
                }
                
                .products-table {
                    box-shadow: none;
                    border: 1px solid #ddd;
                }
            }
        </style>
    </head>
    <body>
        <div class="container">';
    
    // Header
    echo '<div class="header">
        <h1>📦 DATA PRODUK TOKO ONLINE</h1>
        <p>Export dilakukan pada: ' . date('d F Y H:i:s') . '</p>
        <p>Total Produk: <strong>' . count($products) . '</strong> item</p>
    </div>';
    
    // Calculate statistics
    $in_stock = 0;
    $low_stock = 0;
    $out_stock = 0;
    $total_value = 0;
    $categories = [];
    
    foreach ($products as $product) {
        if ($product['stock'] == 0) {
            $out_stock++;
        } elseif ($product['stock'] < 10) {
            $low_stock++;
        } else {
            $in_stock++;
        }
        
        $total_value += $product['price'] * $product['stock'];
        
        // Count categories
        $cat = $product['category'] ?? 'Uncategorized';
        if (!isset($categories[$cat])) {
            $categories[$cat] = 0;
        }
        $categories[$cat]++;
    }
    
    $category_count = count($categories);
    
    // Summary cards
    echo '<div class="summary-cards">
        <div class="summary-card good">
            <h3>🟢 Stok Tersedia</h3>
            <div class="value">' . $in_stock . '</div>
            <p>Produk (≥10 unit)</p>
        </div>
        
        <div class="summary-card warning">
            <h3>🟡 Stok Menipis</h3>
            <div class="value">' . $low_stock . '</div>
            <p>Produk (1-9 unit)</p>
        </div>
        
        <div class="summary-card danger">
            <h3>🔴 Stok Habis</h3>
            <div class="value">' . $out_stock . '</div>
            <p>Produk (0 unit)</p>
        </div>
        
        <div class="summary-card info">
            <h3>💰 Nilai Stok</h3>
            <div class="value">' . formatRupiah($total_value) . '</div>
            <p>Total nilai inventaris</p>
        </div>
    </div>';
    
    // Category distribution
    if ($category_count > 0) {
        echo '<div style="margin-bottom: 30px;">
            <h3 style="color: #4361ee; margin-bottom: 15px;">📊 Distribusi Kategori</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">';
        
        foreach ($categories as $cat_name => $cat_count) {
            $percentage = round(($cat_count / count($products)) * 100, 1);
            echo '<div style="background: #f8f9fa; padding: 10px; border-radius: 5px; border-left: 4px solid #4361ee;">
                <div style="display: flex; justify-content: space-between;">
                    <span><strong>' . htmlspecialchars($cat_name) . '</strong></span>
                    <span>' . $cat_count . ' (' . $percentage . '%)</span>
                </div>
                <div style="height: 8px; background: #e9ecef; border-radius: 4px; margin-top: 5px; overflow: hidden;">
                    <div style="width: ' . $percentage . '%; height: 100%; background: #4361ee;"></div>
                </div>
            </div>';
        }
        
        echo '</div></div>';
    }
    
    // Products table
    echo '<h3 style="color: #4361ee; margin-bottom: 15px;">📋 Daftar Produk</h3>
    <table class="products-table">
        <thead>
            <tr>
                <th>No</th>
                <th>ID</th>
                <th>Nama Produk</th>
                <th>Deskripsi</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Status</th>
                <th>Kategori</th>
                <th>Tanggal</th>
            </tr>
        </thead>
        <tbody>';
    
    $counter = 1;
    foreach ($products as $product) {
        $stock_status = 'Tersedia';
        $stock_class = 'stock-good';
        $stock_icon = '🟢';
        
        if ($product['stock'] == 0) {
            $stock_status = 'Habis';
            $stock_class = 'stock-out';
            $stock_icon = '🔴';
        } elseif ($product['stock'] < 10) {
            $stock_status = 'Menipis';
            $stock_class = 'stock-low';
            $stock_icon = '🟡';
        }
        
        echo '<tr>
            <td>' . $counter . '</td>
            <td><code>' . $product['id'] . '</code></td>
            <td><strong>' . htmlspecialchars($product['name']) . '</strong></td>
            <td>' . htmlspecialchars(substr($product['description'], 0, 80)) . 
                (strlen($product['description']) > 80 ? '...' : '') . '</td>
            <td class="price">' . formatRupiah($product['price']) . '</td>
            <td><strong>' . $product['stock'] . '</strong> unit</td>
            <td><span class="stock-badge ' . $stock_class . '">' . $stock_icon . ' ' . $stock_status . '</span></td>
            <td>' . htmlspecialchars($product['category'] ?? '-') . '</td>
            <td>' . date('d/m/Y', strtotime($product['created_at'])) . '</td>
        </tr>';
        
        $counter++;
    }
    
    echo '</tbody>
    </table>';
    
    // Footer
    echo '<div class="footer">
        <p><strong>Informasi Export:</strong></p>
        <p>• Dokumen ini berisi ' . count($products) . ' produk dari sistem inventory</p>
        <p>• Nilai total stok dihitung berdasarkan harga × jumlah stok</p>
        <p>• Status stok: 🟢 Tersedia (≥10), 🟡 Menipis (1-9), 🔴 Habis (0)</p>
        <p>• Export dilakukan oleh: ' . ($_SESSION['admin_name'] ?? 'Administrator') . '</p>
        <p>© ' . date('Y') . ' Toko Online - Admin Panel</p>
    </div>
    
    <script>
        // Print functionality
        document.addEventListener("keydown", function(e) {
            if (e.ctrlKey && e.key === "p") {
                e.preventDefault();
                window.print();
            }
        });
        
        // Add print button for non-print view
        if (!window.location.search.includes("print=true")) {
            document.write(\'<div style="text-align: center; margin-top: 20px;">
                <button onclick="window.print()" style="background: #4361ee; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: bold;">
                    🖨️ Cetak Dokumen
                </button>
                <button onclick="window.close()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; margin-left: 10px;">
                    ✕ Tutup
                </button>
            </div>\');
        }
    </script>
    
    </div>
    </body>
    </html>';
    
    exit();
}

// If execution reaches here, something went wrong
$_SESSION['flash_message'] = "Terjadi kesalahan saat mengexport data!";
$_SESSION['flash_type'] = 'danger';
header('Location: products.php');
exit();