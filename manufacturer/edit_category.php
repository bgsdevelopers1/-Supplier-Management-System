<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('manufacturer');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    setFlash('error', 'Invalid category selected.');
    redirectTo('view_category.php');
}

$catRow = $d1->fetchOne('SELECT * FROM categories WHERE cat_id = ?', [$id]);
if (!$catRow) {
    setFlash('error', 'Category not found.');
    redirectTo('view_category.php');
}

$categoryNameErr = $requireErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $categoryName = trim((string) ($_POST['txtCategoryName'] ?? ''));
        $categoryDetails = trim((string) ($_POST['txtCategoryDetails'] ?? ''));
        $catRow['cat_name'] = $categoryName;
        $catRow['cat_details'] = $categoryDetails;

        if ($categoryName !== '') {
            $dup = $d1->fetchOne('SELECT cat_id FROM categories WHERE cat_name = ? AND cat_id != ?', [$categoryName, $id]);
            if ($dup) {
                $requireErr = '* Category Name already exists.';
            } else {
                try {
                    $d1->execute('UPDATE categories SET cat_name = ?, cat_details = ? WHERE cat_id = ?', [$categoryName, $categoryDetails, $id]);
                    setFlash('success', 'Category Updated Successfully.');
                    redirectTo('view_category.php');
                } catch (Throwable $ex) {
                    $requireErr = 'Updating Category Failed.';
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
	<title>Update Category</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Update Category</h1>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="categoryName">Category Name</label></div>
			<div class="input-box"><input type="text" id="categoryName" name="txtCategoryName" placeholder="Category Name" value="<?php echo e($catRow['cat_name']); ?>" required /></div>
			<span class="error_message"><?php echo e($categoryNameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="categoryDetails">Details</label></div>
			<div class="input-box"><textarea id="categoryDetails" name="txtCategoryDetails" placeholder="Details"><?php echo e($catRow['cat_details']); ?></textarea></div>
		</li>
		<li>
			<input type="submit" value="Update Category" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
