<?php
// categories.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Restricted to Admin, Manager, and Warehouse Staff
require_role(['Admin', 'Manager', 'Warehouse_Staff']);

$action = $_GET['action'] ?? 'list';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_category'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $id = $_POST['category_id'] ?? null;

        if (!empty($name)) {
            try {
                if ($id) {
                    // Update
                    $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                    $stmt->execute([$name, $description, $id]);
                    log_action($pdo, $_SESSION['user_id'], 'Update Category', "Updated category ID: $id");
                    $_SESSION['success'] = "Category updated successfully.";
                } else {
                    // Insert
                    $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                    $stmt->execute([$name, $description]);
                    log_action($pdo, $_SESSION['user_id'], 'Add Category', "Added new category: $name");
                    $_SESSION['success'] = "Category added successfully.";
                }
                header("Location: categories.php");
                exit();
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error saving category. It might already exist.";
            }
        }
    } elseif (isset($_POST['delete_category'])) {
        $id = (int)$_POST['category_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            log_action($pdo, $_SESSION['user_id'], 'Delete Category', "Deleted category ID: $id");
            $_SESSION['success'] = "Category deleted successfully.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Cannot delete category because it contains products.";
        }
        header("Location: categories.php");
        exit();
    }
}

require_once 'includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Product Categories</h2>
        <div>
            <a href="inventory.php" class="btn btn-secondary me-2"><i class="fas fa-boxes"></i> View Products</a>
            <?php if ($action == 'list'): ?>
                <a href="categories.php?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Add Category</a>
            <?php else: ?>
                <a href="categories.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($action == 'add' || $action == 'edit'): 
        $cat = ['id' => '', 'name' => '', 'description' => ''];
        if ($action == 'edit' && isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $cat = $stmt->fetch() ?: $cat;
        }
    ?>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="categories.php">
                    <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                    <div class="mb-3">
                        <label class="form-label">Category Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($cat['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($cat['description']); ?></textarea>
                    </div>
                    <button type="submit" name="save_category" class="btn btn-success">Save Category</button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <!-- List Categories -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
                            while ($row = $stmt->fetch()):
                            ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['description']); ?></td>
                                <td>
                                    <a href="categories.php?action=edit&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                                    
                                    <form method="POST" action="categories.php" class="d-inline" onsubmit="return confirm('Delete this category?');">
                                        <input type="hidden" name="category_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="delete_category" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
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
