<?php
// inventory.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Restricted to Admin, Manager, and Warehouse Staff
require_role(['Admin', 'Manager', 'Warehouse_Staff']);

$action = $_GET['action'] ?? 'list';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_product'])) {
        $category_id = (int)$_POST['category_id'];
        $name = trim($_POST['name']);
        $sku = trim($_POST['sku']);
        $description = trim($_POST['description']);
        $warehouse_qty = (int)$_POST['warehouse_qty'];
        $reorder_level = (int)$_POST['reorder_level'];
        $price = (float)$_POST['price'];
        $id = $_POST['product_id'] ?? null;

        if (!empty($name) && $category_id > 0) {
            try {
                if ($id) {
                    // Update
                    $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, sku=?, description=?, warehouse_qty=?, reorder_level=?, price=? WHERE id=?");
                    $stmt->execute([$category_id, $name, $sku, $description, $warehouse_qty, $reorder_level, $price, $id]);
                    log_action($pdo, $_SESSION['user_id'], 'Update Product', "Updated product ID: $id");
                    $_SESSION['success'] = "Product updated successfully.";
                } else {
                    // Insert
                    $stmt = $pdo->prepare("INSERT INTO products (category_id, name, sku, description, warehouse_qty, reorder_level, price) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$category_id, $name, $sku, $description, $warehouse_qty, $reorder_level, $price]);
                    log_action($pdo, $_SESSION['user_id'], 'Add Product', "Added new product: $name");
                    $_SESSION['success'] = "Product added successfully.";
                }
                header("Location: inventory.php");
                exit();
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error saving product. Check if SKU is unique.";
            }
        }
    } elseif (isset($_POST['delete_product'])) {
        $id = (int)$_POST['product_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            log_action($pdo, $_SESSION['user_id'], 'Delete Product', "Deleted product ID: $id");
            $_SESSION['success'] = "Product deleted successfully.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Cannot delete product as it is referenced in inventory or sales.";
        }
        header("Location: inventory.php");
        exit();
    }
}

require_once 'includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Warehouse Inventory</h2>
        <div>
            <a href="categories.php" class="btn btn-secondary me-2"><i class="fas fa-tags"></i> Manage Categories</a>
            <?php if ($action == 'list'): ?>
                <a href="inventory.php?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Add Product</a>
            <?php else: ?>
                <a href="inventory.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($action == 'add' || $action == 'edit'): 
        $prod = ['id' => '', 'category_id' => '', 'name' => '', 'sku' => '', 'description' => '', 'warehouse_qty' => '0', 'reorder_level' => '10', 'price' => '0.00'];
        if ($action == 'edit' && isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $prod = $stmt->fetch() ?: $prod;
        }
    ?>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="inventory.php">
                    <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Product Name</label>
                            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($prod['name']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">SKU (Stock Keeping Unit)</label>
                            <input type="text" name="sku" class="form-control" value="<?php echo htmlspecialchars($prod['sku']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php
                                $cats = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
                                while ($c = $cats->fetch()) {
                                    $selected = ($c['id'] == $prod['category_id']) ? 'selected' : '';
                                    echo "<option value='{$c['id']}' $selected>{$c['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Unit Price (Ksh)</label>
                            <input type="number" step="0.01" name="price" class="form-control" value="<?php echo $prod['price']; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Warehouse Quantity</label>
                            <input type="number" name="warehouse_qty" class="form-control" value="<?php echo $prod['warehouse_qty']; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Reorder Level (Alert threshold)</label>
                            <input type="number" name="reorder_level" class="form-control" value="<?php echo $prod['reorder_level']; ?>" required>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($prod['description']); ?></textarea>
                        </div>
                    </div>
                    <button type="submit" name="save_product" class="btn btn-success">Save Product</button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <!-- List Products -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>SKU</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>In Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT p.*, c.name as category_name 
                                      FROM products p 
                                      JOIN categories c ON p.category_id = c.id 
                                      ORDER BY p.name ASC";
                            $stmt = $pdo->query($query);
                            while ($row = $stmt->fetch()):
                                $is_low_stock = $row['warehouse_qty'] <= $row['reorder_level'];
                            ?>
                            <tr class="<?php echo $is_low_stock ? 'table-warning' : ''; ?>">
                                <td><?php echo htmlspecialchars($row['sku']); ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                <td>Ksh <?php echo number_format($row['price'], 2); ?></td>
                                <td><strong><?php echo $row['warehouse_qty']; ?></strong></td>
                                <td>
                                    <?php if ($row['warehouse_qty'] == 0): ?>
                                        <span class="badge bg-danger">Out of Stock</span>
                                    <?php elseif ($is_low_stock): ?>
                                        <span class="badge bg-warning text-dark">Low Stock</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">In Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="inventory.php?action=edit&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                                    
                                    <form method="POST" action="inventory.php" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="delete_product" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                    </form>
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
