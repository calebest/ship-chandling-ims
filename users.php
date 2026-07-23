<?php
// users.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Only Admin can access this page
require_role(['Admin']);

$action = $_GET['action'] ?? 'list';

$hasEmailColumn = false;
try {
    $checkStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'email'");
    $hasEmailColumn = (bool)$checkStmt->fetch();
    if (!$hasEmailColumn) {
        $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) NULL");
        $hasEmailColumn = true;
    }
} catch (PDOException $e) {
    $hasEmailColumn = false;
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_user'])) {
        $full_name = trim($_POST['full_name']);
        $username = trim($_POST['username']);
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'];
        $role = $_POST['role'];

        // Validate
        if (!empty($full_name) && !empty($username) && !empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            try {
                if ($hasEmailColumn) {
                    $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$full_name, $username, $email !== '' ? $email : null, $hashed_password, $role]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password_hash, role) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$full_name, $username, $hashed_password, $role]);
                }

                log_action($pdo, $_SESSION['user_id'], 'Create User', "Created user: $username");
                $_SESSION['success'] = "User added successfully.";
                header("Location: users.php");
                exit();
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error adding user. Please check the username or email and try again.";
            }
        }
    } elseif (isset($_POST['delete_user'])) {
        $id = (int)$_POST['user_id'];
        if ($id != $_SESSION['user_id']) { // Prevent self-deletion
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            log_action($pdo, $_SESSION['user_id'], 'Delete User', "Deleted user ID: $id");
            $_SESSION['success'] = "User deleted successfully.";
        } else {
            $_SESSION['error'] = "You cannot delete your own account.";
        }
        header("Location: users.php");
        exit();
    }
}

require_once 'includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>User Management</h2>
        <?php if ($action == 'list'): ?>
            <a href="users.php?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Add New User</a>
        <?php else: ?>
            <a href="users.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
        <?php endif; ?>
    </div>

    <?php if ($action == 'add'): ?>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="users.php?action=add">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email (optional)</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="Admin">Admin</option>
                            <option value="Manager">Manager</option>
                            <option value="Warehouse_Staff">Warehouse Staff</option>
                            <option value="Driver">Van Driver</option>
                        </select>
                    </div>
                    <button type="submit" name="add_user" class="btn btn-success">Save User</button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <!-- List Users -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
                            while ($user = $stmt->fetch()):
                            ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><span class="badge bg-info"><?php echo $user['role']; ?></span></td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <form method="POST" action="users.php" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" name="delete_user" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                    <?php endif; ?>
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
