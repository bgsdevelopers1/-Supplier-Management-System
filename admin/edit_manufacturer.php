<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    setFlash('error', 'Invalid manufacturer selected.');
    redirectTo('view_manufacturer.php');
}

$manRow = $d1->fetchOne('SELECT man_id, man_name, man_email, man_phone, username FROM manufacturer WHERE man_id = ?', [$id]);
if (!$manRow) {
    setFlash('error', 'Manufacturer not found.');
    redirectTo('view_manufacturer.php');
}

$nameErr = $emailErr = $phoneErr = $usernameErr = $requireErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $nameInput = trim((string) ($_POST['txtManufacturerName'] ?? ''));
        $emailInput = trim((string) ($_POST['txtManufacturerEmail'] ?? ''));
        $phoneInput = trim((string) ($_POST['txtManufacturerPhone'] ?? ''));
        $usernameInput = trim((string) ($_POST['txtManufacturerUname'] ?? ''));

        $manRow['man_name'] = $nameInput;
        $manRow['man_email'] = $emailInput;
        $manRow['man_phone'] = $phoneInput;
        $manRow['username'] = $usernameInput;

        $name = $email = $phone = $username = '';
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
        if ($usernameInput !== '') {
            $res = validate_username($usernameInput);
            if ($res === true) {
                $username = $usernameInput;
            } else {
                $usernameErr = $res;
            }
        }

        if ($name !== '' && $email !== '' && $phone !== '' && $username !== '') {
            $dup = $d1->fetchOne('SELECT man_id FROM manufacturer WHERE username = ? AND man_id != ?', [$username, $id]);
            if ($dup) {
                $usernameErr = '* Username already exists.';
            } else {
                try {
                    $d1->execute(
                        'UPDATE manufacturer SET man_name = ?, man_email = ?, man_phone = ?, username = ? WHERE man_id = ?',
                        [$name, $email, $phone, $username, $id]
                    );
                    setFlash('success', 'Manufacturer Details Updated Successfully.');
                    redirectTo('view_manufacturer.php');
                } catch (Throwable $ex) {
                    $requireErr = 'Updating Manufacturer Failed.';
                }
            }
        } else {
            $requireErr = '* Valid Name, Email, Phone & Username are compulsory.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Edit Manufacturer</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>Edit Manufacturer</h1>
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
			<div class="label-block"><label for="manufacturer:username">Username</label></div>
			<div class="input-box"><input type="text" id="manufacturer:username" name="txtManufacturerUname" placeholder="Username" value="<?php echo e($manRow['username']); ?>" required /></div>
			<span class="error_message"><?php echo e($usernameErr); ?></span>
		</li>
		<li>
			<input type="submit" value="Update Manufacturer" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
