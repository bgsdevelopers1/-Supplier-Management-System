<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    setFlash('error', 'Invalid retailer selected.');
    redirectTo('view_retailer.php');
}

$retailerRow = $d1->fetchOne('SELECT retailer_id, username, address, area_id, phone, email FROM retailer WHERE retailer_id = ?', [$id]);
if (!$retailerRow) {
    setFlash('error', 'Retailer not found.');
    redirectTo('view_retailer.php');
}

$areas = $d1->fetchAll('SELECT area_id, area_name, area_code FROM area ORDER BY area_code');
$usernameErr = $phoneErr = $emailErr = $requireErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $usernameInput = trim((string) ($_POST['txtRetailerUname'] ?? ''));
        $areaRaw = (string) ($_POST['cmbAreaCode'] ?? '');
        $phoneInput = trim((string) ($_POST['txtRetailerPhone'] ?? ''));
        $emailInput = trim((string) ($_POST['txtRetailerEmail'] ?? ''));
        $addressInput = trim((string) ($_POST['txtRetailerAddress'] ?? ''));

        $retailerRow['username'] = $usernameInput;
        if (ctype_digit($areaRaw)) {
            $retailerRow['area_id'] = (int) $areaRaw;
        }
        $retailerRow['phone'] = $phoneInput;
        $retailerRow['email'] = $emailInput;
        $retailerRow['address'] = $addressInput;

        $username = $phone = $email = '';
        if ($usernameInput !== '') {
            $res = validate_username($usernameInput);
            if ($res === true) {
                $username = $usernameInput;
            } else {
                $usernameErr = $res;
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
        if ($emailInput !== '') {
            $res = validate_email($emailInput);
            if ($res === true) {
                $email = $emailInput;
            } else {
                $emailErr = $res;
            }
        }

        if ($username !== '' && ctype_digit($areaRaw) && $phone !== '' && $email !== '' && $addressInput !== '') {
            $dup = $d1->fetchOne('SELECT retailer_id FROM retailer WHERE username = ? AND retailer_id != ?', [$username, $id]);
            if ($dup) {
                $usernameErr = '* Username already exists.';
            } else {
                try {
                    $d1->execute(
                        'UPDATE retailer SET username = ?, address = ?, area_id = ?, phone = ?, email = ? WHERE retailer_id = ?',
                        [$username, $addressInput, (int) $areaRaw, $phone, $email, $id]
                    );
                    setFlash('success', 'Retailer Updated Successfully.');
                    redirectTo('view_retailer.php');
                } catch (Throwable $ex) {
                    $requireErr = 'Updating Retailer Failed.';
                }
            }
        } else {
            $requireErr = '* Valid Username, Area Code, Phone, Email & Address are compulsory.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Edit Retailer</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>Edit Retailer</h1>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="retailer:username">Username</label></div>
			<div class="input-box"><input type="text" id="retailer:username" name="txtRetailerUname" placeholder="Username" value="<?php echo e($retailerRow['username']); ?>" required /></div>
			<span class="error_message"><?php echo e($usernameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="retailer:areaCode">Area Code</label></div>
			<div class="input-box">
				<select name="cmbAreaCode" id="retailer:areaCode" required>
					<option value="" disabled>--- Select Area Code ---</option>
					<?php foreach ($areas as $a): ?>
					<option value="<?php echo e($a['area_id']); ?>" <?php echo (int) $retailerRow['area_id'] === (int) $a['area_id'] ? 'selected' : ''; ?>><?php echo e($a['area_code'] . ' (' . $a['area_name'] . ')'); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</li>
		<li>
			<div class="label-block"><label for="retailer:phone">Phone</label></div>
			<div class="input-box"><input type="text" id="retailer:phone" name="txtRetailerPhone" placeholder="Phone" value="<?php echo e($retailerRow['phone']); ?>" required /></div>
			<span class="error_message"><?php echo e($phoneErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="retailer:email">Email</label></div>
			<div class="input-box"><input type="text" id="retailer:email" name="txtRetailerEmail" placeholder="Email" value="<?php echo e($retailerRow['email']); ?>" required /></div>
			<span class="error_message"><?php echo e($emailErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="retailer:address">Address</label></div>
			<div class="input-box"><textarea id="retailer:address" name="txtRetailerAddress" placeholder="Address" required><?php echo e($retailerRow['address']); ?></textarea></div>
		</li>
		<li>
			<input type="submit" value="Update Retailer" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
