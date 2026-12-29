<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('manufacturer');

$requireErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } elseif (isset($_POST['txtQuantity']) && is_array($_POST['txtQuantity'])) {
        $batch = [];
        foreach ($_POST['txtQuantity'] as $key => $val) {
            $proId = (string) $key;
            $qtyStr = trim((string) $val);
            if (!ctype_digit($proId)) {
                continue;
            }
            if (!ctype_digit($qtyStr)) {
                $requireErr = '* All quantities must be non-negative whole numbers.';
                break;
            }
            $batch[] = [
                'sql' => 'UPDATE products SET quantity = ? WHERE pro_id = ? AND quantity IS NOT NULL',
                'params' => [(int) $qtyStr, (int) $proId],
            ];
        }
        if ($requireErr === '' && !empty($batch)) {
            try {
                $d1->batch($batch);
                setFlash('success', 'Stock Updated Successfully.');
                redirectTo('manage_stock.php');
            } catch (Throwable $ex) {
                $requireErr = 'Updating Stock Failed.';
            }
        }
    }
}

$products = $d1->fetchAll(
    'SELECT products.pro_id, products.pro_name, products.quantity, unit.unit_name
     FROM products
     INNER JOIN unit ON products.unit = unit.id
     WHERE products.quantity IS NOT NULL
     ORDER BY products.pro_id'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Manage Stock</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Manage Stock</h1>
		<?php echo renderFlash(); ?>
		<?php if ($requireErr !== ''): ?><div class="error_message"><?php echo e($requireErr); ?></div><?php endif; ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<table class="table_displayData" style="margin-top:20px;">
			<tr>
				<th>Product ID</th>
				<th>Name</th>
				<th>Unit</th>
				<th>Quantity</th>
			</tr>
			<?php foreach ($products as $row): ?>
			<tr>
				<td><?php echo e($row['pro_id']); ?></td>
				<td><?php echo e($row['pro_name']); ?></td>
				<td><?php echo e($row['unit_name']); ?></td>
				<td><input type="number" min="0" name="txtQuantity[<?php echo e($row['pro_id']); ?>]" value="<?php echo e($row['quantity']); ?>" size="10" required /></td>
			</tr>
			<?php endforeach; ?>
		</table>
			<input id="btnSubmit" type="submit" value="Update Stock" class="submit_button" />
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
