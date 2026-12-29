<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('manufacturer');

$error = '';
$retailers = $d1->fetchAll(
    'SELECT retailer.retailer_id, area.area_code, area.area_name
     FROM retailer
     INNER JOIN area ON retailer.area_id = area.area_id
     ORDER BY area.area_code'
);

$orders = [];
$baseSql = 'SELECT orders.order_id, orders.date, orders.approved, orders.status, orders.total_amount, area.area_code
            FROM orders
            INNER JOIN retailer ON orders.retailer_id = retailer.retailer_id
            INNER JOIN area ON retailer.area_id = area.area_id ';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = '* Invalid session token.';
    } else {
        $filter = (string) ($_POST['cmbFilter'] ?? '');
        if ($filter === 'id' && !empty($_POST['txtId'])) {
            $idInput = trim((string) $_POST['txtId']);
            if (validate_number($idInput) === true) {
                $orders = $d1->fetchAll($baseSql . 'WHERE orders.order_id = ?', [(int) $idInput]);
                if (empty($orders)) {
                    $error = '* No order was found with this ID.';
                }
            } else {
                $error = '* Invalid ID.';
            }
        } elseif ($filter === 'retailer' && !empty($_POST['cmbRetailer']) && ctype_digit((string) $_POST['cmbRetailer'])) {
            $orders = $d1->fetchAll(
                $baseSql . 'WHERE orders.retailer_id = ? ORDER BY orders.approved, orders.status, orders.order_id DESC',
                [(int) $_POST['cmbRetailer']]
            );
            if (empty($orders)) {
                $error = '* No order was found for the selected Retailer.';
            }
        } elseif ($filter === 'date' && !empty($_POST['txtDate'])) {
            $orders = $d1->fetchAll($baseSql . 'WHERE orders.date = ? ORDER BY orders.order_id DESC', [trim((string) $_POST['txtDate'])]);
            if (empty($orders)) {
                $error = '* No order was found with the selected Date.';
            }
        } elseif ($filter === 'status' && !empty($_POST['cmbStatus'])) {
            $status = ($_POST['cmbStatus'] === 'zero') ? 0 : 1;
            $orders = $d1->fetchAll($baseSql . 'WHERE orders.status = ? ORDER BY orders.approved, orders.order_id DESC', [$status]);
            if (empty($orders)) {
                $error = '* No order was found.';
            }
        } elseif ($filter === 'approved' && !empty($_POST['cmbApproved'])) {
            $approved = ($_POST['cmbApproved'] === 'zero') ? 0 : 1;
            $orders = $d1->fetchAll($baseSql . 'WHERE orders.approved = ? ORDER BY orders.order_id DESC', [$approved]);
            if (empty($orders)) {
                $error = '* No order was found.';
            }
        } else {
            $error = '* Please choose a filter and enter search criteria.';
        }
    }
} else {
    $orders = $d1->fetchAll($baseSql . 'ORDER BY orders.approved, orders.status, orders.order_id DESC');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>View Orders</title>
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
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Orders</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
			Search By:
			<div class="input-box">
			<select name="cmbFilter" id="cmbFilter">
				<option value="" disabled selected>-- Search By --</option>
				<option value="id">Id</option>
				<option value="retailer">Retailer</option>
				<option value="date">Date</option>
				<option value="status">Status</option>
				<option value="approved">Approval</option>
			</select>
			</div>

			<div class="input-box"><input type="text" name="txtId" id="txtId" style="display:none;" /></div>
			<div class="input-box">
			<select name="cmbRetailer" id="cmbRetailer" style="display:none;">
				<option value="" disabled selected>-- Select Retailer --</option>
				<?php foreach ($retailers as $r): ?>
				<option value="<?php echo e($r['retailer_id']); ?>"><?php echo e($r['area_code'] . ' (' . $r['area_name'] . ')'); ?></option>
				<?php endforeach; ?>
			</select>
			</div>
			<div class="input-box"><input type="text" id="datepicker" name="txtDate" style="display:none;" /></div>
			<div class="input-box">
			<select name="cmbStatus" id="cmbStatus" style="display:none;">
				<option value="" disabled selected>-- Select Option --</option>
				<option value="zero">Pending</option>
				<option value="1">Completed</option>
			</select>
			</div>
			<div class="input-box">
			<select name="cmbApproved" id="cmbApproved" style="display:none;">
				<option value="" disabled selected>-- Select Option --</option>
				<option value="zero">Not Approved</option>
				<option value="1">Approved</option>
			</select>
			</div>

			<input type="submit" class="submit_button" value="Search" />
			<a href="view_orders.php"><input type="button" class="submit_button" value="Reset" /></a>
			<span class="error_message"><?php echo e($error); ?></span>
		</form>

		<table class="table_displayData" style="margin-top:20px;">
			<tr>
				<th>Order ID</th>
				<th>Retailer</th>
				<th>Date</th>
				<th>Approved Status</th>
				<th>Order Status</th>
				<th>Details</th>
				<th>Confirm</th>
				<th>Generate Invoice</th>
			</tr>
			<?php foreach ($orders as $row): ?>
			<tr>
				<td><?php echo e($row['order_id']); ?></td>
				<td><?php echo e($row['area_code']); ?></td>
				<td><?php echo e(date('d-m-Y', strtotime((string) $row['date']))); ?></td>
				<td><?php echo (int) $row['approved'] === 0 ? 'Not Approved' : 'Approved'; ?></td>
				<td><?php echo (int) $row['status'] === 0 ? 'Pending' : 'Completed'; ?></td>
				<td><a href="view_order_items.php?id=<?php echo e($row['order_id']); ?>">Details</a></td>
				<td>
					<?php if ((int) $row['approved'] === 0): ?>
						<a href="confirm_order.php?id=<?php echo e($row['order_id']); ?>">Confirm</a>
					<?php endif; ?>
				</td>
				<td>
					<?php if ((int) $row['approved'] === 1 && (int) $row['status'] === 0): ?>
						<a href="generate_invoice.php?id=<?php echo e($row['order_id']); ?>">+ Invoice</a>
					<?php endif; ?>
				</td>
			</tr>
			<?php endforeach; ?>
		</table>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
	<script type="text/javascript">
		$('#cmbFilter').change(function() {
			var selected = $(this).val();
			$('#txtId, #cmbRetailer, #datepicker, #cmbStatus, #cmbApproved').hide();
			if (selected === "id") $('#txtId').show();
			else if (selected === "retailer") $('#cmbRetailer').show();
			else if (selected === "date") $('#datepicker').show();
			else if (selected === "status") $('#cmbStatus').show();
			else if (selected === "approved") $('#cmbApproved').show();
		});
	</script>
</body>
</html>
