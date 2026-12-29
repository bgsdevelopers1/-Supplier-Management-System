<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('admin');

$name = $email = $phone = $address = '';
$nameErr = $emailErr = $phoneErr = $requireErr = '';
$nameHolder = $emailHolder = $phoneHolder = $addressHolder = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $nameHolder = trim((string) ($_POST['txtDistributorName'] ?? ''));
        $emailHolder = trim((string) ($_POST['txtDistributorEmail'] ?? ''));
        $phoneHolder = trim((string) ($_POST['txtDistributorPhone'] ?? ''));
        $addressHolder = trim((string) ($_POST['txtDistributorAddress'] ?? ''));

        if ($nameHolder !== '') {
            $res = validate_name($nameHolder);
            if ($res === true) {
                $name = $nameHolder;
            } else {
                $nameErr = $res;
            }
        }
        if ($emailHolder !== '') {
            $res = validate_email($emailHolder);
            if ($res === true) {
                $email = $emailHolder;
            } else {
                $emailErr = $res;
            }
        }
        if ($phoneHolder !== '') {
            $res = validate_phone($phoneHolder);
            if ($res === true) {
                $phone = $phoneHolder;
            } else {
                $phoneErr = $res;
            }
        }
        $address = $addressHolder;

        if ($name !== '' && $email !== '' && $phone !== '') {
            try {
                $d1->execute(
                    'INSERT INTO distributor(dist_name, dist_email, dist_phone, dist_address) VALUES (?, ?, ?, ?)',
                    [$name, $email, $phone, $address]
                );
                setFlash('success', 'Distributor Added Successfully.');
                redirectTo('add_distributor.php');
            } catch (Throwable $ex) {
                $requireErr = 'Adding Distributor Failed.';
            }
        } else {
            $requireErr = '* Valid Name, Email & Phone Number are compulsory.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Add Distributor</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>Add Distributor</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="distributor:name">Name</label></div>
			<div class="input-box"><input type="text" id="distributor:name" name="txtDistributorName" placeholder="Name" value="<?php echo e($nameHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($nameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="distributor:email">Email</label></div>
			<div class="input-box"><input type="text" id="distributor:email" name="txtDistributorEmail" placeholder="Email" value="<?php echo e($emailHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($emailErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="distributor:phone">Phone</label></div>
			<div class="input-box"><input type="text" id="distributor:phone" name="txtDistributorPhone" placeholder="Phone" value="<?php echo e($phoneHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($phoneErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="distributor:address">Address</label></div>
			<div class="input-box"><textarea id="distributor:address" name="txtDistributorAddress" placeholder="Address"><?php echo e($addressHolder); ?></textarea></div>
		</li>
		<li>
			<input type="submit" value="Add Distributor" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
