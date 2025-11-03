<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: pages/login.php');
    exit();
}

$user_name = $_SESSION['firstname'] . ' ' . $_SESSION['lastname'];
$is_admin = $_SESSION['is_admin'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management System</title>
    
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
                        <a class="nav-link" href="pos.php">
                            <i class="bi bi-cash-coin me-1"></i>Point of Sale
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="inventory.php">
                            <i class="bi bi-box-seam me-1"></i>Inventory
                        </a>
                    </li>
                    <?php if ($is_admin): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="all_users.php">
                            <i class="bi bi-list-ul me-1"></i>All Users
                        </a>
                    </li>
                    <?php endif; ?>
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
        <!-- Welcome Section -->
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="mb-4">
                            <i class="bi bi-person-circle display-1 text-primary"></i>
                        </div>
                        <h2 class="mb-3">Welcome to User Management System</h2>
                        <p class="lead mb-4">
                            Welcome back, <strong><?php echo htmlspecialchars($user_name); ?></strong>!
                        </p>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                            <a href="pos.php" class="btn btn-success btn-lg">
                                <i class="bi bi-cash-coin me-2"></i>Open POS
                            </a>
                        </div>
                        <?php if ($is_admin): ?>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                            <a href="all_users.php" class="btn btn-primary btn-lg">
                                <i class="bi bi-list-ul me-2"></i>Manage Users
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
