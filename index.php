<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
initSecureSession();

$reqErr = '';
$loginErr = '';
$selectedType = '';
$enteredUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredUsername = trim((string) ($_POST['txtUsername'] ?? ''));
    $password = (string) ($_POST['txtPassword'] ?? '');
    $loginType = (string) ($_POST['login_type'] ?? '');
    $selectedType = $loginType;

    if (!verifyCsrf()) {
        $reqErr = '* Invalid session token. Please refresh and try again.';
    } elseif ($enteredUsername === '' || $password === '' || $loginType === '') {
        $reqErr = '* All fields are required.';
    } else {
        if ($loginType === 'retailer') {
            $row = $d1->fetchOne(
                'SELECT retailer_id, username, password FROM retailer WHERE username = ?',
                [$enteredUsername]
            );
            if ($row && verifyPasswordSecure($password, (string) $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['sessLogin_type'] = 'retailer';
                $_SESSION['retailer_id'] = (int) $row['retailer_id'];
                $_SESSION['sessUsername'] = (string) $row['username'];
                $_SESSION['retailer_login'] = true;
                redirectTo('retailer/index.php');
            } else {
                $loginErr = '* Username or Password is incorrect.';
            }
        } elseif ($loginType === 'manufacturer') {
            $row = $d1->fetchOne(
                'SELECT man_id, username, password FROM manufacturer WHERE username = ?',
                [$enteredUsername]
            );
            if ($row && verifyPasswordSecure($password, (string) $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['sessLogin_type'] = 'manufacturer';
                $_SESSION['manufacturer_id'] = (int) $row['man_id'];
                $_SESSION['sessUsername'] = (string) $row['username'];
                $_SESSION['manufacturer_login'] = true;
                redirectTo('manufacturer/index.php');
            } else {
                $loginErr = '* Username or Password is incorrect.';
            }
        } elseif ($loginType === 'admin') {
            $row = $d1->fetchOne(
                'SELECT id, username, password FROM admin WHERE username = ?',
                [$enteredUsername]
            );
            if ($row && verifyPasswordSecure($password, (string) $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['sessLogin_type'] = 'admin';
                $_SESSION['admin_id'] = (int) $row['id'];
                $_SESSION['sessUsername'] = (string) $row['username'];
                $_SESSION['admin_login'] = true;
                redirectTo('admin/index.php');
            } else {
                $loginErr = '* Username or Password is incorrect.';
            }
        } else {
            $reqErr = '* Please select a valid login type.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Login - Supply Chain Management</title>
	<link rel="stylesheet" href="includes/main_style.css" />
</head>
<body class="login-box">
	<h1>LOGIN</h1>
	<form action="" method="POST" class="login-form">
	<?php echo csrfField(); ?>
	<ul class="form-list">
	<li>
		<div class="label-block"><label for="login:username">Username</label></div>
		<div class="input-box"><input type="text" id="login:username" name="txtUsername" placeholder="Username" value="<?php echo e($enteredUsername); ?>" required /></div>
	</li>
	<li>
		<div class="label-block"><label for="login:password">Password</label></div>
		<div class="input-box"><input type="password" id="login:password" name="txtPassword" placeholder="Password" required /></div>
	</li>
	<li>
		<div class="label-block"><label for="login:type">Login Type</label></div>
		<div class="input-box">
		<select name="login_type" id="login:type" required>
		<option value="" disabled <?php echo $selectedType === '' ? 'selected' : ''; ?>>-- Select Type --</option>
		<option value="retailer" <?php echo $selectedType === 'retailer' ? 'selected' : ''; ?>>Retailer</option>
		<option value="manufacturer" <?php echo $selectedType === 'manufacturer' ? 'selected' : ''; ?>>Manufacturer</option>
		<option value="admin" <?php echo $selectedType === 'admin' ? 'selected' : ''; ?>>Admin</option>
		</select>
		</div>
	</li>
	<li>
		<input type="submit" value="Login" class="submit_button" />
		<span class="error_message"><?php echo e($loginErr); echo e($reqErr); ?></span>
	</li>
	</ul>
	</form>
</body>
</html>
