<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid session token.');
        redirectTo('view_retailer.php');
    }
    $chkIds = $_POST['chkId'] ?? [];
    if (is_array($chkIds) && !empty($chkIds)) {
        $deleted = 0;
        $failed = 0;
        foreach ($chkIds as $rawId) {
            if (!ctype_digit((string) $rawId)) {
                continue;
            }
            try {
                $d1->execute('DELETE FROM retailer WHERE retailer_id = ?', [(int) $rawId]);
                $deleted++;
            } catch (Throwable $ex) {
                $failed++;
            }
        }
        if ($failed > 0) {
            setFlash('error', 'Cannot delete retailer(s) with existing orders or invoices.');
        } elseif ($deleted > 0) {
            setFlash('success', 'Retailer Deleted Successfully.');
        }
        redirectTo('view_retailer.php');
    }
}

$retailers = $d1->fetchAll(
    'SELECT retailer.retailer_id, retailer.username, retailer.phone, retailer.email, retailer.address, area.area_code
     FROM retailer
     INNER JOIN area ON retailer.area_id = area.area_id
     ORDER BY retailer.retailer_id'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>View Retailer</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
	<script type="text/javascript">
	function toggle(source) {
		var checkboxes = document.getElementsByName('chkId[]');
		for (var i = 0; i < checkboxes.length; i++) {
			checkboxes[i].checked = source.checked;
		}
	}
	</script>
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>View Retailer</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<table class="table_displayData">
			<tr>
				<th><input type="checkbox" onclick="toggle(this)" /></th>
				<th>Sr. No.</th>
				<th>Username</th>
				<th>Area Code</th>
				<th>Phone</th>
				<th>Email</th>
				<th>Address</th>
				<th>Edit</th>
			</tr>
			<?php $i = 1; foreach ($retailers as $row): ?>
			<tr>
				<td><input type="checkbox" name="chkId[]" value="<?php echo e($row['retailer_id']); ?>" /></td>
				<td><?php echo $i++; ?></td>
				<td><?php echo e($row['username']); ?></td>
				<td><?php echo e($row['area_code']); ?></td>
				<td><?php echo e($row['phone']); ?></td>
				<td><?php echo e($row['email']); ?></td>
				<td><?php echo e($row['address']); ?></td>
				<td><a href="edit_retailer.php?id=<?php echo e($row['retailer_id']); ?>"><img src="../images/edit.png" alt="edit" /></a></td>
			</tr>
			<?php endforeach; ?>
		</table>
		<input type="submit" value="Delete" class="submit_button" />
		<a href="add_retailer.php"><input type="button" value="+ Add Retailer" class="submit_button" /></a>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
