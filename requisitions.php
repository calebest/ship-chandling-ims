<?php
// requisitions.php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_login();

$action = $_GET['action'] ?? 'list';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['create_requisition']) && $_SESSION['role'] === 'Driver') {
        $van_id = (int)$_POST['van_id'];
        $product_ids = $_POST['product_id']; // Array
        $quantities = $_POST['quantity'];   // Array

        if ($van_id > 0 && !empty($product_ids)) {
            try {
                $pdo->beginTransaction();
                
                // Create Requisition Record
                $stmt = $pdo->prepare("INSERT INTO requisitions (van_id, requested_by, status) VALUES (?, ?, 'Pending')");
                $stmt->execute([$van_id, $_SESSION['user_id']]);
                $requisition_id = $pdo->lastInsertId();

                // Insert Items
                $item_stmt = $pdo->prepare("INSERT INTO requisition_items (requisition_id, product_id, quantity) VALUES (?, ?, ?)");
                foreach ($product_ids as $index => $pid) {
                    $qty = (int)$quantities[$index];
                    if ($pid > 0 && $qty > 0) {
                        $item_stmt->execute([$requisition_id, $pid, $qty]);
                    }
                }
                
                $pdo->commit();
                log_action($pdo, $_SESSION['user_id'], 'Create Requisition', "Created requisition #$requisition_id");
                $_SESSION['success'] = "Requisition submitted successfully. Awaiting approval.";
                header("Location: requisitions.php");
                exit();
            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['error'] = "Failed to submit requisition.";
            }
        }
    } elseif (isset($_POST['process_requisition']) && in_array($_SESSION['role'], ['Admin', 'Manager', 'Warehouse_Staff'])) {
        $req_id = (int)$_POST['requisition_id'];
        $decision = $_POST['decision']; // 'Approved' or 'Rejected'

        try {
            $pdo->beginTransaction();

            // Check current status
            $stmt = $pdo->prepare("SELECT status, van_id FROM requisitions WHERE id = ? FOR UPDATE");
            $stmt->execute([$req_id]);
            $req = $stmt->fetch();

            if ($req && $req['status'] === 'Pending') {
                if ($decision === 'Approved') {
                    // Fetch items
                    $items_stmt = $pdo->prepare("SELECT product_id, quantity FROM requisition_items WHERE requisition_id = ?");
                    $items_stmt->execute([$req_id]);
                    $items = $items_stmt->fetchAll();

                    foreach ($items as $item) {
                        $pid = $item['product_id'];
                        $qty = $item['quantity'];

                        // Check warehouse stock
                        $chk_stmt = $pdo->prepare("SELECT warehouse_qty FROM products WHERE id = ? FOR UPDATE");
                        $chk_stmt->execute([$pid]);
                        $product = $chk_stmt->fetch();

                        if ($product['warehouse_qty'] < $qty) {
                            throw new Exception("Insufficient stock for product ID $pid.");
                        }

                        // Deduct from warehouse
                        $pdo->prepare("UPDATE products SET warehouse_qty = warehouse_qty - ? WHERE id = ?")->execute([$qty, $pid]);

                        // Add to Van Inventory (Insert or Update via ON DUPLICATE KEY UPDATE)
                        $van_inv = $pdo->prepare("INSERT INTO van_inventory (van_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + ?");
                        $van_inv->execute([$req['van_id'], $pid, $qty, $qty]);
                    }
                }

                // Update Requisition Status
                $pdo->prepare("UPDATE requisitions SET status = ?, response_date = NOW() WHERE id = ?")->execute([$decision, $req_id]);
                
                $pdo->commit();
                log_action($pdo, $_SESSION['user_id'], 'Process Requisition', "$decision requisition #$req_id");
                $_SESSION['success'] = "Requisition has been $decision.";
            } else {
                $pdo->rollBack();
                $_SESSION['error'] = "Requisition already processed or not found.";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = $e->getMessage();
        }
        header("Location: requisitions.php");
        exit();
    }
}

require_once 'includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Stock Requisitions</h2>
        <?php if ($action == 'list' && $_SESSION['role'] === 'Driver'): ?>
            <a href="requisitions.php?action=create" class="btn btn-primary"><i class="fas fa-plus"></i> New Requisition</a>
        <?php elseif ($action != 'list'): ?>
            <a href="requisitions.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
        <?php endif; ?>
    </div>

    <?php if ($action == 'create' && $_SESSION['role'] === 'Driver'): ?>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="requisitions.php">
                    <div class="mb-3">
                        <label class="form-label">Select Your Van</label>
                        <select name="van_id" class="form-select" required>
                            <option value="">-- Select --</option>
                            <?php
                            $vans = $pdo->prepare("SELECT id, plate_number FROM vans WHERE driver_id = ? AND status = 'Active'");
                            $vans->execute([$_SESSION['user_id']]);
                            while ($v = $vans->fetch()) {
                                echo "<option value='{$v['id']}'>{$v['plate_number']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <h5 class="mt-4">Requested Items</h5>
                    <div id="items-container">
                        <div class="row mb-2 item-row">
                            <div class="col-md-8">
                                <select name="product_id[]" class="form-select" required>
                                    <option value="">Select Product...</option>
                                    <?php
                                    $prods = $pdo->query("SELECT id, name, sku, warehouse_qty FROM products ORDER BY name ASC");
                                    $product_options = "";
                                    while ($p = $prods->fetch()) {
                                        $product_options .= "<option value='{$p['id']}'>{$p['name']} ({$p['sku']}) - In Stock: {$p['warehouse_qty']}</option>";
                                    }
                                    echo $product_options;
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="number" name="quantity[]" class="form-control" placeholder="Quantity" min="1" required>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-sm btn-info text-white mb-3" onclick="addItemRow()">+ Add Another Product</button>
                    <br>
                    <button type="submit" name="create_requisition" class="btn btn-success">Submit Requisition</button>
                </form>
            </div>
        </div>
        <script>
            function addItemRow() {
                const container = document.getElementById('items-container');
                const row = document.createElement('div');
                row.className = 'row mb-2 item-row';
                row.innerHTML = `
                    <div class="col-md-8">
                        <select name="product_id[]" class="form-select" required>
                            <option value="">Select Product...</option>
                            <?php echo $product_options; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="number" name="quantity[]" class="form-control" placeholder="Quantity" min="1" required>
                    </div>
                `;
                container.appendChild(row);
            }
        </script>

    <?php elseif ($action == 'view' && isset($_GET['id'])): 
        $req_id = (int)$_GET['id'];
        $stmt = $pdo->prepare("
            SELECT r.*, v.plate_number, u.full_name as driver_name 
            FROM requisitions r 
            JOIN vans v ON r.van_id = v.id 
            JOIN users u ON r.requested_by = u.id 
            WHERE r.id = ?
        ");
        $stmt->execute([$req_id]);
        $req = $stmt->fetch();
        
        // Prevent unauthorized driver access
        if ($_SESSION['role'] === 'Driver' && $req['requested_by'] != $_SESSION['user_id']) {
            echo "<div class='alert alert-danger'>Access Denied.</div></div>";
            require_once 'includes/footer.php';
            exit;
        }
    ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5>Requisition #<?php echo $req['id']; ?> Details</h5>
                <p><strong>Van:</strong> <?php echo htmlspecialchars($req['plate_number']); ?><br>
                   <strong>Driver:</strong> <?php echo htmlspecialchars($req['driver_name']); ?><br>
                   <strong>Status:</strong> 
                   <?php 
                        if ($req['status'] == 'Approved') echo '<span class="badge bg-success">Approved</span>';
                        elseif ($req['status'] == 'Rejected') echo '<span class="badge bg-danger">Rejected</span>';
                        else echo '<span class="badge bg-warning text-dark">Pending</span>';
                   ?>
                   <br>
                   <strong>Requested On:</strong> <?php echo $req['request_date']; ?>
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Quantity Requested</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $items_stmt = $pdo->prepare("SELECT ri.quantity, p.name, p.sku FROM requisition_items ri JOIN products p ON ri.product_id = p.id WHERE ri.requisition_id = ?");
                        $items_stmt->execute([$req_id]);
                        while ($item = $items_stmt->fetch()):
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo htmlspecialchars($item['sku']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <?php if ($req['status'] === 'Pending' && in_array($_SESSION['role'], ['Admin', 'Manager', 'Warehouse_Staff'])): ?>
                    <hr>
                    <form method="POST" action="requisitions.php" class="d-flex">
                        <input type="hidden" name="requisition_id" value="<?php echo $req['id']; ?>">
                        <button type="submit" name="process_requisition" class="btn btn-success me-2" onclick="document.getElementById('decision_input').value='Approved'; return confirm('Approve this request? Stock will be deducted immediately.');">Approve Transfer</button>
                        <button type="submit" name="process_requisition" class="btn btn-danger" onclick="document.getElementById('decision_input').value='Rejected'; return confirm('Reject this request?');">Reject Request</button>
                        <input type="hidden" name="decision" id="decision_input" value="">
                    </form>
                <?php endif; ?>
            </div>
        </div>

    <?php else: ?>
        <!-- List Requisitions -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Req ID</th>
                                <th>Van Plate</th>
                                <th>Driver</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT r.*, v.plate_number, u.full_name as driver_name 
                                      FROM requisitions r 
                                      JOIN vans v ON r.van_id = v.id 
                                      JOIN users u ON r.requested_by = u.id ";
                            
                            // Drivers only see their own requests
                            if ($_SESSION['role'] === 'Driver') {
                                $query .= "WHERE r.requested_by = " . (int)$_SESSION['user_id'] . " ";
                            }
                            
                            $query .= "ORDER BY r.id DESC";
                            $stmt = $pdo->query($query);
                            
                            while ($row = $stmt->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['plate_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['driver_name']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($row['request_date'])); ?></td>
                                <td>
                                    <?php if($row['status'] == 'Approved') echo '<span class="badge bg-success">Approved</span>'; ?>
                                    <?php if($row['status'] == 'Pending') echo '<span class="badge bg-warning text-dark">Pending</span>'; ?>
                                    <?php if($row['status'] == 'Rejected') echo '<span class="badge bg-danger">Rejected</span>'; ?>
                                </td>
                                <td>
                                    <a href="requisitions.php?action=view&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info text-white">View Details</a>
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
