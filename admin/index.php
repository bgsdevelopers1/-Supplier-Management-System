<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('admin');

$retailers = $d1->fetchAll(
    'SELECT retailer.retailer_id, retailer.username, retailer.phone, retailer.email, retailer.address, area.area_code
     FROM retailer
     INNER JOIN area ON retailer.area_id = area.area_id
     ORDER BY retailer.retailer_id DESC
     LIMIT 5'
);

$manufacturers = $d1->fetchAll(
    'SELECT man_id, man_name, man_email, man_phone, username
     FROM manufacturer
     ORDER BY man_id DESC
     LIMIT 5'
);

$products = $d1->fetchAll(
    'SELECT products.pro_id, products.pro_name, products.pro_price, products.quantity, unit.unit_name, categories.cat_name
     FROM products
     INNER JOIN categories ON products.pro_cat = categories.cat_id
     INNER JOIN unit ON products.unit = unit.id
     ORDER BY products.pro_id DESC
     LIMIT 5'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Admin: Home</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>Welcome Admin</h1>
		<?php echo renderFlash(); ?>
		<article>
			<h2>Recently Added Retailers</h2>
			<table class="table_displayData">
				<tr>
					<th>Sr. No.</th>
					<th>Username</th>
					<th>Area Code</th>
					<th>Phone</th>
					<th>Email</th>
					<th>Address</th>
				</tr>
				<?php $i = 1; foreach ($retailers as $row): ?>
				<tr>
					<td><?php echo $i++; ?></td>
					<td><?php echo e($row['username']); ?></td>
					<td><?php echo e($row['area_code']); ?></td>
					<td><?php echo e($row['phone']); ?></td>
					<td><?php echo e($row['email']); ?></td>
					<td><?php echo e($row['address']); ?></td>
				</tr>
				<?php endforeach; ?>
			</table>
		</article>

		<article>
			<h2>Recently Added Manufacturers</h2>
			<table class="table_displayData">
				<tr>
					<th>Sr. No.</th>
					<th>Name</th>
					<th>Email</th>
					<th>Phone</th>
					<th>Username</th>
				</tr>
				<?php $i = 1; foreach ($manufacturers as $row): ?>
				<tr>
					<td><?php echo $i++; ?></td>
					<td><?php echo e($row['man_name']); ?></td>
					<td><?php echo e($row['man_email']); ?></td>
					<td><?php echo e($row['man_phone']); ?></td>
					<td><?php echo e($row['username']); ?></td>
				</tr>
				<?php endforeach; ?>
			</table>
		</article>

		<article>
			<h2>Recently Added Products</h2>
			<table class="table_displayData">
				<tr>
					<th>Code</th>
					<th>Name</th>
					<th>Price</th>
					<th>Unit</th>
					<th>Category</th>
					<th>Quantity</th>
				</tr>
				<?php foreach ($products as $row): ?>
				<tr>
					<td><?php echo e($row['pro_id']); ?></td>
					<td><?php echo e($row['pro_name']); ?></td>
					<td><?php echo e($row['pro_price']); ?></td>
					<td><?php echo e($row['unit_name']); ?></td>
					<td><?php echo e($row['cat_name']); ?></td>
					<td><?php echo $row['quantity'] === null ? 'N/A' : e($row['quantity']); ?></td>
				</tr>
				<?php endforeach; ?>
			</table>
		</article>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
