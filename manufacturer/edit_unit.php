<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('manufacturer');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    setFlash('error', 'Invalid unit selected.');
    redirectTo('view_unit.php');
}

$unitRow = $d1->fetchOne('SELECT * FROM unit WHERE id = ?', [$id]);
if (!$unitRow) {
    setFlash('error', 'Unit not found.');
    redirectTo('view_unit.php');
}

$unitNameErr = $requireErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $unitNameInput = trim((string) ($_POST['txtUnitName'] ?? ''));
        $unitDetailsInput = trim((string) ($_POST['txtunitDetails'] ?? ''));
        $unitRow['unit_name'] = $unitNameInput;
        $unitRow['unit_details'] = $unitDetailsInput;

        $unitName = '';
        if ($unitNameInput !== '') {
            $res = validate_name($unitNameInput);
            if ($res === true) {
                $unitName = $unitNameInput;
            } else {
                $unitNameErr = $res;
            }
        }

        if ($unitName !== '') {
            $dup = $d1->fetchOne('SELECT id FROM unit WHERE unit_name = ? AND id != ?', [$unitName, $id]);
            if ($dup) {
                $requireErr = '* Unit Name already exists.';
            } else {
                try {
                    $d1->execute('UPDATE unit SET unit_name = ?, unit_details = ? WHERE id = ?', [$unitName, $unitDetailsInput, $id]);
                    setFlash('success', 'Unit Updated Successfully.');
                    redirectTo('view_unit.php');
                } catch (Throwable $ex) {
                    $requireErr = 'Updating Unit Failed.';
                }
            }
        } else {
            $requireErr = '* Valid Unit Name is required.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Update Unit</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Update Unit</h1>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="unitName">Unit Name</label></div>
			<div class="input-box"><input type="text" id="unitName" name="txtUnitName" placeholder="Unit Name" value="<?php echo e($unitRow['unit_name']); ?>" required /></div>
			<span class="error_message"><?php echo e($unitNameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="unitDetails">Details</label></div>
			<div class="input-box"><textarea id="unitDetails" name="txtunitDetails" placeholder="Details"><?php echo e($unitRow['unit_details']); ?></textarea></div>
		</li>
		<li>
			<input type="submit" value="Update Unit" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
