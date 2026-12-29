<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('manufacturer');

$manId = (int) $_SESSION['manufacturer_id'];
$manRow = $d1->fetchOne('SELECT man_id, man_name, man_email, man_phone FROM manufacturer WHERE man_id = ?', [$manId]);
if (!$manRow) {
    redirectTo('../logout.php');
}

$nameErr = $phoneErr = $emailErr = $requireErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $nameInput = trim((string) ($_POST['txtManufacturerName'] ?? ''));
        $emailInput = trim((string) ($_POST['txtManufacturerEmail'] ?? ''));
        $phoneInput = trim((string) ($_POST['txtManufacturerPhone'] ?? ''));

        $manRow['man_name'] = $nameInput;
        $manRow['man_email'] = $emailInput;
        $manRow['man_phone'] = $phoneInput;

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
                    'UPDATE manufacturer SET man_name = ?, man_email = ?, man_phone = ? WHERE man_id = ?',
                    [$name, $email, $phone, $manId]
                );
                setFlash('success', 'Profile Updated Successfully.');
                redirectTo('edit_profile.php');
            } catch (Throwable $ex) {
                $requireErr = 'Updating Profile Failed.';
            }
        } else {
            $requireErr = '* Valid Name, Email & Phone are compulsory.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Edit Profile</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Edit Profile</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="manufacturer:name">Name</label></div>
			<div class="input-box"><input type="text" id="manufacturer:name" name="txtManufacturerName" placeholder="Name" value="<?php echo e($manRow['man_name']); ?>" required /></div>
			<span class="error_message"><?php echo e($nameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="manufacturer:email">Email</label></div>
			<div class="input-box"><input type="text" id="manufacturer:email" name="txtManufacturerEmail" placeholder="Email" value="<?php echo e($manRow['man_email']); ?>" required /></div>
			<span class="error_message"><?php echo e($emailErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="manufacturer:phone">Phone</label></div>
			<div class="input-box"><input type="text" id="manufacturer:phone" name="txtManufacturerPhone" placeholder="Phone" value="<?php echo e($manRow['man_phone']); ?>" required /></div>
			<span class="error_message"><?php echo e($phoneErr); ?></span>
		</li>
		<li>
			<a href="change_password.php"><input type="button" value="Change Password" class="submit_button" /></a>
			<input type="submit" value="Update Profile" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
