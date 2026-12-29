<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('retailer');

$retailerId = (int) $_SESSION['retailer_id'];
$invoiceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$invoiceId || $invoiceId <= 0) {
    setFlash('error', 'Invalid invoice selected.');
    redirectTo('view_my_invoices.php');
}

$invoice = $d1->fetchOne(
    'SELECT invoice.invoice_id, invoice.order_id, invoice.date, invoice.total_amount, invoice.comments,
            area.area_code, distributor.dist_name
     FROM invoice
     INNER JOIN retailer ON invoice.retailer_id = retailer.retailer_id
     INNER JOIN area ON retailer.area_id = area.area_id
     INNER JOIN distributor ON invoice.dist_id = distributor.dist_id
     WHERE invoice.invoice_id = ? AND invoice.retailer_id = ?',
    [$invoiceId, $retailerId]
);

if (!$invoice) {
    setFlash('error', 'Invoice not found.');
    redirectTo('view_my_invoices.php');
}

$items = $d1->fetchAll(
    'SELECT products.pro_name, products.pro_price, invoice_items.quantity
     FROM invoice_items
     INNER JOIN products ON invoice_items.product_id = products.pro_id
     WHERE invoice_items.invoice_id = ?
     ORDER BY invoice_items.invoice_items_id',
    [$invoiceId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>View Invoice Details</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
	<script type="text/javascript">
	function PrintDiv() {
		document.getElementById("signature").style.display = "block";
		document.getElementById("footer").style.display = "block";
		var divToPrint = document.getElementById('divToPrint');
		var popupWin = window.open('', '_blank', '');
		popupWin.document.open();
		popupWin.document.write('<html><body onload="window.print()">' + divToPrint.innerHTML + '</body></html>');
		document.getElementById("signature").style.display = "none";
		document.getElementById("footer").style.display = "none";
		popupWin.document.close();
	}
	</script>
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_retailer.inc.php';
		include __DIR__ . '/../includes/aside_retailer.inc.php';
	?>
	<section>
	<div id="divToPrint" style="clear:both;">
		<h1 style="text-align:center;">Sales Invoice</h1>
		<table class="table_infoFormat">
		<tr>
			<td><b>Invoice No:</b></td>
			<td><?php echo e($invoice['invoice_id']); ?></td>
		</tr>
		<tr>
			<td><b>Order No:</b></td>
			<td><?php echo e($invoice['order_id']); ?></td>
		</tr>
		<tr>
			<td><b>Retailer:</b></td>
			<td><?php echo e($invoice['area_code']); ?></td>
		</tr>
		<tr>
			<td><b>Distributor:</b></td>
			<td><?php echo e($invoice['dist_name']); ?></td>
		</tr>
		<tr>
			<td><b>Date:</b></td>
			<td><?php echo e(date('d-m-Y', strtotime((string) $invoice['date']))); ?></td>
		</tr>
		</table>
		<table class="table_invoiceFormat" style="margin-top:50px;">
			<tr>
				<th style="padding-right:25px;">Sr. No.</th>
				<th style="padding-right:150px;">Products</th>
				<th style="padding-right:30px;">Unit Price</th>
				<th style="padding-right:30px;">Quantity</th>
				<th>Amount</th>
			</tr>
			<?php $i = 1; foreach ($items as $item): ?>
			<tr>
				<td><?php echo $i++; ?></td>
				<td><?php echo e($item['pro_name']); ?></td>
				<td><?php echo e(number_format((float) $item['pro_price'], 2)); ?></td>
				<td><?php echo e($item['quantity']); ?></td>
				<td><?php echo e(number_format((float) $item['quantity'] * (float) $item['pro_price'], 2)); ?></td>
			</tr>
			<?php endforeach; ?>
			<tr style="height:40px;vertical-align:bottom;">
				<td colspan="4" style="text-align:right;"><b>Grand Total:</b></td>
				<td><?php echo e(number_format((float) $invoice['total_amount'], 2)); ?></td>
			</tr>
		</table><br /><br />
		<b>Comments:</b> <br /><?php echo e($invoice['comments']); ?>
		<br /><br /><br /><br /><br /><br />
		<p id="signature" style="float:right;display:none;">(Authorized Signatory)</p>
		<p id="footer" style="clear:both;display:none;padding-bottom:20px;text-align:center;">Thank you for your Business!</p>
	</div>
	<input type="button" value="Print Invoice" class="submit_button" onclick="PrintDiv();" />
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
