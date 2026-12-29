<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('retailer');

$retailerId = (int) $_SESSION['retailer_id'];
$retailerRow = $d1->fetchOne('SELECT retailer_id, phone, email, address FROM retailer WHERE retailer_id = ?', [$retailerId]);
if (!$retailerRow) {
    redirectTo('../logout.php');
}

$phoneErr = $emailErr = $requireErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $phoneInput = trim((string) ($_POST['txtRetailerPhone'] ?? ''));
        $emailInput = trim((string) ($_POST['txtRetailerEmail'] ?? ''));
        $addressInput = trim((string) ($_POST['txtRetailerAddress'] ?? ''));

        $retailerRow['phone'] = $phoneInput;
        $retailerRow['email'] = $emailInput;
        $retailerRow['address'] = $addressInput;

        $phone = $email = '';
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

        if ($phone !== '' && $email !== '' && $addressInput !== '') {
            try {
                $d1->execute(
                    'UPDATE retailer SET phone = ?, email = ?, address = ? WHERE retailer_id = ?',
                    [$phone, $email, $addressInput, $retailerId]
                );
                setFlash('success', 'Profile Updated Successfully.');
                redirectTo('edit_profile.php');
            } catch (Throwable $ex) {
                $requireErr = 'Updating Profile Failed.';
            }
        } else {
            $requireErr = '* Valid Phone number, Email & Address are compulsory.';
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
		include __DIR__ . '/../includes/nav_retailer.inc.php';
		include __DIR__ . '/../includes/aside_retailer.inc.php';
	?>
	<section>
		<h1>Edit Profile</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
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
