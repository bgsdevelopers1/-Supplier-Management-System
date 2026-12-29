<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('retailer');

$retailerId = (int) $_SESSION['retailer_id'];
$requireErr = $oldPasswordErr = $matchErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $oldPassword = (string) ($_POST['txtOldPassword'] ?? '');
        $newPassword = (string) ($_POST['txtNewPassword'] ?? '');
        $confirmPassword = (string) ($_POST['txtConfirmPassword'] ?? '');

        if ($oldPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $requireErr = '* All Fields are required.';
        } else {
            $retailerRow = $d1->fetchOne('SELECT password FROM retailer WHERE retailer_id = ?', [$retailerId]);
            if (!$retailerRow || !verifyPasswordSecure($oldPassword, (string) $retailerRow['password'])) {
                $oldPasswordErr = '* Old Password does not match.';
            } else {
                $validPass = validate_password($newPassword);
                if ($validPass !== true) {
                    $requireErr = $validPass;
                } elseif (strcmp($newPassword, $confirmPassword) !== 0) {
                    $matchErr = '* Passwords do not match.';
                } else {
                    try {
                        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                        $d1->execute('UPDATE retailer SET password = ? WHERE retailer_id = ?', [$hash, $retailerId]);
                        setFlash('success', 'Password Updated Successfully.');
                        redirectTo('change_password.php');
                    } catch (Throwable $ex) {
                        $requireErr = '* Updating Password Failed.';
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Change Password</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_retailer.inc.php';
		include __DIR__ . '/../includes/aside_retailer.inc.php';
	?>
	<section>
		<h1>Change Password</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="oldPassword">Old Password</label></div>
			<div class="input-box"><input type="password" id="oldPassword" name="txtOldPassword" placeholder="Old Password" required /></div>
			<span class="error_message"><?php echo e($oldPasswordErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="newPassword">New Password</label></div>
			<div class="input-box"><input type="password" id="newPassword" name="txtNewPassword" placeholder="New Password" required /></div>
		</li>
		<li>
			<div class="label-block"><label for="confirmPassword">Confirm Password</label></div>
			<div class="input-box"><input type="password" id="confirmPassword" name="txtConfirmPassword" placeholder="Confirm Password" required /></div>
			<span class="error_message"><?php echo e($matchErr); ?></span>
		</li>
		<li>
			<input type="submit" value="Change Password" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
