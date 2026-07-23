<?php
// vans.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Restricted to Admin and Manager
require_role(['Admin', 'Manager']);

$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_van'])) {
        $plate_number = trim($_POST['plate_number']);
        $driver_id = !empty($_POST['driver_id']) ? (int)$_POST['driver_id'] : null;
        $status = $_POST['status'];
        $id = $_POST['van_id'] ?? null;

        if (!empty($plate_number)) {
            try {
                if ($id) {
                    $stmt = $pdo->prepare("UPDATE vans SET plate_number=?, driver_id=?, status=? WHERE id=?");
                    $stmt->execute([$plate_number, $driver_id, $status, $id]);
                    log_action($pdo, $_SESSION['user_id'], 'Update Van', "Updated Van ID: $id");
                    $_SESSION['success'] = "Van updated successfully.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO vans (plate_number, driver_id, status) VALUES (?, ?, ?)");
                    $stmt->execute([$plate_number, $driver_id, $status]);
                    log_action($pdo, $_SESSION['user_id'], 'Add Van', "Added Van: $plate_number");
                    $_SESSION['success'] = "Van added successfully.";
                }
                header("Location: vans.php");
                exit();
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error saving van. Plate number must be unique.";
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Van Management</h2>
        <?php if ($action == 'list'): ?>
            <a href="vans.php?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Register New Van</a>
        <?php else: ?>
            <a href="vans.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
        <?php endif; ?>
    </div>

    <?php if ($action == 'add' || $action == 'edit'): 
        $van = ['id' => '', 'plate_number' => '', 'driver_id' => '', 'status' => 'Active'];
        if ($action == 'edit' && isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM vans WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $van = $stmt->fetch() ?: $van;
        }
    ?>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="vans.php">
                    <input type="hidden" name="van_id" value="<?php echo $van['id']; ?>">
                    <div class="mb-3">
                        <label class="form-label">Plate Number</label>
                        <input type="text" name="plate_number" class="form-control" value="<?php echo htmlspecialchars($van['plate_number']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Assign Driver</label>
                        <select name="driver_id" class="form-select">
                            <option value="">-- No Driver Assigned --</option>
                            <?php
                            $drivers = $pdo->query("SELECT id, full_name FROM users WHERE role = 'Driver'");
                            while ($d = $drivers->fetch()) {
                                $selected = ($d['id'] == $van['driver_id']) ? 'selected' : '';
                                echo "<option value='{$d['id']}' $selected>{$d['full_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Active" <?php echo $van['status']=='Active'?'selected':''; ?>>Active</option>
                            <option value="Maintenance" <?php echo $van['status']=='Maintenance'?'selected':''; ?>>Maintenance</option>
                            <option value="Inactive" <?php echo $van['status']=='Inactive'?'selected':''; ?>>Inactive</option>
                        </select>
                    </div>
                    <button type="submit" name="save_van" class="btn btn-success">Save Van</button>
                </form>
            </div>
        </div>

    <?php elseif ($action == 'view' && isset($_GET['id'])): 
        $van_id = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT v.*, u.full_name as driver_name FROM vans v LEFT JOIN users u ON v.driver_id = u.id WHERE v.id = ?");
        $stmt->execute([$van_id]);
        $van_info = $stmt->fetch();
    ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5>Van Details: <?php echo htmlspecialchars($van_info['plate_number']); ?></h5>
                <p>Driver: <?php echo $van_info['driver_name'] ?? 'Unassigned'; ?> | Status: <?php echo $van_info['status']; ?></p>
            </div>
        </div>

        <h4>Current Van Inventory</h4>
        <div class="card">
            <div class="card-body">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th>Product Name</th>
                            <th>SKU</th>
                            <th>Quantity in Van</th>
                            <th>Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $inv_stmt = $pdo->prepare("
                            SELECT vi.quantity, vi.last_updated, p.name, p.sku 
                            FROM van_inventory vi 
                            JOIN products p ON vi.product_id = p.id 
                            WHERE vi.van_id = ? AND vi.quantity > 0
                        ");
                        $inv_stmt->execute([$van_id]);
                        if($inv_stmt->rowCount() > 0):
                            while ($item = $inv_stmt->fetch()):
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo htmlspecialchars($item['sku']); ?></td>
                            <td><strong><?php echo $item['quantity']; ?></strong></td>
                            <td><?php echo $item['last_updated']; ?></td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="4" class="text-center">No inventory found for this van.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: ?>
        <!-- List Vans -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Plate Number</th>
                                <th>Driver</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT v.*, u.full_name as driver_name FROM vans v LEFT JOIN users u ON v.driver_id = u.id ORDER BY v.id DESC");
                            while ($row = $stmt->fetch()):
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['plate_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['driver_name'] ?? 'Unassigned'); ?></td>
                                <td>
                                    <?php if($row['status'] == 'Active') echo '<span class="badge bg-success">Active</span>'; ?>
                                    <?php if($row['status'] == 'Maintenance') echo '<span class="badge bg-warning text-dark">Maintenance</span>'; ?>
                                    <?php if($row['status'] == 'Inactive') echo '<span class="badge bg-danger">Inactive</span>'; ?>
                                </td>
                                <td>
                                    <a href="vans.php?action=view&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info text-white"><i class="fas fa-eye"></i> View Stock</a>
                                    <a href="vans.php?action=edit&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
