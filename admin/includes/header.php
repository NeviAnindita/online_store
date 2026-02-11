<?php
// admin/includes/header.php
// HAPUS session_start() dari sini karena sudah dipanggil di config.php

// Set default values untuk menghindari error
$pendingOrders = isset($pendingOrders) ? $pendingOrders : 0;
$lowStock = isset($lowStock) ? $lowStock : 0;
$outOfStock = isset($outOfStock) ? $outOfStock : 0;

if (!isset($title)) {
    $title = 'Admin Panel';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?> - Toko Baju Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a56d4;
            --sidebar-width: 250px;
            --danger: #ef476f;
            --dark: #2b2d42;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            color: #333;
            overflow-x: hidden;
        }
        
        /* Navbar Top */
        .navbar-admin {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 20px;
            position: sticky;
            top: 0;
            z-index: 1000;
            height: 70px;
        }
        
        .navbar-brand-admin {
            font-weight: 700;
            color: var(--primary);
            font-size: 20px;
            text-decoration: none;
        }
        
        .navbar-brand-admin:hover {
            color: var(--secondary);
        }
        
        .admin-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .admin-avatar {
            width: 40px;
            height: 40px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        /* Sidebar */
        .sidebar {
            background: white;
            height: calc(100vh - 70px);
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 70px;
            left: 0;
            width: var(--sidebar-width);
            z-index: 999;
            overflow-y: auto;
            transition: transform 0.3s;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .menu-item {
            padding: 0;
        }
        
        .menu-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #555;
            text-decoration: none;
            border-left: 3px solid transparent;
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .menu-link:hover, .menu-link.active {
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary);
            border-left-color: var(--primary);
        }
        
        .menu-icon {
            font-size: 16px;
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .menu-text {
            font-weight: 500;
            flex-grow: 1;
        }
        
        .menu-badge {
            background: var(--danger);
            color: white;
            font-size: 11px;
            min-width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            padding: 0 5px;
        }
        
        .menu-divider {
            height: 1px;
            background: #eee;
            margin: 8px 20px;
        }
        
        /* Main content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            min-height: calc(100vh - 70px);
            transition: margin-left 0.3s;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Top Navbar -->
    <nav class="navbar-admin">
        <div class="container-fluid d-flex justify-content-between align-items-center px-0">
            <div class="d-flex align-items-center">
                <button class="btn btn-link d-md-none me-2 menu-toggle p-0">
                    <i class="bi bi-list" style="font-size: 22px; color: var(--primary);"></i>
                </button>
                <a class="navbar-brand-admin" href="../dashboard.php">
                    <i class="bi bi-shop me-2"></i>
                    <span class="d-none d-sm-inline">TokoBaju.online</span>
                    <span class="d-inline d-sm-none">TB.online</span>
                </a>
            </div>
            
            <div class="admin-profile">
                <div class="admin-avatar">
                    <?php 
                    $adminName = $_SESSION['admin_name'] ?? 'A';
                    echo strtoupper(substr($adminName, 0, 1)); 
                    ?>
                </div>
                <div class="d-none d-md-block">
                    <div class="fw-bold small"><?php echo htmlspecialchars($adminName); ?></div>
                    <small class="text-muted" style="font-size: 11px;">Administrator</small>
                </div>
                <div class="dropdown ms-2">
                    <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-chevron-down"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="../dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Sidebar -->
    <aside class="sidebar d-none d-md-block">
        <ul class="sidebar-menu py-2">
            <li class="menu-item">
                <a href="../dashboard.php" class="menu-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
                    <span class="menu-icon"><i class="bi bi-speedometer2"></i></span>
                    <span class="menu-text">Dashboard</span>
                </a>
            </li>
            
            <li class="menu-divider"></li>
            
            <li class="menu-item">
                <a href="../orders/index.php" class="menu-link <?php echo strpos($_SERVER['PHP_SELF'], 'orders') !== false ? 'active' : ''; ?>">
                    <span class="menu-icon"><i class="bi bi-cart-check"></i></span>
                    <span class="menu-text">Orders</span>
                    <?php if ($pendingOrders > 0): ?>
                        <span class="menu-badge"><?php echo $pendingOrders; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="../products/index.php" class="menu-link <?php echo strpos($_SERVER['PHP_SELF'], 'products') !== false ? 'active' : ''; ?>">
                    <span class="menu-icon"><i class="bi bi-tshirt"></i></span>
                    <span class="menu-text">Products</span>
                    <?php if (($lowStock + $outOfStock) > 0): ?>
                        <span class="menu-badge"><?php echo $lowStock + $outOfStock; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <!-- Di admin/includes/header.php, tambahkan menu Reports: -->
<li class="menu-item">
    <a href="../reports.php" class="menu-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
        <span class="menu-icon"><i class="bi bi-graph-up"></i></span>
        <span class="menu-text">Reports</span>
    </a>
</li>
            
            <li class="menu-item">
                <a href="../customers/index.php" class="menu-link <?php echo strpos($_SERVER['PHP_SELF'], 'customers') !== false ? 'active' : ''; ?>">
                    <span class="menu-icon"><i class="bi bi-people"></i></span>
                    <span class="menu-text">Customers</span>
                </a>
            </li>
            
            <li class="menu-divider"></li>
            
            <li class="menu-item">
                <a href="../reports.php" class="menu-link">
                    <span class="menu-icon"><i class="bi bi-graph-up"></i></span>
                    <span class="menu-text">Reports</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="../settings.php" class="menu-link">
                    <span class="menu-icon"><i class="bi bi-gear"></i></span>
                    <span class="menu-text">Settings</span>
                </a>
            </li>
            
            <li class="menu-divider"></li>
            
            <li class="menu-item">
                <a href="../logout.php" class="menu-link text-danger">
                    <span class="menu-icon"><i class="bi bi-box-arrow-right"></i></span>
                    <span class="menu-text">Logout</span>
                </a>
            </li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">