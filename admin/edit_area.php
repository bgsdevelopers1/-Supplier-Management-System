<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    setFlash('error', 'Invalid area selected.');
    redirectTo('view_area.php');
}

$areaRow = $d1->fetchOne('SELECT * FROM area WHERE area_id = ?', [$id]);
if (!$areaRow) {
    setFlash('error', 'Area not found.');
    redirectTo('view_area.php');
}

$areaNameErr = $requireErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $areaName = trim((string) ($_POST['txtAreaName'] ?? ''));
        $areaCode = strtoupper(trim((string) ($_POST['txtAreaCode'] ?? '')));

        $areaRow['area_name'] = $areaName;
        $areaRow['area_code'] = $areaCode;

        $res = validate_name($areaName);
        if ($res !== true) {
            $areaNameErr = $res;
            $areaName = '';
        }

        if ($areaName !== '' && $areaCode !== '') {
            $dup = $d1->fetchOne('SELECT area_id FROM area WHERE area_code = ? AND area_id != ?', [$areaCode, $id]);
            if ($dup) {
                $requireErr = '* Area Code already exists.';
            } else {
                try {
                    $d1->execute('UPDATE area SET area_name = ?, area_code = ? WHERE area_id = ?', [$areaName, $areaCode, $id]);
                    setFlash('success', 'Area Updated Successfully.');
                    redirectTo('view_area.php');
                } catch (Throwable $ex) {
                    $requireErr = 'Updating Area Failed.';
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
	<title>Update Area</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_admin.inc.php';
		include __DIR__ . '/../includes/aside_admin.inc.php';
	?>
	<section>
		<h1>Update Area</h1>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="areaName">Area Name</label></div>
			<div class="input-box"><input type="text" id="areaName" name="txtAreaName" placeholder="Area Name" value="<?php echo e($areaRow['area_name']); ?>" required /></div>
			<span class="error_message"><?php echo e($areaNameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="areaCode">Area Code</label></div>
			<div class="input-box"><input type="text" id="areaCode" name="txtAreaCode" placeholder="Area Code" value="<?php echo e($areaRow['area_code']); ?>" required /></div>
		</li>
		<li>
			<input type="submit" value="Update Area" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
