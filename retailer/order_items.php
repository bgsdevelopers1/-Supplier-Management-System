<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('retailer');

$products = $d1->fetchAll('SELECT pro_id, pro_name, pro_price, quantity FROM products ORDER BY pro_id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Order Items</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_retailer.inc.php';
		include __DIR__ . '/../includes/aside_retailer.inc.php';
	?>
	<section>
		<h1>Order Items</h1>
		<?php echo renderFlash(); ?>
		<form action="insert_man_order.php" method="POST" class="form">
		<?php echo csrfField(); ?>
		<table class="table_displayData">
			<tr>
				<th>ID</th>
				<th>Name</th>
				<th>Price</th>
				<th>Available</th>
				<th>Quantity</th>
				<th>Line Total</th>
			</tr>
			<?php foreach ($products as $row): ?>
			<tr>
				<td><?php echo e($row['pro_id']); ?></td>
				<td><?php echo e($row['pro_name']); ?></td>
				<td><?php echo e(number_format((float) $row['pro_price'], 2)); ?></td>
				<td><?php echo $row['quantity'] === null ? 'N/A' : e($row['quantity']); ?></td>
				<td>
					<input
						type="number"
						min="0"
						step="1"
						class="quantity"
						id="<?php echo e($row['pro_id']); ?>"
						name="<?php echo 'txtQuantity' . e($row['pro_id']); ?>"
						data-price="<?php echo e($row['pro_price']); ?>"
					/>
				</td>
				<td><div id="<?php echo 'totalPrice' . e($row['pro_id']); ?>"></div></td>
			</tr>
			<?php endforeach; ?>
			<tr>
				<td colspan="5" style="text-align:right;">Total Price:</td>
				<td><input type="text" size="10" id="txtFinalAmount" name="total_price" readonly="readonly" value="0.00" /></td>
			</tr>
		</table>
		<input id="btnSubmit" type="submit" value="Post Order" class="submit_button" />
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
	<script type="text/javascript" src="../includes/jquery.js"></script>
	<script type="text/javascript" src="order_items.js"></script>
</body>
</html>
