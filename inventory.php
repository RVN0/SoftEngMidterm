<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: pages/login.php');
    exit();
}

require_once 'lib/db.php';

$database = new Database();
$db = $database->getConnection();
if ($db === null) {
    die('Database connection failed.');
}

// Fetch all active POS items with who added and when
$stmt = $db->prepare(
    "SELECT mi.id, mi.name, mi.price, mi.image_path, mi.added_by, mi.date_added,
            u.username, u.firstname, u.lastname
     FROM menu_items mi
     LEFT JOIN users u ON u.id = mi.added_by
     WHERE mi.is_active = 1
     ORDER BY mi.date_added DESC, mi.name ASC"
);
$stmt->execute();
$items = $stmt->fetchAll();

$user_name = $_SESSION['firstname'] . ' ' . $_SESSION['lastname'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - User Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="styles/styles.css" rel="stylesheet">
</head>
<body>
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
                        <a class="nav-link active" href="inventory.php">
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

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0"><i class="bi bi-box-seam me-2"></i>Inventory</h2>
            <a href="pos.php" class="btn btn-success"><i class="bi bi-cart-plus me-1"></i>Open POS</a>
        </div>

        <div class="card">
            <div class="card-body">
                <?php if (empty($items)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-archive fs-2 d-block mb-2"></i>
                        No items found.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width:72px;">Image</th>
                                    <th>Name</th>
                                    <th class="text-end">Price</th>
                                    <th>Added By</th>
                                    <th class="text-nowrap">Date Added</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($item['image_path'])): ?>
                                            <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:6px;">
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td class="text-end">PHP <?php echo number_format($item['price'], 2); ?></td>
                                    <td>
                                        <?php
                                            $addedBy = trim(($item['firstname'] ?? '') . ' ' . ($item['lastname'] ?? ''));
                                            echo $addedBy !== '' ? htmlspecialchars($addedBy) : htmlspecialchars($item['username'] ?? 'Unknown');
                                        ?>
                                    </td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($item['date_added'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


