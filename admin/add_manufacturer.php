<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('admin');

$name = $email = $phone = $username = $password = '';
$nameErr = $emailErr = $phoneErr = $usernameErr = $passwordErr = $requireErr = '';
$nameHolder = $emailHolder = $phoneHolder = $usernameHolder = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $nameHolder = trim((string) ($_POST['txtManufacturerName'] ?? ''));
        $emailHolder = trim((string) ($_POST['txtManufacturerEmail'] ?? ''));
        $phoneHolder = trim((string) ($_POST['txtManufacturerPhone'] ?? ''));
        $usernameHolder = trim((string) ($_POST['txtManufacturerUname'] ?? ''));
        $rawPassword = (string) ($_POST['txtManufacturerPassword'] ?? '');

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
        if ($usernameHolder !== '') {
            $res = validate_username($usernameHolder);
            if ($res === true) {
                $username = $usernameHolder;
            } else {
                $usernameErr = $res;
            }
        }
        if ($rawPassword !== '') {
            $res = validate_password($rawPassword);
            if ($res === true) {
                $password = $rawPassword;
            } else {
                $passwordErr = $res;
            }
        }

        if ($name !== '' && $email !== '' && $phone !== '' && $username !== '' && $password !== '') {
            $existing = $d1->fetchOne('SELECT man_id FROM manufacturer WHERE username = ?', [$username]);
            if ($existing) {
                $usernameErr = '* Username already exists.';
            } else {
                try {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $d1->execute(
                        'INSERT INTO manufacturer(man_name, man_email, man_phone, username, password) VALUES (?, ?, ?, ?, ?)',
                        [$name, $email, $phone, $username, $hash]
                    );
                    setFlash('success', 'Manufacturer Added Successfully.');
                    redirectTo('add_manufacturer.php');
                } catch (Throwable $ex) {
                    $requireErr = 'Adding Manufacturer Failed.';
                }
            }
        } else {
            $requireErr = '* Valid Name, Email, Phone, Username & Password are compulsory.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Add Manufacturer</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>Add Manufacturer</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="manufacturer:name">Name</label></div>
			<div class="input-box"><input type="text" id="manufacturer:name" name="txtManufacturerName" placeholder="Name" value="<?php echo e($nameHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($nameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="manufacturer:email">Email</label></div>
			<div class="input-box"><input type="text" id="manufacturer:email" name="txtManufacturerEmail" placeholder="Email" value="<?php echo e($emailHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($emailErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="manufacturer:phone">Phone</label></div>
			<div class="input-box"><input type="text" id="manufacturer:phone" name="txtManufacturerPhone" placeholder="Phone" value="<?php echo e($phoneHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($phoneErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="manufacturer:username">Username</label></div>
			<div class="input-box"><input type="text" id="manufacturer:username" name="txtManufacturerUname" placeholder="Username" value="<?php echo e($usernameHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($usernameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="manufacturer:password">Password</label></div>
			<div class="input-box"><input type="password" id="manufacturer:password" name="txtManufacturerPassword" placeholder="Password" required /></div>
			<span class="error_message"><?php echo e($passwordErr); ?></span>
		</li>
		<li>
			<input type="submit" value="Add Manufacturer" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
