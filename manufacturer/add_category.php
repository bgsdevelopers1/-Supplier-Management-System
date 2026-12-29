<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('manufacturer');

$categoryName = $categoryDetails = '';
$categoryNameErr = $requireErr = '';
$categoryNameHolder = $categoryDetailsHolder = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $categoryNameHolder = trim((string) ($_POST['txtCategoryName'] ?? ''));
        $categoryDetailsHolder = trim((string) ($_POST['txtCategoryDetails'] ?? ''));

        if ($categoryNameHolder !== '') {
            $categoryName = $categoryNameHolder;
        }
        $categoryDetails = $categoryDetailsHolder;

        if ($categoryName !== '') {
            $existing = $d1->fetchOne('SELECT cat_id FROM categories WHERE cat_name = ?', [$categoryName]);
            if ($existing) {
                $requireErr = '* Category Name already exists.';
            } else {
                try {
                    $d1->execute('INSERT INTO categories(cat_name, cat_details) VALUES (?, ?)', [$categoryName, $categoryDetails]);
                    setFlash('success', 'Category Added Successfully.');
                    redirectTo('add_category.php');
                } catch (Throwable $ex) {
                    $requireErr = 'Adding New Category Failed.';
                }
            }
        } else {
            $requireErr = '* Valid Category Name is required.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Add Category</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Add Category</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="categoryName">Category Name</label></div>
			<div class="input-box"><input type="text" id="categoryName" name="txtCategoryName" placeholder="Category Name" value="<?php echo e($categoryNameHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($categoryNameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="categoryDetails">Details</label></div>
			<div class="input-box"><textarea id="categoryDetails" name="txtCategoryDetails" placeholder="Details"><?php echo e($categoryDetailsHolder); ?></textarea></div>
		</li>
		<li>
			<input type="submit" value="Add Category" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
