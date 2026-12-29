<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('manufacturer');

$categories = $d1->fetchAll('SELECT cat_id, cat_name FROM categories ORDER BY cat_name');
$units = $d1->fetchAll('SELECT id, unit_name FROM unit ORDER BY unit_name');

$name = $price = $unit = $category = $rdbStock = $description = '';
$nameErr = $priceErr = $requireErr = '';
$nameHolder = $priceHolder = $descriptionHolder = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $nameHolder = trim((string) ($_POST['txtProductName'] ?? ''));
        $priceHolder = trim((string) ($_POST['txtProductPrice'] ?? ''));
        $descriptionHolder = trim((string) ($_POST['txtProductDescription'] ?? ''));
        $unitRaw = (string) ($_POST['cmbProductUnit'] ?? '');
        $catRaw = (string) ($_POST['cmbProductCategory'] ?? '');
        $stockRaw = (string) ($_POST['rdbStock'] ?? '');

        if ($nameHolder !== '') {
            $name = $nameHolder;
        }
        if ($priceHolder !== '') {
            $res = validate_price($priceHolder);
            if ($res === true) {
                $price = $priceHolder;
            } else {
                $priceErr = $res;
            }
        }
        if ($unitRaw !== '' && ctype_digit($unitRaw)) {
            $unit = (int) $unitRaw;
        }
        if ($catRaw !== '' && ctype_digit($catRaw)) {
            $category = (int) $catRaw;
        }
        if ($stockRaw === '1' || $stockRaw === '2') {
            $rdbStock = $stockRaw;
        }
        $description = $descriptionHolder;

        if ($name !== '' && $price !== '' && $unit !== '' && $category !== '' && $rdbStock !== '') {
            try {
                $quantity = ($rdbStock === '1') ? 0 : null;
                $d1->execute(
                    'INSERT INTO products(pro_name, pro_desc, pro_price, unit, pro_cat, quantity) VALUES (?, ?, ?, ?, ?, ?)',
                    [$name, $description, (float) $price, $unit, $category, $quantity]
                );
                setFlash('success', 'Product Added Successfully.');
                redirectTo('add_product.php');
            } catch (Throwable $ex) {
                $requireErr = 'Adding Product Failed.';
            }
        } else {
            $requireErr = '* All Fields are Compulsory with valid values except Description.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<title>Add Product</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Add Product</h1>
		<?php echo renderFlash(); ?>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="product:name">Product Name</label></div>
			<div class="input-box"><input type="text" id="product:name" name="txtProductName" placeholder="Product Name" value="<?php echo e($nameHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($nameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="product:price">Price</label></div>
			<div class="input-box"><input type="text" id="product:price" name="txtProductPrice" placeholder="Price" value="<?php echo e($priceHolder); ?>" required /></div>
			<span class="error_message"><?php echo e($priceErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="product:unit">Unit Type</label></div>
			<div class="input-box">
			<select name="cmbProductUnit" id="product:unit" required>
				<option value="" disabled <?php echo $unit === '' ? 'selected' : ''; ?>>--- Select Unit ---</option>
				<?php foreach ($units as $u): ?>
				<option value="<?php echo e($u['id']); ?>" <?php echo (string) $unit === (string) $u['id'] ? 'selected' : ''; ?>><?php echo e($u['unit_name']); ?></option>
				<?php endforeach; ?>
			</select>
			</div>
		</li>
		<li>
			<div class="label-block"><label for="product:category">Category</label></div>
			<div class="input-box">
			<select name="cmbProductCategory" id="product:category" required>
				<option value="" disabled <?php echo $category === '' ? 'selected' : ''; ?>>--- Select Category ---</option>
				<?php foreach ($categories as $c): ?>
				<option value="<?php echo e($c['cat_id']); ?>" <?php echo (string) $category === (string) $c['cat_id'] ? 'selected' : ''; ?>><?php echo e($c['cat_name']); ?></option>
				<?php endforeach; ?>
			</select>
			</div>
		</li>
		<li>
			<div class="label-block"><label>Stock Management</label></div>
			<input type="radio" name="rdbStock" value="1" <?php echo $rdbStock === '1' ? 'checked' : ''; ?> required /> Enable
			<input type="radio" name="rdbStock" value="2" <?php echo $rdbStock === '2' ? 'checked' : ''; ?> required /> Disable
		</li>
		<li>
			<div class="label-block"><label for="product:description">Description</label></div>
			<div class="input-box"><textarea id="product:description" name="txtProductDescription" placeholder="Description"><?php echo e($descriptionHolder); ?></textarea></div>
		</li>
		<li>
			<input type="submit" value="Add Product" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
