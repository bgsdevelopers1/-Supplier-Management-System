<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('manufacturer');

$unitName = $unitDetails = '';
$unitNameErr = $requireErr = '';
$unitNameHolder = $unitDetailsHolder = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $unitNameHolder = trim((string) ($_POST['txtUnitName'] ?? ''));
        $unitDetailsHolder = trim((string) ($_POST['txtunitDetails'] ?? ''));

        if ($unitNameHolder !== '') {
            $res = validate_name($unitNameHolder);
            if ($res === true) {
                $unitName = $unitNameHolder;
            } else {
                $unitNameErr = $res;
            }
        }
        $unitDetails = $unitDetailsHolder;

        if ($unitName !== '') {
            $existing = $d1->fetchOne('SELECT id FROM unit WHERE unit_name = ?', [$unitName]);
            if ($existing) {
                $requireErr = '* Unit Name already exists.';
            } else {
                try {
                    $d1->execute('INSERT INTO unit(unit_name, unit_details) VALUES (?, ?)', [$unitName, $unitDetails]);
                    setFlash('success', 'Unit Added Successfully.');
                    redirectTo('add_unit.php');
                } catch (Throwable $ex) {
                    $requireErr = 'Adding New Unit Failed.';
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
	<title>Add Unit</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Add Unit</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="unitName">Unit Name</label></div>
			<div class="input-box"><input type="text" id="unitName" name="txtUnitName" placeholder="Unit Name" value="<?php echo e($unitNameHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($unitNameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="unitDetails">Details</label></div>
			<div class="input-box"><textarea id="unitDetails" name="txtunitDetails" placeholder="Details"><?php echo e($unitDetailsHolder); ?></textarea></div>
		</li>
		<li>
			<input type="submit" value="Add Unit" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
