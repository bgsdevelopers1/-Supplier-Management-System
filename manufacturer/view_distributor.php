<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('manufacturer');

$distributors = $d1->fetchAll('SELECT * FROM distributor ORDER BY dist_id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>View Distributor</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>View Distributor</h1>
		<table class="table_displayData">
			<tr>
				<th>Sr. No.</th>
				<th>Name</th>
				<th>Email</th>
				<th>Phone</th>
				<th>Address</th>
			</tr>
			<?php $i = 1; foreach ($distributors as $row): ?>
			<tr>
				<td><?php echo $i++; ?></td>
				<td><?php echo e($row['dist_name']); ?></td>
				<td><?php echo e($row['dist_email']); ?></td>
				<td><?php echo e($row['dist_phone']); ?></td>
				<td><?php echo e($row['dist_address']); ?></td>
			</tr>
			<?php endforeach; ?>
		</table>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
