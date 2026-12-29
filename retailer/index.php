<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('retailer');

$retailerId = (int) $_SESSION['retailer_id'];
$retailer = $d1->fetchOne(
    'SELECT retailer.retailer_id, retailer.username, retailer.phone, retailer.email, retailer.address, area.area_code
     FROM retailer
     INNER JOIN area ON retailer.area_id = area.area_id
     WHERE retailer.retailer_id = ?',
    [$retailerId]
);

$orders = $d1->fetchAll(
    'SELECT order_id, date, approved, status FROM orders WHERE retailer_id = ? ORDER BY order_id DESC LIMIT 5',
    [$retailerId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Retailer: Home</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_retailer.inc.php';
		include __DIR__ . '/../includes/aside_retailer.inc.php';
	?>
	<section>
		<h1>Welcome <?php echo e($_SESSION['sessUsername'] ?? ''); ?></h1>
		<?php echo renderFlash(); ?>
		<article>
			<h2>My Profile</h2>
			<table class="table_displayData">
				<tr>
					<th>Username</th>
					<th>Area Code</th>
					<th>Phone</th>
					<th>Email</th>
					<th>Address</th>
					<th>Edit</th>
				</tr>
				<?php if ($retailer): ?>
				<tr>
					<td><?php echo e($retailer['username']); ?></td>
					<td><?php echo e($retailer['area_code']); ?></td>
					<td><?php echo e($retailer['phone']); ?></td>
					<td><?php echo e($retailer['email']); ?></td>
					<td><?php echo e($retailer['address']); ?></td>
					<td><a href="../retailer/edit_profile.php"><img src="../images/edit.png" alt="edit" /></a></td>
				</tr>
				<?php endif; ?>
			</table>
		</article>
		<article>
			<h2>My Recent Orders</h2>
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
