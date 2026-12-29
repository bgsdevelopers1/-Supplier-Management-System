<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('manufacturer');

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
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>View Retailer</h1>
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
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
