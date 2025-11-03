<?php

require_once '../lib/db.php';
require_once '../lib/User.php';

$database = new Database();
$db = $database->getConnection();

if($db === null) {
    die("Database connection failed.");
}

$user = new User($db);

$error_message = '';
$success_message = '';

// Special usernames that, when used at registration, create a Super Admin
$SUPER_ADMIN_USERNAMES = ['superadmin1'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    // Default to regular Admin role label (non-super)
    $is_admin = in_array(strtolower($username), array_map('strtolower', $SUPER_ADMIN_USERNAMES), true);
    
    if (empty($username) || empty($firstname) || empty($lastname) || empty($password)) {
        $error_message = "All fields are required.";
    } elseif (strlen($username) < 3) {
        $error_message = "Username must be at least 3 characters long.";
    } elseif (strlen($password) < 8) {
        $error_message = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif ($user->usernameExists($username)) {
        $error_message = "Username already exists. Please choose a different username.";
    } else {
        $user->username = $username;
        $user->firstname = $firstname;
        $user->lastname = $lastname;
        $user->password = $password;
        $user->is_admin = $is_admin;
        
        if ($user->create()) {
            $success_message = "Registration successful! You can now login with your credentials.";
            $username = $firstname = $lastname = '';
        } else {
            $error_message = "Registration failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - User Management System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../styles/styles.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center min-vh-100 align-items-center py-5">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="bi bi-person-plus-fill text-primary" style="font-size: 3rem;"></i>
                            <h3 class="mt-3 mb-1">Create Account</h3>
                            <p class="text-muted">Join our user management system</p>
                        </div>
                        
                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($success_message)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" id="registerForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="firstname" class="form-label">First Name *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="bi bi-person"></i>
                                        </span>
                                        <input type="text" class="form-control" id="firstname" name="firstname" 
                                               value="<?php echo htmlspecialchars($firstname ?? ''); ?>">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="lastname" class="form-label">Last Name *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="bi bi-person"></i>
                                        </span>
                                        <input type="text" class="form-control" id="lastname" name="lastname" 
                                               value="<?php echo htmlspecialchars($lastname ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="username" class="form-label">Username *</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-at"></i>
                                    </span>
                                    <input type="text" class="form-control" id="username" name="username" 
                                           value="<?php echo htmlspecialchars($username ?? ''); ?>" minlength="3">
                                </div>
                                <div class="form-text">Username must be at least 3 characters long.</div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">Password *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="bi bi-lock"></i>
                                        </span>
                                        <input type="password" class="form-control" id="password" name="password" 
                                               minlength="8">
                                    </div>
                                    <div class="form-text">Password must be at least 8 characters long.</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="bi bi-lock-fill"></i>
                                        </span>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                               minlength="8">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Admin registration is restricted to Super Admins via Users panel -->
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-person-plus me-2"></i>Create Account
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4">
                            <p class="text-muted">
                                Already have an account? 
                                <a href="login.php" class="text-decoration-none">Sign in here</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Simple alert helpers replacing SweetAlert2
        function showPasswordError(fieldName, title, message) {
            alert(title + ' - ' + message);
            const field = document.getElementById(fieldName);
            if (field) { field.focus(); }
        }
        
        function showFieldAlert(fieldName, fieldLabel) {
            alert(fieldLabel + ' Required - Please enter your ' + fieldLabel.toLowerCase() + '.');
            const field = document.getElementById(fieldName);
            if (field) { field.focus(); }
        }
        
        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('registerForm').addEventListener('submit', function(e) {
                const firstname = document.getElementById('firstname').value.trim();
                const lastname = document.getElementById('lastname').value.trim();
                const username = document.getElementById('username').value.trim();
                const password = document.getElementById('password').value.trim();
                const confirm_password = document.getElementById('confirm_password').value.trim();
                
                if (!firstname) { e.preventDefault(); showFieldAlert('firstname', 'First Name'); return; }
                if (!lastname) { e.preventDefault(); showFieldAlert('lastname', 'Last Name'); return; }
                if (!username) { e.preventDefault(); showFieldAlert('username', 'Username'); return; }
                if (!password) { e.preventDefault(); showFieldAlert('password', 'Password'); return; }
                if (!confirm_password) { e.preventDefault(); showFieldAlert('confirm_password', 'Confirm Password'); return; }
                if (username.length < 3) { e.preventDefault(); showPasswordError('username', 'Username Too Short', 'Username must be at least 3 characters long.'); return; }
                if (password.length < 8) { e.preventDefault(); showPasswordError('password', 'Password Too Short', 'Password must be at least 8 characters long.'); return; }
                if (password !== confirm_password) { e.preventDefault(); showPasswordError('confirm_password', 'Passwords Do Not Match', 'The password and confirm password fields must match.'); return; }
            });
        });
    </script>
</body>
</html>
