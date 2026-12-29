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

if ((int) $order['approved'] !== 1) {
    setFlash('error', 'Order must be confirmed before generating an invoice.');
    redirectTo('view_orders.php');
}

$existingInvoice = $d1->fetchOne('SELECT invoice_id FROM invoice WHERE order_id = ?', [$orderId]);
if ($existingInvoice) {
    redirectTo('view_invoice_items.php?id=' . (int) $existingInvoice['invoice_id']);
}

$distributors = $d1->fetchAll('SELECT dist_id, dist_name FROM distributor ORDER BY dist_name');
$orderItems = $d1->fetchAll(
    'SELECT products.pro_name, products.pro_price, order_items.quantity AS q
     FROM order_items
     INNER JOIN products ON order_items.pro_id = products.pro_id
     WHERE order_items.order_id = ?
     ORDER BY order_items.order_items_id',
    [$orderId]
);

$nextRow = $d1->fetchOne('SELECT COALESCE(MAX(invoice_id), 0) + 1 AS next_id FROM invoice');
$nextInvoiceNo = (int) ($nextRow['next_id'] ?? 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Generate Invoice</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Invoice Summary</h1>
		<?php echo renderFlash(); ?>
		<table class="table_infoFormat">
		<tr>
			<td>Invoice No:</td>
			<td><?php echo e($nextInvoiceNo); ?></td>
		</tr>
		<tr>
			<td>Invoice Date:</td>
			<td><?php echo e(date('d-m-Y')); ?></td>
		</tr>
		<tr>
			<td>Order No:</td>
			<td><?php echo e($order['order_id']); ?></td>
		</tr>
		<tr>
			<td>Order Date:</td>
			<td><?php echo e(date('d-m-Y', strtotime((string) $order['date']))); ?></td>
		</tr>
		</table>
		<form action="insert_invoice.php" method="POST" class="form">
		<?php echo csrfField(); ?>
		<input type="hidden" name="order_id" value="<?php echo e($order['order_id']); ?>" />
		<table class="table_invoiceFormat">
			<tr>
				<th>Products</th>
				<th>Unit Price</th>
				<th>Quantity</th>
				<th>Amount</th>
			</tr>
			<?php foreach ($orderItems as $item): ?>
			<tr>
				<td><?php echo e($item['pro_name']); ?></td>
				<td><?php echo e(number_format((float) $item['pro_price'], 2)); ?></td>
				<td><?php echo e($item['q']); ?></td>
				<td><?php echo e(number_format((float) $item['q'] * (float) $item['pro_price'], 2)); ?></td>
			</tr>
			<?php endforeach; ?>
			<tr style="height:40px;vertical-align:bottom;">
				<td colspan="3" style="text-align:right;">Grand Total:</td>
				<td><?php echo e(number_format((float) $order['total_amount'], 2)); ?></td>
			</tr>
		</table>
			<br />
			Ship via: &nbsp;&nbsp;&nbsp;&nbsp;
			<select name="distributor" required>
				<option value="" disabled selected>--- Select Distributor ---</option>
				<?php foreach ($distributors as $dist): ?>
				<option value="<?php echo e($dist['dist_id']); ?>"><?php echo e($dist['dist_name']); ?></option>
				<?php endforeach; ?>
			</select>
			<br /><br />
			Comments: <textarea maxlength="400" name="txtComment" rows="5" cols="30"></textarea>
			<br />
			<input type="submit" value="Generate Invoice" class="submit_button" />
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
