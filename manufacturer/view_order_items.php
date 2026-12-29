<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('manufacturer');

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId || $orderId <= 0) {
    setFlash('error', 'Invalid order selected.');
    redirectTo('view_orders.php');
}

$order = $d1->fetchOne('SELECT order_id, date, approved, status, total_amount FROM orders WHERE order_id = ?', [$orderId]);
if (!$order) {
    setFlash('error', 'Order not found.');
    redirectTo('view_orders.php');
}

$items = $d1->fetchAll(
    'SELECT products.pro_name, products.pro_price, order_items.quantity
     FROM order_items
     INNER JOIN products ON order_items.pro_id = products.pro_id
     WHERE order_items.order_id = ?
     ORDER BY order_items.order_items_id',
    [$orderId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>View Order Details</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Order Details</h1>
		<table class="table_infoFormat">
		<tr>
			<td>Order No:</td>
			<td><?php echo e($order['order_id']); ?></td>
		</tr>
		<tr>
			<td>Status:</td>
			<td><?php echo (int) $order['status'] === 0 ? 'Pending' : 'Completed'; ?></td>
		</tr>
		<tr>
			<td>Date:</td>
			<td><?php echo e(date('d-m-Y', strtotime((string) $order['date']))); ?></td>
		</tr>
		</table>
		<table class="table_invoiceFormat">
			<tr>
				<th>Products</th>
				<th>Unit Price</th>
				<th>Quantity</th>
				<th>Amount</th>
			</tr>
			<?php foreach ($items as $item): ?>
			<tr>
				<td><?php echo e($item['pro_name']); ?></td>
				<td><?php echo e(number_format((float) $item['pro_price'], 2)); ?></td>
				<td><?php echo e($item['quantity']); ?></td>
				<td><?php echo e(number_format((float) $item['quantity'] * (float) $item['pro_price'], 2)); ?></td>
			</tr>
			<?php endforeach; ?>
			<tr style="height:40px;vertical-align:bottom;">
				<td colspan="3" style="text-align:right;">Total Amount:</td>
				<td><?php echo e(number_format((float) $order['total_amount'], 2)); ?></td>
			</tr>
		</table>
		<?php if ((int) $order['approved'] === 0): ?>
			<a href="confirm_order.php?id=<?php echo e($order['order_id']); ?>"><input type="button" value="Confirm Order" class="submit_button" /></a>
		<?php elseif ((int) $order['status'] === 0): ?>
			<a href="generate_invoice.php?id=<?php echo e($order['order_id']); ?>"><input type="button" value="Generate Invoice" class="submit_button" /></a>
		<?php endif; ?>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
