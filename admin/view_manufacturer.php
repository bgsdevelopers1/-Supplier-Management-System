<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid session token.');
        redirectTo('view_manufacturer.php');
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
                $d1->execute('DELETE FROM manufacturer WHERE man_id = ?', [(int) $rawId]);
                $deleted++;
            } catch (Throwable $ex) {
                $failed++;
            }
        }
        if ($failed > 0) {
            setFlash('error', 'There was a problem deleting manufacturer(s).');
        } elseif ($deleted > 0) {
            setFlash('success', 'Manufacturers Deleted Successfully.');
        }
        redirectTo('view_manufacturer.php');
    }
}

$manufacturers = $d1->fetchAll('SELECT man_id, man_name, man_email, man_phone, username FROM manufacturer ORDER BY man_id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>View Manufacturer</title>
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
		<h1>View Manufacturer</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<table class="table_displayData">
			<tr>
				<th><input type="checkbox" onclick="toggle(this)" /></th>
				<th>Sr. No.</th>
				<th>Name</th>
				<th>Email</th>
				<th>Phone</th>
				<th>Username</th>
				<th>Edit</th>
			</tr>
			<?php $i = 1; foreach ($manufacturers as $row): ?>
			<tr>
				<td><input type="checkbox" name="chkId[]" value="<?php echo e($row['man_id']); ?>" /></td>
				<td><?php echo $i++; ?></td>
				<td><?php echo e($row['man_name']); ?></td>
				<td><?php echo e($row['man_email']); ?></td>
				<td><?php echo e($row['man_phone']); ?></td>
				<td><?php echo e($row['username']); ?></td>
				<td><a href="edit_manufacturer.php?id=<?php echo e($row['man_id']); ?>"><img src="../images/edit.png" alt="edit" /></a></td>
			</tr>
			<?php endforeach; ?>
		</table>
		<input type="submit" value="Delete" class="submit_button" />
		<a href="add_manufacturer.php"><input type="button" value="+ Add Manufacturer" class="submit_button" /></a>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
