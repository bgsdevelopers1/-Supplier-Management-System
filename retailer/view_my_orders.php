<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('retailer');

$retailerId = (int) $_SESSION['retailer_id'];
$error = '';
$orders = [];

$baseSql = 'SELECT order_id, date, approved, status, total_amount FROM orders WHERE retailer_id = ? ';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = '* Invalid session token.';
    } else {
        $filter = (string) ($_POST['cmbFilter'] ?? '');
        if ($filter === 'id' && !empty($_POST['txtId'])) {
            $idInput = trim((string) $_POST['txtId']);
            if (validate_number($idInput) === true) {
                $orders = $d1->fetchAll($baseSql . 'AND order_id = ?', [$retailerId, (int) $idInput]);
                if (empty($orders)) {
                    $error = '* No order was found with this ID.';
                }
            } else {
                $error = '* Invalid ID.';
            }
        } elseif ($filter === 'date' && !empty($_POST['txtDate'])) {
            $orders = $d1->fetchAll(
                $baseSql . 'AND date = ? ORDER BY order_id DESC',
                [$retailerId, trim((string) $_POST['txtDate'])]
            );
            if (empty($orders)) {
                $error = '* No order was found with the selected Date.';
            }
        } elseif ($filter === 'status' && !empty($_POST['cmbStatus'])) {
            $status = ($_POST['cmbStatus'] === 'zero') ? 0 : 1;
            $orders = $d1->fetchAll(
                $baseSql . 'AND status = ? ORDER BY approved, order_id DESC',
                [$retailerId, $status]
            );
            if (empty($orders)) {
                $error = '* No order was found.';
            }
        } elseif ($filter === 'approved' && !empty($_POST['cmbApproved'])) {
            $approved = ($_POST['cmbApproved'] === 'zero') ? 0 : 1;
            $orders = $d1->fetchAll(
                $baseSql . 'AND approved = ? ORDER BY order_id DESC',
                [$retailerId, $approved]
            );
            if (empty($orders)) {
                $error = '* No order was found.';
            }
        } else {
            $error = '* Please choose a filter and enter search criteria.';
        }
    }
} else {
    $orders = $d1->fetchAll($baseSql . 'ORDER BY order_id DESC', [$retailerId]);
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
		include __DIR__ . '/../includes/nav_retailer.inc.php';
		include __DIR__ . '/../includes/aside_retailer.inc.php';
	?>
	<section>
		<h1>My Orders</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
			Search By:
			<div class="input-box">
			<select name="cmbFilter" id="cmbFilter">
				<option value="" disabled selected>-- Search By --</option>
				<option value="id">Id</option>
				<option value="date">Date</option>
				<option value="status">Status</option>
				<option value="approved">Approval</option>
			</select>
			</div>

			<div class="input-box"><input type="text" name="txtId" id="txtId" style="display:none;" /></div>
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
			<a href="view_my_orders.php"><input type="button" class="submit_button" value="Reset" /></a>
			<span class="error_message"><?php echo e($error); ?></span>
		</form>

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
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
	<script type="text/javascript">
		$('#cmbFilter').change(function() {
			var selected = $(this).val();
			$('#txtId, #datepicker, #cmbStatus, #cmbApproved').hide();
			if (selected === "id") $('#txtId').show();
			else if (selected === "date") $('#datepicker').show();
			else if (selected === "status") $('#cmbStatus').show();
			else if (selected === "approved") $('#cmbApproved').show();
		});
	</script>
</body>
</html>
