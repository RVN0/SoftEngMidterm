<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: pages/login.php');
    exit();
}

$user_name = $_SESSION['firstname'] . ' ' . $_SESSION['lastname'];
$user_id = (int)$_SESSION['user_id'];
$is_super_admin = !empty($_SESSION['is_admin']);

require_once 'lib/db.php';
require_once 'lib/Menu.php';
require_once 'lib/Order.php';

$database = new Database();
$db = $database->getConnection();
if ($db === null) {
    die('Database connection failed.');
}

$menuService = new Menu($db);
$orderService = new OrderService($db);

if (!isset($_SESSION['pos_cart'])) {
    $_SESSION['pos_cart'] = [];
}

function sanitize_text($value) {
    return trim(filter_var($value ?? '', FILTER_SANITIZE_STRING));
}

function sanitize_number($value) {
    $num = filter_var($value, FILTER_VALIDATE_FLOAT);
    return $num !== false ? $num : 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'add_menu_item':
            $name = sanitize_text($_POST['name'] ?? '');
            $price = sanitize_number($_POST['price'] ?? 0);
            $imagePath = null;
            // Handle upload if provided
            if (!empty($_FILES['image']['name'])) {
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                $type = mime_content_type($_FILES['image']['tmp_name']);
                if (isset($allowed[$type]) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    if (!is_dir(__DIR__ . '/uploads')) { @mkdir(__DIR__ . '/uploads', 0775, true); }
                    $ext = $allowed[$type];
                    $basename = 'menu_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $dest = __DIR__ . '/uploads/' . $basename;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                        $imagePath = 'uploads/' . $basename;
                    }
                }
            }
            if ($name !== '' && $price > 0) {
                $menuService->create($name, round($price, 2), $imagePath, $user_id);
                $_SESSION['message'] = 'Menu item added.';
                $_SESSION['message_type'] = 'success';
            }
            break;

        case 'delete_menu_item':
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $menuService->delete($id);
                $_SESSION['message'] = 'Menu item deleted.';
                $_SESSION['message_type'] = 'success';
            }
            break;

        case 'add_to_cart':
            $menu_item_id = (int)($_POST['menu_item_id'] ?? 0);
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            if ($menu_item_id > 0) {
                // Fetch menu item
                $items = $menuService->allActive();
                $found = null;
                foreach ($items as $mi) {
                    if ((int)$mi['id'] === $menu_item_id) { $found = $mi; break; }
                }
                if ($found) {
                    $_SESSION['pos_cart'][] = [
                        'menu_item_id' => $menu_item_id,
                        'name' => $found['name'],
                        'price' => (float)$found['price'],
                        'quantity' => $quantity,
                    ];
                }
            }
            break;

        case 'remove_item':
            $index = (int)($_POST['index'] ?? -1);
            if ($index >= 0 && isset($_SESSION['pos_cart'][$index])) {
                array_splice($_SESSION['pos_cart'], $index, 1);
            }
            break;

        case 'clear_cart':
            $_SESSION['pos_cart'] = [];
            break;

        case 'checkout':
            $cartItems = $_SESSION['pos_cart'];
            $amountTendered = isset($_POST['amount_tendered']) ? sanitize_number($_POST['amount_tendered']) : null;
            if (!empty($cartItems)) {
                // Map to order items
                $orderItems = [];
                foreach ($cartItems as $ci) {
                    $orderItems[] = [
                        'menu_item_id' => $ci['menu_item_id'] ?? null,
                        'item_name' => $ci['name'],
                        'unit_price' => (float)$ci['price'],
                        'quantity' => (int)$ci['quantity']
                    ];
                }
                try {
                    list($orderId, $total) = $orderService->createOrder($user_id, $orderItems);
                    $_SESSION['pos_last_total'] = $total;
                    if ($amountTendered !== null) {
                        $change = max(0, (float)$amountTendered - (float)$total);
                        $_SESSION['pos_last_change'] = $change;
                    }
                    $_SESSION['message'] = 'Checkout completed. Order #' . $orderId;
                    $_SESSION['message_type'] = 'success';
                    $_SESSION['pos_cart'] = [];
                } catch (Exception $e) {
                    $_SESSION['message'] = 'Checkout failed: ' . $e->getMessage();
                    $_SESSION['message_type'] = 'danger';
                }
            }
            break;
    }

    header('Location: pos.php');
    exit();
}

$cart = $_SESSION['pos_cart'];
$menu = $menuService->allActive();
$last_total = $_SESSION['pos_last_total'] ?? null;
$last_change = $_SESSION['pos_last_change'] ?? null;
unset($_SESSION['pos_last_total'], $_SESSION['pos_last_change']);
$flash_message = $_SESSION['message'] ?? '';
$flash_type = $_SESSION['message_type'] ?? '';
unset($_SESSION['message'], $_SESSION['message_type']);

// Filters for order history
$date_start = isset($_GET['date_start']) ? sanitize_text($_GET['date_start']) : '';
$date_end = isset($_GET['date_end']) ? sanitize_text($_GET['date_end']) : '';
// Basic YYYY-MM-DD validation
if ($date_start !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_start)) { $date_start = ''; }
if ($date_end !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_end)) { $date_end = ''; }
$order_history = $orderService->listOrders($date_start ?: null, $date_end ?: null);

function cart_total($cart) {
    $total = 0;
    foreach ($cart as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point of Sale - User Management System</title>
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
                        <a class="nav-link active" href="pos.php">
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

    <div class="container mt-4">
        <?php if (!empty($flash_message)): ?>
            <div class="alert alert-<?php echo $flash_type; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-info-circle me-2"></i><?php echo htmlspecialchars($flash_message); ?>
                <?php if ($last_total !== null): ?>
                    <span class="ms-2">Total: <strong>PHP <?php echo number_format($last_total, 2); ?></strong></span>
                <?php endif; ?>
                <?php if ($last_change !== null): ?>
                    <span class="ms-2">Change: <strong>PHP <?php echo number_format($last_change, 2); ?></strong></span>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="bi bi-journal-plus me-2"></i>Menu Management
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" class="row g-3" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="add_menu_item">
                            <div class="col-12">
                                <label class="form-label" for="name">Item Name</label>
                                <input class="form-control" id="name" name="name" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="price">Price</label>
                                <input type="number" step="0.01" min="0.01" class="form-control" id="price" name="price" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="image">Sample Image (optional)</label>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                            </div>
                            <div class="col-12 d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-plus-lg me-2"></i>Add Menu Item
                                </button>
                            </div>
                        </form>
                        <?php if (!empty($menu)): ?>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th style="width:64px;">Image</th>
                                        <th>Name</th>
                                        <th class="text-end">Price</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($menu as $mi): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($mi['image_path'])): ?>
                                                <img src="<?php echo htmlspecialchars($mi['image_path']); ?>" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:6px;">
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($mi['name']); ?></td>
                                        <td class="text-end">PHP <?php echo number_format($mi['price'], 2); ?></td>
                                        <td class="text-end">
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="action" value="delete_menu_item">
                                                <input type="hidden" name="id" value="<?php echo (int)$mi['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-list-ul me-2"></i>Menu
                    </div>
                    <div class="card-body">
                        <?php if (empty($menu)): ?>
                            <div class="text-muted">No menu items yet. Add items above to get started.</div>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($menu as $mi): ?>
                                <div class="col-12 col-sm-6">
                                    <div class="card h-100 shadow-sm">
                                        <?php if (!empty($mi['image_path'])): ?>
                                            <img src="<?php echo htmlspecialchars($mi['image_path']); ?>" alt="" class="card-img-top" style="height:150px;object-fit:cover;">
                                        <?php endif; ?>
                                        <div class="card-body">
                                            <h5 class="card-title mb-1"><?php echo htmlspecialchars($mi['name']); ?></h5>
                                            <div class="text-muted mb-3">PHP <?php echo number_format($mi['price'], 2); ?></div>
                                            <form method="POST" action="" class="d-flex gap-2">
                                                <input type="hidden" name="action" value="add_to_cart">
                                                <input type="hidden" name="menu_item_id" value="<?php echo (int)$mi['id']; ?>">
                                                <input type="number" name="quantity" value="1" min="1" class="form-control" style="max-width:90px;">
                                                <button type="submit" class="btn btn-primary">Add to order</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
		</div>

		<div class="row mt-4">
			<div class="col-12">
				<div class="card">
					<div class="card-header d-flex justify-content-between align-items-center">
						<span><i class="bi bi-clock-history me-2"></i>Order History</span>
						<form method="GET" action="" class="row g-2 m-0 align-items-end">
							<div class="col-auto">
								<label for="date_start" class="form-label mb-0 small">Date start</label>
								<input type="date" id="date_start" name="date_start" class="form-control form-control-sm" value="<?php echo htmlspecialchars($date_start); ?>">
							</div>
							<div class="col-auto">
								<label for="date_end" class="form-label mb-0 small">Date end</label>
								<input type="date" id="date_end" name="date_end" class="form-control form-control-sm" value="<?php echo htmlspecialchars($date_end); ?>">
							</div>
							<div class="col-auto d-grid">
								<button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
							</div>
							<div class="col-auto d-grid">
								<a href="pos.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
							</div>
							<div class="col-auto d-grid">
								<?php $qs = http_build_query(['date_start' => $date_start, 'date_end' => $date_end]); ?>
								<a href="report_orders.php<?php echo $qs ? ('?' . $qs) : ''; ?>" target="_blank" class="btn btn-sm btn-outline-dark">
									<i class="bi bi-printer me-1"></i>Print PDF
								</a>
							</div>
						</form>
					</div>
					<div class="card-body">
						<?php
							$total_orders_amount = 0.0;
							foreach ($order_history as $oh) { $total_orders_amount += (float)$oh['total_amount']; }
						?>
						<div class="table-responsive">
							<table class="table table-hover align-middle">
								<thead class="table-dark">
									<tr>
										<th>Order #</th>
										<th>User ID</th>
										<th class="text-end">Total (PHP)</th>
										<th>Created At</th>
									</tr>
								</thead>
								<tbody>
									<?php if (empty($order_history)): ?>
										<tr>
											<td colspan="4" class="text-center text-muted py-4">No orders found for the selected range.</td>
										</tr>
									<?php else: ?>
										<?php foreach ($order_history as $row): ?>
											<tr>
												<td>#<?php echo (int)$row['id']; ?></td>
												<td><?php echo (int)$row['user_id']; ?></td>
												<td class="text-end"><?php echo number_format((float)$row['total_amount'], 2); ?></td>
												<td><?php echo htmlspecialchars($row['created_at'] ?? ''); ?></td>
											</tr>
										<?php endforeach; ?>
									<?php endif; ?>
								</tbody>
								<tfoot>
									<tr>
										<th colspan="2" class="text-end">Total</th>
										<th class="text-end"><?php echo number_format($total_orders_amount, 2); ?></th>
										<th></th>
									</tr>
								</tfoot>
							</table>
						</div>
					</div>
				</div>
			</div>
		</div>
            </div>

            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-basket me-2"></i>Ordered Items</span>
                        <form method="POST" action="" class="m-0">
                            <input type="hidden" name="action" value="clear_cart">
                            <button type="submit" class="btn btn-sm btn-outline-secondary" <?php echo empty($cart) ? 'disabled' : ''; ?>>
                                <i class="bi bi-trash me-1"></i>Clear
                            </button>
                        </form>
                    </div>
                    <div class="card-body">
                        <?php if (empty($cart)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-bag-x fs-2 d-block mb-2"></i>
                                Cart is empty
                            </div>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($cart as $i => $item): ?>
                                    <?php $subtotal = $item['price'] * $item['quantity']; ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($item['name']); ?></div>
                                            <small class="text-muted"><?php echo (int)$item['quantity']; ?> x PHP <?php echo number_format($item['price'], 2); ?></small>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="fw-semibold">PHP <?php echo number_format($subtotal, 2); ?></div>
                                            <form method="POST" action="" class="m-0">
                                                <input type="hidden" name="action" value="remove_item">
                                                <input type="hidden" name="index" value="<?php echo $i; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x"></i></button>
                                            </form>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <?php $total = cart_total($cart); ?>
                        <div class="fs-5 fw-bold">Total: PHP <?php echo number_format($total, 2); ?></div>
                        <div class="d-flex gap-2">
                            <form method="POST" action="" class="m-0 d-flex gap-2 align-items-center">
                                <input type="hidden" name="action" value="checkout">
                                <input type="number" name="amount_tendered" step="0.01" min="0" placeholder="Enter the amount here" class="form-control form-control-sm" style="min-width:220px;" <?php echo empty($cart) ? 'disabled' : ''; ?>>
                                <button type="submit" class="btn btn-success" <?php echo empty($cart) ? 'disabled' : ''; ?>>Pay!</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


