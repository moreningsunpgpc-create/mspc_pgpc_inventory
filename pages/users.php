<?php
require_once '../includes/session.php';

requireLogin();
requireAdmin();

// Handle Add User - Process BEFORE header.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $full_name = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? 'Staff';
        
        $errors = [];
        
        // Validation
        if (empty($username)) {
            $errors[] = 'Username is required.';
        } elseif (strlen($username) < 3) {
            $errors[] = 'Username must be at least 3 characters.';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        
        if ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }
        
        if (empty($full_name)) {
            $errors[] = 'Full name is required.';
        }
        
        // Check if username exists
        $check_query = "SELECT id FROM users WHERE username = '" . $conn->real_escape_string($username) . "'";
        $check_result = $conn->query($check_query);
        if ($check_result && $check_result->num_rows > 0) {
            $errors[] = 'Username already exists.';
        }
        
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $username_escaped = $conn->real_escape_string($username);
            $full_name_escaped = $conn->real_escape_string($full_name);
            $role_escaped = $conn->real_escape_string($role);
            
            $insert_query = "INSERT INTO users (username, password, full_name, role) 
                           VALUES ('$username_escaped', '$hashed_password', '$full_name_escaped', '$role_escaped')";
            
            if ($conn->query($insert_query)) {
                $_SESSION['success'] = 'User added successfully!';
                header('Location: users.php');
                exit;
            } else {
                $_SESSION['error'] = 'Failed to add user: ' . $conn->error;
            }
        } else {
            $_SESSION['errors'] = $errors;
        }
    }
    
    // Handle Edit User
    elseif ($action === 'edit') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $full_name = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? 'Staff';
        $password = $_POST['password'] ?? '';
        
        $errors = [];
        
        if ($user_id <= 0) {
            $errors[] = 'Invalid user ID.';
        }
        
        if (empty($full_name)) {
            $errors[] = 'Full name is required.';
        }
        
        if (!empty($password) && strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        
        if (empty($errors)) {
            $full_name_escaped = $conn->real_escape_string($full_name);
            $role_escaped = $conn->real_escape_string($role);
            
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $update_query = "UPDATE users SET full_name = '$full_name_escaped', role = '$role_escaped', 
                               password = '$hashed_password', updated_at = NOW() WHERE id = $user_id";
            } else {
                $update_query = "UPDATE users SET full_name = '$full_name_escaped', role = '$role_escaped', 
                               updated_at = NOW() WHERE id = $user_id";
            }
            
            if ($conn->query($update_query)) {
                $_SESSION['success'] = 'User updated successfully!';
                header('Location: users.php');
                exit;
            } else {
                $_SESSION['error'] = 'Failed to update user: ' . $conn->error;
            }
        } else {
            $_SESSION['errors'] = $errors;
        }
    }
    
    // Handle Delete User
    elseif ($action === 'delete') {
        $user_id = intval($_POST['user_id'] ?? 0);
        
        if ($user_id <= 0) {
            $_SESSION['error'] = 'Invalid user ID.';
        } elseif ($user_id == $_SESSION['user_id']) {
            $_SESSION['error'] = 'You cannot delete your own account.';
        } else {
            $delete_query = "DELETE FROM users WHERE id = $user_id";
            
            if ($conn->query($delete_query)) {
                $_SESSION['success'] = 'User deleted successfully!';
                logActivity(getCurrentUser()['full_name'], 'DELETE', '', 'User ID: ' . $user_id, 0, 'Deleted user account');
                header('Location: users.php');
                exit;
            } else {
                $_SESSION['error'] = 'Failed to delete user: ' . $conn->error;
            }
        }
    }
}

// Set page title
$page_title = 'Users Management';

// Include header AFTER all POST processing
require_once '../includes/header.php';

// Get all users
$users_query = "SELECT id, username, full_name, role, created_at, updated_at FROM users ORDER BY created_at DESC";
$users_result = $conn->query($users_query);
$users = [];
if ($users_result && $users_result->num_rows > 0) {
    while ($row = $users_result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Get current logged-in user
$current_user = getCurrentUser();
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="bi bi-people"></i> Users Management</h2>
    </div>
    <div class="col-md-4 text-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-plus-circle"></i> Add User
        </button>
    </div>
</div>

<!-- Alert Messages -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['errors']) && !empty($_SESSION['errors'])): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle"></i> <strong>Validation Errors:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($_SESSION['errors'] as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['errors']); ?>
<?php endif; ?>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stat-card primary">
            <div class="card-body">
                <h6 class="card-title">Total Users</h6>
                <h3><?php echo count($users); ?></h3>
                <small class="text-white-50">System users</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card info">
            <div class="card-body">
                <h6 class="card-title">Administrators</h6>
                <h3><?php echo count(array_filter($users, fn($u) => $u['role'] === 'Admin')); ?></h3>
                <small class="text-white-50">Admin accounts</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card success">
            <div class="card-body">
                <h6 class="card-title">Staff Members</h6>
                <h3><?php echo count(array_filter($users, fn($u) => $u['role'] === 'Staff')); ?></h3>
                <small class="text-white-50">Staff accounts</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card warning">
            <div class="card-body">
                <h6 class="card-title">Current User</h6>
                <h3 class="text-truncate" style="font-size: 1.2rem;"><?php echo htmlspecialchars($current_user['full_name']); ?></h3>
                <small class="text-white-50">Logged in</small>
            </div>
        </div>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-list-check"></i> User List
            <?php if (count($users) > 0): ?>
                <span class="badge bg-secondary ms-2"><?php echo count($users); ?></span>
            <?php endif; ?>
        </h5>
    </div>
    <div class="card-body">
        <?php if (!empty($users)): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Account Created</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <small><code><?php echo htmlspecialchars($user['username']); ?></code></small>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                            <?php if ($user['id'] == $current_user['id']): ?>
                                <span class="badge bg-success ms-2">Your Account</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($user['role'] === 'Admin'): ?>
                                <span class="badge bg-danger"><i class="bi bi-shield-lock"></i> Admin</span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><i class="bi bi-person"></i> Staff</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small class="text-muted"><?php echo formatDateTime($user['created_at']); ?></small>
                        </td>
                        <td>
                            <small class="text-muted"><?php echo formatDateTime($user['updated_at']); ?></small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm" role="group">
                                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal"
                                    onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <?php if ($user['id'] != $current_user['id']): ?>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete user: ' + <?php echo json_encode($user['full_name']); ?> + '?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </form>
                                <?php else: ?>
                                <button class="btn btn-outline-secondary" disabled title="Cannot delete own account">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="alert alert-info mb-0">
            <i class="bi bi-info-circle"></i> No users found.
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" onsubmit="return validateAddUser()">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="username" id="add_username" required>
                        <small class="text-muted">Minimum 3 characters, alphanumeric</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="full_name" id="add_full_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password" id="add_password" required>
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="confirm_password" id="add_confirm_password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" name="role" required>
                            <option value="Staff">Staff</option>
                            <option value="Admin">Administrator</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Create User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" id="edit_username" disabled>
                        <small class="text-muted">Username cannot be changed</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="full_name" id="edit_full_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password <span class="text-muted">(Leave blank to keep current)</span></label>
                        <input type="password" class="form-control" name="password" id="edit_password">
                        <small class="text-muted">Minimum 6 characters if changing</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" name="role" id="edit_role" required>
                            <option value="Staff">Staff</option>
                            <option value="Admin">Administrator</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Update User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>



<script>
function editUser(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_full_name').value = user.full_name;
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_password').value = '';
}

function validateAddUser() {
    const username = document.getElementById('add_username').value.trim();
    const password = document.getElementById('add_password').value;
    const confirmPassword = document.getElementById('add_confirm_password').value;
    const fullName = document.getElementById('add_full_name').value.trim();
    
    if (username.length < 3) {
        alert('Username must be at least 3 characters.');
        return false;
    }
    
    if (password.length < 6) {
        alert('Password must be at least 6 characters.');
        return false;
    }
    
    if (password !== confirmPassword) {
        alert('Passwords do not match.');
        return false;
    }
    
    if (fullName.length === 0) {
        alert('Full name is required.');
        return false;
    }
    
    return true;
}
</script>

<?php require_once '../includes/footer.php'; ?>
