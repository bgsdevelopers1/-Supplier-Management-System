<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('retailer');

$products = $d1->fetchAll(
    'SELECT products.pro_id, products.pro_name, products.pro_price, unit.unit_name, categories.cat_name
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
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_retailer.inc.php';
		include __DIR__ . '/../includes/aside_retailer.inc.php';
	?>
	<section>
		<h1>View Products</h1>
		<table class="table_displayData">
			<tr>
				<th>ID</th>
				<th>Name</th>
				<th>Price</th>
				<th>Unit</th>
				<th>Category</th>
			</tr>
			<?php foreach ($products as $row): ?>
			<tr>
				<td><?php echo e($row['pro_id']); ?></td>
				<td><?php echo e($row['pro_name']); ?></td>
				<td><?php echo e($row['pro_price']); ?></td>
				<td><?php echo e($row['unit_name']); ?></td>
				<td><?php echo e($row['cat_name']); ?></td>
			</tr>
			<?php endforeach; ?>
		</table>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
