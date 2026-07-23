<?php
// audit_logs.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Restricted strictly to Admin
require_role(['Admin']);
require_once 'includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>System Audit Logs</h2>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover table-sm">
                    <thead class="table-dark">
                        <tr>
                            <th>Log ID</th>
                            <th>Date / Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Fetch the last 200 logs
                        $stmt = $pdo->query("
                            SELECT a.*, u.username 
                            FROM audit_logs a 
                            LEFT JOIN users u ON a.user_id = u.id 
                            ORDER BY a.id DESC LIMIT 200
                        ");
                        while ($row = $stmt->fetch()):
                        ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo $row['created_at']; ?></td>
                            <td><?php echo htmlspecialchars($row['username'] ?? 'System'); ?></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['action']); ?></span></td>
                            <td><?php echo htmlspecialchars($row['details']); ?></td>
                            <td><?php echo htmlspecialchars($row['ip_address']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-muted mt-2">Showing the last 200 audit events.</p>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
