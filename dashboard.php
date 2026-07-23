<?php
// dashboard.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Ensure user is logged in
require_login();

// Fetch summary data based on role
$total_users = 0;
$total_products = 0;
$pending_reqs = 0;

if ($_SESSION['role'] === 'Admin') {
    $stmt = $pdo->query("SELECT count(*) FROM users");
    $total_users = $stmt->fetchColumn();
}

$stmt = $pdo->query("SELECT count(*) FROM products");
$total_products = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT count(*) FROM requisitions WHERE status = 'Pending'");
$pending_reqs = $stmt->fetchColumn();

require_once 'includes/header.php';
?>

<div class="container-fluid">
    <h2 class="mb-4">Dashboard</h2>

    <div class="row">
        <?php if ($_SESSION['role'] === 'Admin'): ?>
            <div class="col-md-3 mb-4">
                <div class="card bg-primary text-white h-100">
                    <div class="card-body">
                        <h5 class="card-title">Total Users</h5>
                        <h2><?php echo $total_users; ?></h2>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="col-md-3 mb-4">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <h5 class="card-title">Total Products</h5>
                    <h2><?php echo $total_products; ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-4">
            <div class="card bg-warning text-dark h-100">
                <div class="card-body">
                    <h5 class="card-title">Pending Requisitions</h5>
                    <h2><?php echo $pending_reqs; ?></h2>
                </div>
            </div>
        </div>

        <?php if ($_SESSION['role'] === 'Driver'): ?>
            <!-- Driver specific stats could go here -->
            <div class="col-md-3 mb-4">
                <div class="card bg-info text-white h-100">
                    <div class="card-body">
                        <h5 class="card-title">My Van Status</h5>
                        <h2>Active</h2>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    Recent Activity
                </div>
                <div class="card-body">
                    <p class="text-muted">Welcome to the Real-Time Distributed Inventory Management System. Use the
                        sidebar to navigate to different modules.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>