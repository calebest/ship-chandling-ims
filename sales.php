<?php
// sales.php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_login();

$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['record_sale'])) {
    if ($_SESSION['role'] !== 'Driver') {
        $_SESSION['error'] = "Only Drivers can record direct vessel sales.";
        header("Location: sales.php");
        exit();
    }

    $van_id = (int)$_POST['van_id'];
    $vessel_name = trim($_POST['vessel_name']);
    $product_ids = $_POST['product_id'];
    $quantities = $_POST['quantity'];

    if ($van_id > 0 && !empty($vessel_name) && !empty($product_ids)) {
        try {
            $pdo->beginTransaction();

            // Create Sale Record
            $stmt = $pdo->prepare("INSERT INTO sales (van_id, vessel_name, recorded_by, total_amount) VALUES (?, ?, ?, 0)");
            $stmt->execute([$van_id, $vessel_name, $_SESSION['user_id']]);
            $sale_id = $pdo->lastInsertId();

            $total_amount = 0;
            $item_stmt = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");

            foreach ($product_ids as $index => $pid) {
                $qty = (int)$quantities[$index];
                if ($pid > 0 && $qty > 0) {
                    // Check van inventory
                    $inv_stmt = $pdo->prepare("SELECT quantity FROM van_inventory WHERE van_id = ? AND product_id = ? FOR UPDATE");
                    $inv_stmt->execute([$van_id, $pid]);
                    $van_inv = $inv_stmt->fetch();

                    if (!$van_inv || $van_inv['quantity'] < $qty) {
                        throw new Exception("Insufficient stock in van for product ID $pid.");
                    }

                    // Get Product Price
                    $prod_stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
                    $prod_stmt->execute([$pid]);
                    $price = $prod_stmt->fetchColumn();
                    $subtotal = $price * $qty;
                    $total_amount += $subtotal;

                    // Deduct from van inventory
                    $pdo->prepare("UPDATE van_inventory SET quantity = quantity - ? WHERE van_id = ? AND product_id = ?")->execute([$qty, $van_id, $pid]);

                    // Insert Sale Item
                    $item_stmt->execute([$sale_id, $pid, $qty, $price, $subtotal]);
                }
            }

            // Update Total Amount
            $pdo->prepare("UPDATE sales SET total_amount = ? WHERE id = ?")->execute([$total_amount, $sale_id]);

            $pdo->commit();
            log_action($pdo, $_SESSION['user_id'], 'Record Sale', "Recorded sale #$sale_id for vessel: $vessel_name");
            $_SESSION['success'] = "Sale recorded successfully!";
            header("Location: sales.php");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Vessel Sales & Orders</h2>
        <?php if ($action == 'list' && $_SESSION['role'] === 'Driver'): ?>
            <a href="sales.php?action=create" class="btn btn-primary"><i class="fas fa-plus"></i> Record New Sale</a>
        <?php elseif ($action != 'list'): ?>
            <a href="sales.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Sales</a>
        <?php endif; ?>
    </div>

    <?php if ($action == 'create' && $_SESSION['role'] === 'Driver'): ?>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="sales.php">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select Your Van</label>
                            <select name="van_id" class="form-select" id="van_select" required onchange="loadVanProducts(this.value)">
                                <option value="">-- Select Van --</option>
                                <?php
                                $vans = $pdo->prepare("SELECT id, plate_number FROM vans WHERE driver_id = ? AND status = 'Active'");
                                $vans->execute([$_SESSION['user_id']]);
                                while ($v = $vans->fetch()) {
                                    echo "<option value='{$v['id']}'>{$v['plate_number']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vessel Name</label>
                            <input type="text" name="vessel_name" class="form-control" required placeholder="e.g. MV Maersk">
                        </div>
                    </div>

                    <h5 class="mt-4">Items Sold</h5>
                    <div class="alert alert-info py-2">Note: You can only sell items currently stocked in your selected van. Please select a van first.</div>
                    
                    <div id="items-container">
                        <!-- Dynamic rows will go here. For simplicity, we assume products are pre-loaded via PHP, 
                             but restricted visually. In a production app, AJAX is better here. -->
                        <div class="row mb-2 item-row">
                            <div class="col-md-8">
                                <select name="product_id[]" class="form-select product-dropdown" required>
                                    <option value="">Select Product...</option>
                                    <?php
                                    // Load all products, let backend validation handle insufficient stock
                                    $prods = $pdo->query("SELECT id, name, sku, price FROM products ORDER BY name ASC");
                                    $product_options = "";
                                    while ($p = $prods->fetch()) {
                                        $product_options .= "<option value='{$p['id']}'>{$p['name']} ({$p['sku']}) - Ksh {$p['price']}</option>";
                                    }
                                    echo $product_options;
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="number" name="quantity[]" class="form-control" placeholder="Qty" min="1" required>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-sm btn-info text-white mb-3" onclick="addItemRow()">+ Add Another Item</button>
                    <br>
                    <button type="submit" name="record_sale" class="btn btn-success">Complete Sale</button>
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
                        <select name="product_id[]" class="form-select product-dropdown" required>
                            <option value="">Select Product...</option>
                            <?php echo $product_options; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="number" name="quantity[]" class="form-control" placeholder="Qty" min="1" required>
                    </div>
                `;
                container.appendChild(row);
            }
        </script>

    <?php elseif ($action == 'view' && isset($_GET['id'])): 
        $sale_id = (int)$_GET['id'];
        $stmt = $pdo->prepare("
            SELECT s.*, v.plate_number, u.full_name as driver_name 
            FROM sales s 
            JOIN vans v ON s.van_id = v.id 
            JOIN users u ON s.recorded_by = u.id 
            WHERE s.id = ?
        ");
        $stmt->execute([$sale_id]);
        $sale = $stmt->fetch();
    ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5>Invoice / Sale #<?php echo $sale['id']; ?></h5>
                <p><strong>Vessel:</strong> <?php echo htmlspecialchars($sale['vessel_name']); ?><br>
                   <strong>Supplied via Van:</strong> <?php echo htmlspecialchars($sale['plate_number']); ?> (Driver: <?php echo htmlspecialchars($sale['driver_name']); ?>)<br>
                   <strong>Date:</strong> <?php echo $sale['sale_date']; ?>
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $items_stmt = $pdo->prepare("SELECT si.*, p.name FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = ?");
                        $items_stmt->execute([$sale_id]);
                        while ($item = $items_stmt->fetch()):
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td>Ksh <?php echo number_format($item['unit_price'], 2); ?></td>
                            <td>Ksh <?php echo number_format($item['subtotal'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Total Amount:</th>
                            <th>Ksh <?php echo number_format($sale['total_amount'], 2); ?></th>
                        </tr>
                    </tfoot>
                </table>
                <button onclick="window.print()" class="btn btn-secondary mt-3"><i class="fas fa-print"></i> Print Invoice</button>
            </div>
        </div>

    <?php else: ?>
        <!-- List Sales -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Sale ID</th>
                                <th>Vessel Name</th>
                                <th>Van Plate</th>
                                <th>Date</th>
                                <th>Total Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT s.*, v.plate_number FROM sales s JOIN vans v ON s.van_id = v.id ";
                            if ($_SESSION['role'] === 'Driver') {
                                $query .= "WHERE s.recorded_by = " . (int)$_SESSION['user_id'] . " ";
                            }
                            $query .= "ORDER BY s.id DESC";
                            $stmt = $pdo->query($query);
                            
                            while ($row = $stmt->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['vessel_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['plate_number']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($row['sale_date'])); ?></td>
                                <td><strong>Ksh <?php echo number_format($row['total_amount'], 2); ?></strong></td>
                                <td>
                                    <a href="sales.php?action=view&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info text-white">View</a>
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
