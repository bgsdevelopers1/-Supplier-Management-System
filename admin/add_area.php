<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('admin');

$areaName = $areaCode = '';
$areaNameErr = $requireErr = '';
$areaNameHolder = $areaCodeHolder = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $areaNameHolder = trim((string) ($_POST['txtAreaName'] ?? ''));
        $areaCodeHolder = strtoupper(trim((string) ($_POST['txtAreaCode'] ?? '')));

        if ($areaNameHolder !== '') {
            $res = validate_name($areaNameHolder);
            if ($res === true) {
                $areaName = $areaNameHolder;
            } else {
                $areaNameErr = $res;
            }
        }
        if ($areaCodeHolder !== '') {
            $areaCode = $areaCodeHolder;
        }

        if ($areaName !== '' && $areaCode !== '') {
            $existing = $d1->fetchOne('SELECT area_id FROM area WHERE area_code = ?', [$areaCode]);
            if ($existing) {
                $requireErr = '* Area Code already exists.';
            } else {
                try {
                    $d1->execute('INSERT INTO area(area_name, area_code) VALUES (?, ?)', [$areaName, $areaCode]);
                    setFlash('success', 'Area Added Successfully.');
                    redirectTo('add_area.php');
                } catch (Throwable $ex) {
                    $requireErr = 'Adding New Area Failed.';
                }
            }
        } else {
            $requireErr = '* Valid Area Name and Area Code are required.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Add Area</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>Add Area</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="areaName">Area Name</label></div>
			<div class="input-box"><input type="text" id="areaName" name="txtAreaName" placeholder="Area Name" value="<?php echo e($areaNameHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($areaNameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="areaCode">Area Code</label></div>
			<div class="input-box"><input type="text" id="areaCode" name="txtAreaCode" placeholder="Area Code" value="<?php echo e($areaCodeHolder); ?>" required /></div>
		</li>
		<li>
			<input type="submit" value="Add Area" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
