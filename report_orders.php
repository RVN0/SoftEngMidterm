<?php

session_start();

if (!isset($_SESSION['user_id'])) {
	header('Location: pages/login.php');
	exit();
}

require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/Order.php';

function sanitize_text($value) {
	return trim(filter_var($value ?? '', FILTER_SANITIZE_STRING));
}

// Read and validate filters
$date_start = isset($_GET['date_start']) ? sanitize_text($_GET['date_start']) : '';
$date_end = isset($_GET['date_end']) ? sanitize_text($_GET['date_end']) : '';
if ($date_start !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_start)) { $date_start = ''; }
if ($date_end !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_end)) { $date_end = ''; }

$database = new Database();
$db = $database->getConnection();
if ($db === null) {
	die('Database connection failed.');
}

$orderService = new OrderService($db);
// Fetch and compute
$orders = $orderService->listOrders($date_start ?: null, $date_end ?: null);
$grand_total = 0.0;
foreach ($orders as $row) { $grand_total += (float)$row['total_amount']; }

// Render printable HTML; users can use the browser's Print dialog to save as PDF
?><!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Order Transactions Report</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<style>
		@media print {
			.no-print { display: none !important; }
		}
		.table th, .table td { vertical-align: middle; }
	</style>
</head>
<body class="p-4">
	<div class="container">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h3 class="m-0">Order Transactions Report</h3>
			<div class="no-print">
				<button class="btn btn-sm btn-primary" onclick="window.print()">Print</button>
				<a class="btn btn-sm btn-outline-secondary" href="pos.php">Back</a>
			</div>
		</div>
		<p class="mb-1"><strong>Generated:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
		<p class="mb-3">
			<strong>Filters:</strong>
			<?php
				if ($date_start && $date_end) { echo 'From ' . htmlspecialchars($date_start) . ' to ' . htmlspecialchars($date_end); }
				elseif ($date_start) { echo 'From ' . htmlspecialchars($date_start); }
				elseif ($date_end) { echo 'Until ' . htmlspecialchars($date_end); }
				else { echo 'All dates'; }
			?>
		</p>
		<div class="table-responsive">
			<table class="table table-bordered">
				<thead class="table-light">
					<tr>
						<th style="width: 120px;">Order #</th>
						<th style="width: 120px;">User ID</th>
						<th class="text-end" style="width: 160px;">Total (PHP)</th>
						<th>Created At</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($orders)): ?>
						<tr>
							<td colspan="4" class="text-center text-muted">No orders found for the selected range.</td>
						</tr>
					<?php else: ?>
						<?php foreach ($orders as $row): ?>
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
						<th class="text-end"><?php echo number_format($grand_total, 2); ?></th>
						<th></th>
					</tr>
				</tfoot>
			</table>
		</div>
	</div>
	<script>
		// Auto-open print dialog on load when coming directly
		if (window.matchMedia) {
			// Slight delay so the page can finish rendering
			setTimeout(function(){ window.print(); }, 300);
		}
	</script>
</body>
</html>


