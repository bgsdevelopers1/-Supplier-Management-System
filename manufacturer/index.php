<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('manufacturer');

$manId = (int) $_SESSION['manufacturer_id'];
$manufacturer = $d1->fetchOne(
    'SELECT man_id, man_name, man_email, man_phone, username FROM manufacturer WHERE man_id = ?',
    [$manId]
);
$orders = $d1->fetchAll(
    'SELECT order_id, date, approved, status FROM orders ORDER BY order_id DESC LIMIT 5'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Manufacturer: Home</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Welcome <?php echo e($_SESSION['sessUsername'] ?? ''); ?></h1>
		<?php echo renderFlash(); ?>
		<article>
			<h2>My Profile</h2>
			<table class="table_displayData">
			<tr>
				<th>Name</th>
				<th>Email</th>
				<th>Phone</th>
				<th>Username</th>
				<th>Edit</th>
			</tr>
			<?php if ($manufacturer): ?>
			<tr>
				<td><?php echo e($manufacturer['man_name']); ?></td>
				<td><?php echo e($manufacturer['man_email']); ?></td>
				<td><?php echo e($manufacturer['man_phone']); ?></td>
				<td><?php echo e($manufacturer['username']); ?></td>
				<td><a href="edit_profile.php"><img src="../images/edit.png" alt="edit" /></a></td>
			</tr>
			<?php endif; ?>
		</table>
		</article>
		<article>
			<h2>Recent Orders</h2>
			<table class="table_displayData" style="margin-top:20px;">
			<tr>
				<th>Order ID</th>
				<th>Date</th>
				<th>Approved</th>
				<th>Status</th>
				<th>Details</th>
			</tr>
			<?php foreach ($orders as $row): ?>
			<tr>
				<td><?php echo e($row['order_id']); ?></td>
				<td><?php echo e(date('d-m-Y', strtotime((string) $row['date']))); ?></td>
				<td><?php echo (int) $row['approved'] === 0 ? 'Not Approved' : 'Approved'; ?></td>
				<td><?php echo (int) $row['status'] === 0 ? 'Pending' : 'Completed'; ?></td>
				<td><a href="view_order_items.php?id=<?php echo e($row['order_id']); ?>">Details</a></td>
			</tr>
			<?php endforeach; ?>
		</table>
		</article>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
