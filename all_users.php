<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: pages/login.php');
    exit();
}

if (!$_SESSION['is_admin']) {
    header('Location: index.php');
    exit();
}

require_once 'lib/db.php';
require_once 'lib/User.php';

$database = new Database();
$db = $database->getConnection();

if($db === null) {
    die("Database connection failed.");
}

$user = new User($db);

$message = '';
$message_type = '';

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            $username = trim($_POST['username'] ?? '');
            $firstname = trim($_POST['firstname'] ?? '');
            $lastname = trim($_POST['lastname'] ?? '');
            $password = $_POST['password'] ?? '';
            $is_admin = isset($_POST['is_admin']) ? (bool)$_POST['is_admin'] : false;
            
            if (!empty($username) && !empty($firstname) && !empty($lastname) && !empty($password)) {
                if (!$user->usernameExists($username)) {
                    $user->username = $username;
                    $user->firstname = $firstname;
                    $user->lastname = $lastname;
                    $user->password = $password;
                    $user->is_admin = $is_admin;
                    
                    if ($user->create()) {
                        $_SESSION['message'] = 'User created successfully.';
                        $_SESSION['message_type'] = 'success';
                        header('Location: all_users.php');
                        exit();
                    } else {
                        $message = 'Failed to create user.';
                        $message_type = 'danger';
                    }
                } else {
                    $message = 'Username already exists.';
                    $message_type = 'danger';
                }
            } else {
                $message = 'All fields are required.';
                $message_type = 'danger';
            }
            break;
            
        case 'update':
            $id = $_POST['id'] ?? '';
            $username = trim($_POST['username'] ?? '');
            $firstname = trim($_POST['firstname'] ?? '');
            $lastname = trim($_POST['lastname'] ?? '');
            $password = $_POST['password'] ?? '';
            $is_admin = isset($_POST['is_admin']) ? (bool)$_POST['is_admin'] : false;
            
            if (!empty($id) && !empty($username) && !empty($firstname) && !empty($lastname)) {
                if (!$user->usernameExists($username, $id)) {
                    $user->id = $id;
                    $user->username = $username;
                    $user->firstname = $firstname;
                    $user->lastname = $lastname;
                    $user->is_admin = $is_admin;
                    
                    if (!empty($password)) {
                        $user->password = $password;
                    }
                    
                    if ($user->update()) {
                        $_SESSION['message'] = 'User updated successfully.';
                        $_SESSION['message_type'] = 'success';
                        header('Location: all_users.php');
                        exit();
                    } else {
                        $message = 'Failed to update user.';
                        $message_type = 'danger';
                    }
                } else {
                    $message = 'Username already exists.';
                    $message_type = 'danger';
                }
            } else {
                $message = 'All fields are required.';
                $message_type = 'danger';
            }
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? '';
            if (!empty($id)) {
                $user->id = $id;
                if ($user->delete()) {
                    $_SESSION['message'] = 'User deleted successfully.';
                    $_SESSION['message_type'] = 'success';
                    header('Location: all_users.php');
                    exit();
                } else {
                    $message = 'Failed to delete user.';
                    $message_type = 'danger';
                }
            }
            break;
        
        case 'suspend_toggle':
            $id = (int)($_POST['id'] ?? 0);
            $suspend = (int)($_POST['suspend'] ?? 0);
            if ($id > 0) {
                if ($user->setSuspended($id, $suspend)) {
                    $_SESSION['message'] = $suspend ? 'User suspended.' : 'User activated.';
                    $_SESSION['message_type'] = 'success';
                    header('Location: all_users.php');
                    exit();
                } else {
                    $message = 'Failed to update user status.';
                    $message_type = 'danger';
                }
            }
            break;
    }
}

$search_query = $_GET['search'] ?? '';
$users = $user->readAll($search_query);
$user_name = $_SESSION['firstname'] . ' ' . $_SESSION['lastname'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Users - User Management System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="styles/styles.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-people-fill me-2"></i>User Management
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="all_users.php">
                            <i class="bi bi-list-ul me-1"></i>All Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pos.php">
                            <i class="bi bi-cash-coin me-1"></i>Point of Sale
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="inventory.php">
                            <i class="bi bi-box-seam me-1"></i>Inventory
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <!-- Alert Messages -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Users List Section -->
            <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-people me-2"></i>All Users</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="bi bi-person-plus me-1"></i>Add New User
            </button>
        </div>
        
        <!-- Search Section -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-8">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" 
                                   class="form-control" 
                                   name="search" 
                                   placeholder="Search by username, first name, last name, or role..." 
                                   value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-outline-primary">
                                <i class="bi bi-search me-1"></i>Search
                            </button>
                            <?php if (!empty($search_query)): ?>
                                <a href="all_users.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle me-1"></i>Clear
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
                <?php if (!empty($search_query)): ?>
                    <div class="mt-2">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Showing results for: "<strong><?php echo htmlspecialchars($search_query); ?></strong>"
                            (<?php echo count($users); ?> user<?php echo count($users) !== 1 ? 's' : ''; ?> found)
                        </small>
                    </div>
                <?php else: ?>
                    <div class="mt-2">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Total: <?php echo count($users); ?> user<?php echo count($users) !== 1 ? 's' : ''; ?>
                        </small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>First Name</th>
                                <th>Last Name</th>
                                <th>Role</th>
                                <th>Date Added</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($users): ?>
                                <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u['id']); ?></td>
                                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                                    <td><?php echo htmlspecialchars($u['firstname']); ?></td>
                                    <td><?php echo htmlspecialchars($u['lastname']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $u['is_admin'] ? 'bg-danger' : 'bg-secondary'; ?>">
                                            <?php echo $u['is_admin'] ? 'Super Admin' : 'Admin'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($u['date_added'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo !empty($u['suspended']) ? 'bg-warning text-dark' : 'bg-success'; ?>">
                                            <?php echo !empty($u['suspended']) ? 'Suspended' : 'Active'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="editUser(<?php echo htmlspecialchars(json_encode($u)); ?>)"
                                                    title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" 
                                                    onclick="deleteUser(<?php echo $u['id']; ?>)"
                                                    title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="action" value="suspend_toggle">
                                                <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                                <input type="hidden" name="suspend" value="<?php echo empty($u['suspended']) ? 1 : 0; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="<?php echo empty($u['suspended']) ? 'Suspend' : 'Activate'; ?>">
                                                    <i class="bi bi-slash-circle"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">
                                        <?php if (!empty($search_query)): ?>
                                            <i class="bi bi-search me-2"></i>No users found matching "<?php echo htmlspecialchars($search_query); ?>"
                                        <?php else: ?>
                                            <i class="bi bi-people me-2"></i>No users found
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" id="userModalForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="create">
                        <input type="hidden" name="id" id="userId">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="username" name="username">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="firstname" class="form-label">First Name *</label>
                                <input type="text" class="form-control" id="firstname" name="firstname">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="lastname" class="form-label">Last Name *</label>
                                <input type="text" class="form-control" id="lastname" name="lastname">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_admin" name="is_admin">
                                <label class="form-check-label" for="is_admin">
                                    Super Admin
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="submitBtn">Save User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Simple delete confirmation and alert helpers
        function deleteUser(userId) {
            if (confirm('Are you sure? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function showPasswordError(fieldName, title, message) {
            alert(title + ' - ' + message);
            const field = document.getElementById(fieldName);
            if (field) { field.focus(); }
        }
        
        function showFieldAlert(fieldName, fieldLabel) {
            alert(fieldLabel + ' Required - Please enter a ' + fieldLabel.toLowerCase() + '.');
            const field = document.getElementById(fieldName);
            if (field) { field.focus(); }
        }
        
        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Search functionality enhancements
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                // Clear search on Escape
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        this.value = '';
                        this.form.submit();
                    }
                });
            }
            
            const userForm = document.getElementById('userModalForm');
            if (userForm) {
                userForm.addEventListener('submit', function(e) {
                const username = document.getElementById('username').value.trim();
                const firstname = document.getElementById('firstname').value.trim();
                const lastname = document.getElementById('lastname').value.trim();
                const password = document.getElementById('password').value.trim();
                const action = document.getElementById('formAction').value;
                
                if (!username) {
                    e.preventDefault();
                    showFieldAlert('username', 'Username');
                    return;
                }
                
                if (!firstname) {
                    e.preventDefault();
                    showFieldAlert('firstname', 'First Name');
                    return;
                }
                
                if (!lastname) {
                    e.preventDefault();
                    showFieldAlert('lastname', 'Last Name');
                    return;
                }
                
                if (action === 'create' && !password) {
                    e.preventDefault();
                    showFieldAlert('password', 'Password');
                    return;
                }
                
                if (password && password.length < 8) {
                    e.preventDefault();
                    showPasswordError('password', 'Password Too Short', 'Password must be at least 8 characters long.');
                    return;
                }
                });
            }
        });
        
        function editUser(user) {
            document.getElementById('modalTitle').textContent = 'Edit User';
            document.getElementById('formAction').value = 'update';
            document.getElementById('userId').value = user.id;
            document.getElementById('username').value = user.username;
            document.getElementById('firstname').value = user.firstname;
            document.getElementById('lastname').value = user.lastname;
            document.getElementById('is_admin').checked = user.is_admin;
            document.getElementById('password').required = false;
            document.getElementById('password').placeholder = 'Leave blank to keep current password';
            document.getElementById('submitBtn').textContent = 'Update User';
            
            var modal = new bootstrap.Modal(document.getElementById('addUserModal'));
            modal.show();
        }
        
        // Reset form when modal is hidden
        document.getElementById('addUserModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('modalTitle').textContent = 'Add New User';
            document.getElementById('formAction').value = 'create';
            document.getElementById('userId').value = '';
            document.getElementById('username').value = '';
            document.getElementById('firstname').value = '';
            document.getElementById('lastname').value = '';
            document.getElementById('is_admin').checked = false;
            document.getElementById('password').required = true;
            document.getElementById('password').placeholder = '';
            document.getElementById('submitBtn').textContent = 'Save User';
        });
    </script>
</body>
</html>
