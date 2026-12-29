<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('manufacturer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid session token.');
        redirectTo('view_category.php');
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
                $d1->execute('DELETE FROM categories WHERE cat_id = ?', [(int) $rawId]);
                $deleted++;
            } catch (Throwable $ex) {
                $failed++;
            }
        }
        if ($failed > 0) {
            setFlash('error', 'Categories assigned to any product cannot be deleted.');
        } elseif ($deleted > 0) {
            setFlash('success', 'Category Deleted Successfully.');
        }
        redirectTo('view_category.php');
    }
}

$categories = $d1->fetchAll('SELECT * FROM categories ORDER BY cat_id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>View Category</title>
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
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>View Category</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<table class="table_displayData">
			<tr>
				<th><input type="checkbox" onclick="toggle(this)" /></th>
				<th>Sr. No.</th>
				<th>Name</th>
				<th>Description</th>
				<th>Edit</th>
			</tr>
			<?php $i = 1; foreach ($categories as $row): ?>
			<tr>
				<td><input type="checkbox" name="chkId[]" value="<?php echo e($row['cat_id']); ?>" /></td>
				<td><?php echo $i++; ?></td>
				<td><?php echo e($row['cat_name']); ?></td>
				<td><?php echo e($row['cat_details']); ?></td>
				<td><a href="edit_category.php?id=<?php echo e($row['cat_id']); ?>"><img src="../images/edit.png" alt="edit" /></a></td>
			</tr>
			<?php endforeach; ?>
		</table>
		<input type="submit" value="Delete" class="submit_button" />
		<a href="add_category.php"><input type="button" value="+ Add Category" class="submit_button" /></a>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
