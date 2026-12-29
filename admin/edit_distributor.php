<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    setFlash('error', 'Invalid distributor selected.');
    redirectTo('view_distributor.php');
}

$distRow = $d1->fetchOne('SELECT * FROM distributor WHERE dist_id = ?', [$id]);
if (!$distRow) {
    setFlash('error', 'Distributor not found.');
    redirectTo('view_distributor.php');
}

$nameErr = $emailErr = $phoneErr = $requireErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $nameInput = trim((string) ($_POST['txtDistributorName'] ?? ''));
        $emailInput = trim((string) ($_POST['txtDistributorEmail'] ?? ''));
        $phoneInput = trim((string) ($_POST['txtDistributorPhone'] ?? ''));
        $addressInput = trim((string) ($_POST['txtDistributorAddress'] ?? ''));

        $distRow['dist_name'] = $nameInput;
        $distRow['dist_email'] = $emailInput;
        $distRow['dist_phone'] = $phoneInput;
        $distRow['dist_address'] = $addressInput;

        $name = $email = $phone = '';
        if ($nameInput !== '') {
            $res = validate_name($nameInput);
            if ($res === true) {
                $name = $nameInput;
            } else {
                $nameErr = $res;
            }
        }
        if ($emailInput !== '') {
            $res = validate_email($emailInput);
            if ($res === true) {
                $email = $emailInput;
            } else {
                $emailErr = $res;
            }
        }
        if ($phoneInput !== '') {
            $res = validate_phone($phoneInput);
            if ($res === true) {
                $phone = $phoneInput;
            } else {
                $phoneErr = $res;
            }
        }

        if ($name !== '' && $email !== '' && $phone !== '') {
            try {
                $d1->execute(
                    'UPDATE distributor SET dist_name = ?, dist_email = ?, dist_phone = ?, dist_address = ? WHERE dist_id = ?',
                    [$name, $email, $phone, $addressInput, $id]
                );
                setFlash('success', 'Distributor Details Updated Successfully.');
                redirectTo('view_distributor.php');
            } catch (Throwable $ex) {
                $requireErr = 'Updating Distributor Failed.';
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
	<title>Edit Distributor</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>Edit Distributor</h1>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="distributor:name">Name</label></div>
			<div class="input-box"><input type="text" id="distributor:name" name="txtDistributorName" placeholder="Name" value="<?php echo e($distRow['dist_name']); ?>" required /></div>
			<span class="error_message"><?php echo e($nameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="distributor:email">Email</label></div>
			<div class="input-box"><input type="text" id="distributor:email" name="txtDistributorEmail" placeholder="Email" value="<?php echo e($distRow['dist_email']); ?>" required /></div>
			<span class="error_message"><?php echo e($emailErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="distributor:phone">Phone</label></div>
			<div class="input-box"><input type="text" id="distributor:phone" name="txtDistributorPhone" placeholder="Phone" value="<?php echo e($distRow['dist_phone']); ?>" required /></div>
			<span class="error_message"><?php echo e($phoneErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="distributor:address">Address</label></div>
			<div class="input-box"><textarea id="distributor:address" name="txtDistributorAddress" placeholder="Address"><?php echo e($distRow['dist_address']); ?></textarea></div>
		</li>
		<li>
			<input type="submit" value="Update Distributor" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
