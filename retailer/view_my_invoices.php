<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('retailer');

$retailerId = (int) $_SESSION['retailer_id'];
$error = '';
$invoices = [];

$baseSql = 'SELECT invoice.invoice_id, invoice.order_id, invoice.date, invoice.total_amount
            FROM invoice
            WHERE invoice.retailer_id = ? ';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = '* Invalid session token.';
    } else {
        $filter = (string) ($_POST['cmbFilter'] ?? '');
        if ($filter === 'invoiceId' && !empty($_POST['txtInvoiceId'])) {
            $idInput = trim((string) $_POST['txtInvoiceId']);
            if (validate_number($idInput) === true) {
                $invoices = $d1->fetchAll($baseSql . 'AND invoice.invoice_id = ?', [$retailerId, (int) $idInput]);
                if (empty($invoices)) {
                    $error = '* No invoice was found with this ID.';
                }
            } else {
                $error = '* Invalid ID.';
            }
        } elseif ($filter === 'orderId' && !empty($_POST['txtOrderId'])) {
            $idInput = trim((string) $_POST['txtOrderId']);
            if (validate_number($idInput) === true) {
                $invoices = $d1->fetchAll($baseSql . 'AND invoice.order_id = ?', [$retailerId, (int) $idInput]);
                if (empty($invoices)) {
                    $error = '* No invoice was found with this Order ID.';
                }
            } else {
                $error = '* Invalid ID.';
            }
        } elseif ($filter === 'date' && !empty($_POST['txtDate'])) {
            $invoices = $d1->fetchAll(
                $baseSql . 'AND invoice.date = ? ORDER BY invoice.invoice_id DESC',
                [$retailerId, trim((string) $_POST['txtDate'])]
            );
            if (empty($invoices)) {
                $error = '* No invoice was found with the selected Date.';
            }
        } else {
            $error = '* Please choose a filter and enter search criteria.';
        }
    }
} else {
    $invoices = $d1->fetchAll($baseSql . 'ORDER BY invoice.invoice_id DESC', [$retailerId]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>View Invoices</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
	<link rel="stylesheet" href="css/smoothness/jquery-ui.css" />
	<script type="text/javascript" src="../includes/jquery.js"></script>
	<script type="text/javascript" src="js/jquery-ui.js"></script>
	<script type="text/javascript">
	$(function() {
		$("#datepicker").datepicker({
			changeMonth: true,
			changeYear: true,
			yearRange: "-10:+5",
			dateFormat: "yy-mm-dd"
		});
	});
	</script>
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_retailer.inc.php';
		include __DIR__ . '/../includes/aside_retailer.inc.php';
	?>
	<section>
		<h1>Invoices</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		Search By:
		<div class="input-box">
		<select name="cmbFilter" id="cmbFilter">
			<option value="" disabled selected>-- Search By --</option>
			<option value="invoiceId">Invoice Id</option>
			<option value="orderId">Order ID</option>
			<option value="date">Date</option>
		</select>
		</div>

		<div class="input-box"><input type="text" name="txtInvoiceId" id="txtInvoiceId" style="display:none;" /></div>
		<div class="input-box"><input type="text" name="txtOrderId" id="txtOrderId" style="display:none;" /></div>
		<div class="input-box"><input type="text" id="datepicker" name="txtDate" style="display:none;" /></div>
		<input type="submit" class="submit_button" value="Search" />
		<a href="view_my_invoices.php"><input type="button" class="submit_button" value="Reset" /></a>
		<span class="error_message"><?php echo e($error); ?></span>
		</form>

		<table class="table_displayData" style="margin-top:20px;">
			<tr>
				<th>Invoice ID</th>
				<th>Date</th>
				<th>Order ID</th>
				<th>Total Amount</th>
				<th>Details</th>
			</tr>
			<?php foreach ($invoices as $row): ?>
			<tr>
				<td><?php echo e($row['invoice_id']); ?></td>
				<td><?php echo e(date('d-m-Y', strtotime((string) $row['date']))); ?></td>
				<td><?php echo e($row['order_id']); ?></td>
				<td><?php echo e(number_format((float) $row['total_amount'], 2)); ?></td>
				<td><a href="view_invoice_items.php?id=<?php echo e($row['invoice_id']); ?>">Details</a></td>
			</tr>
			<?php endforeach; ?>
		</table>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
	<script type="text/javascript">
		$('#cmbFilter').change(function() {
			var selected = $(this).val();
			$('#txtInvoiceId, #txtOrderId, #datepicker').hide();
			if (selected === "invoiceId") $('#txtInvoiceId').show();
			else if (selected === "orderId") $('#txtOrderId').show();
			else if (selected === "date") $('#datepicker').show();
		});
	</script>
</body>
</html>
