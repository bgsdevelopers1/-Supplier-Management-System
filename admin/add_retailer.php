<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('admin');

$areas = $d1->fetchAll('SELECT area_id, area_name, area_code FROM area ORDER BY area_code');

$username = $password = $areacode = $phone = $email = $address = '';
$usernameErr = $passwordErr = $phoneErr = $emailErr = $requireErr = '';
$usernameHolder = $phoneHolder = $emailHolder = $addressHolder = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $usernameHolder = trim((string) ($_POST['txtRetailerUname'] ?? ''));
        $rawPassword = (string) ($_POST['txtRetailerPassword'] ?? '');
        $areaRaw = (string) ($_POST['cmbAreaCode'] ?? '');
        $phoneHolder = trim((string) ($_POST['txtRetailerPhone'] ?? ''));
        $emailHolder = trim((string) ($_POST['txtRetailerEmail'] ?? ''));
        $addressHolder = trim((string) ($_POST['txtRetailerAddress'] ?? ''));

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
        if ($areaRaw !== '' && ctype_digit($areaRaw)) {
            $areacode = (int) $areaRaw;
        }
        if ($phoneHolder !== '') {
            $res = validate_phone($phoneHolder);
            if ($res === true) {
                $phone = $phoneHolder;
            } else {
                $phoneErr = $res;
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
        $address = $addressHolder;

        if ($username !== '' && $password !== '' && $areacode !== '' && $phone !== '' && $email !== '' && $address !== '') {
            $existing = $d1->fetchOne('SELECT retailer_id FROM retailer WHERE username = ?', [$username]);
            if ($existing) {
                $usernameErr = '* Username already exists.';
            } else {
                try {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $d1->execute(
                        'INSERT INTO retailer(username, password, address, area_id, phone, email) VALUES (?, ?, ?, ?, ?, ?)',
                        [$username, $hash, $address, $areacode, $phone, $email]
                    );
                    setFlash('success', 'Retailer Added Successfully.');
                    redirectTo('add_retailer.php');
                } catch (Throwable $ex) {
                    $requireErr = 'Adding Retailer Failed.';
                }
            }
        } else {
            $requireErr = '* Valid Username, Password, Area Code, Phone, Email & Address are compulsory.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Add Retailer</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>Add Retailer</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="retailer:username">Username</label></div>
			<div class="input-box"><input type="text" id="retailer:username" name="txtRetailerUname" placeholder="Username" value="<?php echo e($usernameHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($usernameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="retailer:password">Password</label></div>
			<div class="input-box"><input type="password" id="retailer:password" name="txtRetailerPassword" placeholder="Password" required /></div>
			<span class="error_message"><?php echo e($passwordErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="retailer:areaCode">Area Code</label></div>
			<div class="input-box">
				<select name="cmbAreaCode" id="retailer:areaCode" required>
					<option value="" disabled <?php echo $areacode === '' ? 'selected' : ''; ?>>--- Select Area Code ---</option>
					<?php foreach ($areas as $a): ?>
					<option value="<?php echo e($a['area_id']); ?>" <?php echo (string) $areacode === (string) $a['area_id'] ? 'selected' : ''; ?>><?php echo e($a['area_code'] . ' (' . $a['area_name'] . ')'); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</li>
		<li>
			<div class="label-block"><label for="retailer:phone">Phone</label></div>
			<div class="input-box"><input type="text" id="retailer:phone" name="txtRetailerPhone" placeholder="Phone" value="<?php echo e($phoneHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($phoneErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="retailer:email">Email</label></div>
			<div class="input-box"><input type="text" id="retailer:email" name="txtRetailerEmail" placeholder="Email" value="<?php echo e($emailHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($emailErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="retailer:address">Address</label></div>
			<div class="input-box"><textarea id="retailer:address" name="txtRetailerAddress" placeholder="Address" required><?php echo e($addressHolder); ?></textarea></div>
		</li>
		<li>
			<input type="submit" value="Add Retailer" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
