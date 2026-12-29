<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('manufacturer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid session token.');
        redirectTo('view_products.php');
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
                $d1->execute('DELETE FROM products WHERE pro_id = ?', [(int) $rawId]);
                $deleted++;
            } catch (Throwable $ex) {
                $failed++;
            }
        }
        if ($failed > 0) {
            setFlash('error', 'Cannot delete a product that has been ordered by a retailer.');
        } elseif ($deleted > 0) {
            setFlash('success', 'Products Deleted Successfully.');
        }
        redirectTo('view_products.php');
    }
}

$products = $d1->fetchAll(
    'SELECT products.pro_id, products.pro_name, products.pro_price, products.quantity, unit.unit_name, categories.cat_name
     FROM products
     INNER JOIN categories ON products.pro_cat = categories.cat_id
     INNER JOIN unit ON products.unit = unit.id
     ORDER BY products.pro_id'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>View Products</title>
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
		<h1>View Products</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<table class="table_displayData">
			<tr>
				<th><input type="checkbox" onclick="toggle(this)" /></th>
				<th>Code</th>
				<th>Name</th>
				<th>Price</th>
				<th>Unit</th>
				<th>Category</th>
				<th>Quantity</th>
				<th>Edit</th>
			</tr>
			<?php foreach ($products as $row): ?>
			<tr>
				<td><input type="checkbox" name="chkId[]" value="<?php echo e($row['pro_id']); ?>" /></td>
				<td><?php echo e($row['pro_id']); ?></td>
				<td><?php echo e($row['pro_name']); ?></td>
				<td><?php echo e($row['pro_price']); ?></td>
				<td><?php echo e($row['unit_name']); ?></td>
				<td><?php echo e($row['cat_name']); ?></td>
				<td><?php echo $row['quantity'] === null ? 'N/A' : e($row['quantity']); ?></td>
				<td><a href="edit_product.php?id=<?php echo e($row['pro_id']); ?>"><img src="../images/edit.png" alt="edit" /></a></td>
			</tr>
			<?php endforeach; ?>
		</table>
		<input type="submit" value="Delete" class="submit_button" />
		<a href="add_product.php"><input type="button" value="+ Add Product" class="submit_button" /></a>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
