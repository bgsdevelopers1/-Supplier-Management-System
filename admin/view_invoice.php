<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('admin');

$error = '';
$retailers = $d1->fetchAll(
    'SELECT retailer.retailer_id, area.area_code, area.area_name
     FROM retailer
     INNER JOIN area ON retailer.area_id = area.area_id
     ORDER BY area.area_code'
);

$invoices = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = '* Invalid session token.';
    } else {
        $filter = (string) ($_POST['cmbFilter'] ?? '');
        $baseSql = 'SELECT invoice.invoice_id, invoice.order_id, invoice.date, invoice.total_amount, area.area_code
                    FROM invoice
                    INNER JOIN retailer ON invoice.retailer_id = retailer.retailer_id
                    INNER JOIN area ON retailer.area_id = area.area_id ';

        if ($filter === 'invoiceId' && !empty($_POST['txtInvoiceId'])) {
            $idInput = trim((string) $_POST['txtInvoiceId']);
            if (validate_number($idInput) === true) {
                $invoices = $d1->fetchAll($baseSql . 'WHERE invoice.invoice_id = ?', [(int) $idInput]);
                if (empty($invoices)) {
                    $error = '* No invoice was found with this ID.';
                }
            } else {
                $error = '* Invalid ID.';
            }
        } elseif ($filter === 'orderId' && !empty($_POST['txtOrderId'])) {
            $idInput = trim((string) $_POST['txtOrderId']);
            if (validate_number($idInput) === true) {
                $invoices = $d1->fetchAll($baseSql . 'WHERE invoice.order_id = ?', [(int) $idInput]);
                if (empty($invoices)) {
                    $error = '* No invoice was found with this Order ID.';
                }
            } else {
                $error = '* Invalid ID.';
            }
        } elseif ($filter === 'retailer' && !empty($_POST['cmbRetailer']) && ctype_digit((string) $_POST['cmbRetailer'])) {
            $invoices = $d1->fetchAll(
                $baseSql . 'WHERE invoice.retailer_id = ? ORDER BY invoice.invoice_id DESC',
                [(int) $_POST['cmbRetailer']]
            );
            if (empty($invoices)) {
                $error = '* No invoice was found for the selected Retailer.';
            }
        } elseif ($filter === 'date' && !empty($_POST['txtDate'])) {
            $dateInput = trim((string) $_POST['txtDate']);
            $invoices = $d1->fetchAll($baseSql . 'WHERE invoice.date = ? ORDER BY invoice.invoice_id DESC', [$dateInput]);
            if (empty($invoices)) {
                $error = '* No invoice was found with the selected Date.';
            }
        } else {
            $error = '* Please choose a filter and enter search criteria.';
        }
    }
} else {
    $invoices = $d1->fetchAll(
        'SELECT invoice.invoice_id, invoice.order_id, invoice.date, invoice.total_amount, area.area_code
         FROM invoice
         INNER JOIN retailer ON invoice.retailer_id = retailer.retailer_id
         INNER JOIN area ON retailer.area_id = area.area_id
         ORDER BY invoice.invoice_id DESC'
    );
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
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>Invoices</h1>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		Search By:
		<div class="input-box">
		<select name="cmbFilter" id="cmbFilter">
			<option value="" disabled selected>-- Search By --</option>
			<option value="invoiceId">Invoice Id</option>
			<option value="orderId">Order ID</option>
			<option value="retailer">Retailer</option>
			<option value="date">Date</option>
		</select>
		</div>

		<div class="input-box"><input type="text" name="txtInvoiceId" id="txtInvoiceId" style="display:none;" /></div>
		<div class="input-box"><input type="text" name="txtOrderId" id="txtOrderId" style="display:none;" /></div>
		<div class="input-box">
		<select name="cmbRetailer" id="cmbRetailer" style="display:none;">
			<option value="" disabled selected>-- Select Retailer --</option>
			<?php foreach ($retailers as $r): ?>
			<option value="<?php echo e($r['retailer_id']); ?>"><?php echo e($r['area_code'] . ' (' . $r['area_name'] . ')'); ?></option>
			<?php endforeach; ?>
		</select>
		</div>
		<div class="input-box"><input type="text" id="datepicker" name="txtDate" style="display:none;" /></div>
		<input type="submit" class="submit_button" value="Search" />
		<a href="view_invoice.php"><input type="button" class="submit_button" value="Reset" /></a>
		<span class="error_message"><?php echo e($error); ?></span>
		</form>

		<table class="table_displayData" style="margin-top:20px;">
			<tr>
				<th>Invoice ID</th>
				<th>Retailer</th>
				<th>Date</th>
				<th>Order ID</th>
				<th>Total Amount</th>
				<th>Details</th>
			</tr>
			<?php foreach ($invoices as $row): ?>
			<tr>
				<td><?php echo e($row['invoice_id']); ?></td>
				<td><?php echo e($row['area_code']); ?></td>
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
			$('#txtInvoiceId, #txtOrderId, #datepicker, #cmbRetailer').hide();
			if (selected === "invoiceId") $('#txtInvoiceId').show();
			else if (selected === "orderId") $('#txtOrderId').show();
			else if (selected === "retailer") $('#cmbRetailer').show();
			else if (selected === "date") $('#datepicker').show();
		});
	</script>
</body>
</html>
