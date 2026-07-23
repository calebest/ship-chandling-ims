<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - IMS</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8f9fa; }
        #sidebar { min-height: 100vh; background: #343a40; color: #fff; width: 250px; position: fixed; transition: all 0.3s; }
        #sidebar .nav-link { color: #cfd8dc; padding: 15px 20px; border-bottom: 1px solid #454d55; }
        #sidebar .nav-link:hover, #sidebar .nav-link.active { background: #495057; color: #fff; }
        #sidebar .nav-link i { margin-right: 10px; }
        #content { margin-left: 250px; padding: 20px; width: calc(100% - 250px); }
        .topbar { background: #fff; padding: 15px 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
    </style>
</head>
<body>

<div class="d-flex">
    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="p-4 text-center border-bottom border-secondary">
            <h5>IMS Portal</h5>
            <small class="text-muted"><?php echo htmlspecialchars($_SESSION['role']); ?></small>
        </div>
        <div class="nav flex-column">
            <a href="dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Dashboard</a>
            
            <?php if(in_array($_SESSION['role'], ['Admin', 'Manager', 'Warehouse_Staff'])): ?>
                <a href="inventory.php" class="nav-link <?php echo $current_page == 'inventory.php' ? 'active' : ''; ?>"><i class="fas fa-boxes"></i> Warehouse Stock</a>
            <?php endif; ?>

            <?php if(in_array($_SESSION['role'], ['Admin', 'Manager'])): ?>
                <a href="vans.php" class="nav-link <?php echo $current_page == 'vans.php' ? 'active' : ''; ?>"><i class="fas fa-truck"></i> Van Management</a>
            <?php endif; ?>

            <a href="requisitions.php" class="nav-link <?php echo $current_page == 'requisitions.php' ? 'active' : ''; ?>"><i class="fas fa-file-invoice"></i> Requisitions</a>

            <?php if($_SESSION['role'] === 'Driver'): ?>
                <a href="sales.php" class="nav-link <?php echo $current_page == 'sales.php' ? 'active' : ''; ?>"><i class="fas fa-shopping-cart"></i> Vessel Sales</a>
            <?php endif; ?>

            <?php if($_SESSION['role'] === 'Admin'): ?>
                <a href="users.php" class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Users</a>
                <a href="reports.php" class="nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Reports</a>
                <a href="audit_logs.php" class="nav-link <?php echo $current_page == 'audit_logs.php' ? 'active' : ''; ?>"><i class="fas fa-history"></i> Audit Logs</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Content Wrapper -->
    <div id="content">
        <!-- Topbar -->
        <div class="topbar rounded">
            <h4 class="m-0 text-dark">Ship Chandling IMS</h4>
            <div>
                <span class="me-3">Welcome, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong></span>
                <a href="logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
