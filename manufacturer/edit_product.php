<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/validate_data.php';
requireRole('manufacturer');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    setFlash('error', 'Invalid product selected.');
    redirectTo('view_products.php');
}

$productRow = $d1->fetchOne('SELECT * FROM products WHERE pro_id = ?', [$id]);
if (!$productRow) {
    setFlash('error', 'Product not found.');
    redirectTo('view_products.php');
}

$categories = $d1->fetchAll('SELECT cat_id, cat_name FROM categories ORDER BY cat_name');
$units = $d1->fetchAll('SELECT id, unit_name FROM unit ORDER BY unit_name');

$nameErr = $priceErr = $requireErr = '';
$stockEnabled = $productRow['quantity'] !== null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $requireErr = '* Invalid session token. Please try again.';
    } else {
        $nameInput = trim((string) ($_POST['txtProductName'] ?? ''));
        $priceInput = trim((string) ($_POST['txtProductPrice'] ?? ''));
        $unitRaw = (string) ($_POST['cmbProductUnit'] ?? '');
        $catRaw = (string) ($_POST['cmbProductCategory'] ?? '');
        $stockRaw = (string) ($_POST['rdbStock'] ?? '');
        $descInput = trim((string) ($_POST['txtProductDescription'] ?? ''));

        $productRow['pro_name'] = $nameInput;
        $productRow['pro_price'] = $priceInput;
        $productRow['pro_desc'] = $descInput;
        if (ctype_digit($unitRaw)) {
            $productRow['unit'] = (int) $unitRaw;
        }
        if (ctype_digit($catRaw)) {
            $productRow['pro_cat'] = (int) $catRaw;
        }
        $stockEnabled = ($stockRaw === '1');

        $price = '';
        if ($priceInput !== '') {
            $res = validate_price($priceInput);
            if ($res === true) {
                $price = $priceInput;
            } else {
                $priceErr = $res;
            }
        }

        if ($nameInput !== '' && $price !== '' && ctype_digit($unitRaw) && ctype_digit($catRaw) && ($stockRaw === '1' || $stockRaw === '2')) {
            try {
                $newQuantity = ($stockRaw === '1')
                    ? ($productRow['quantity'] !== null ? (int) $productRow['quantity'] : 0)
                    : null;
                $d1->execute(
                    'UPDATE products SET pro_name = ?, pro_desc = ?, pro_price = ?, unit = ?, pro_cat = ?, quantity = ? WHERE pro_id = ?',
                    [$nameInput, $descInput, (float) $price, (int) $unitRaw, (int) $catRaw, $newQuantity, $id]
                );
                setFlash('success', 'Product Updated Successfully.');
                redirectTo('view_products.php');
            } catch (Throwable $ex) {
                $requireErr = 'Updating Product Failed.';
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
	<title>Edit Product</title>
	<link rel="stylesheet" href="../includes/main_style.css" />
</head>
<body>
	<?php
		include __DIR__ . '/../includes/header.inc.php';
		include __DIR__ . '/../includes/nav_manufacturer.inc.php';
		include __DIR__ . '/../includes/aside_manufacturer.inc.php';
	?>
	<section>
		<h1>Edit Product</h1>
		<form action="" method="POST" class="form">
		<?php echo csrfField(); ?>
		<ul class="form-list">
		<li>
			<div class="label-block"><label for="product:name">Product Name</label></div>
			<div class="input-box"><input type="text" id="product:name" name="txtProductName" placeholder="Product Name" value="<?php echo e($productRow['pro_name']); ?>" required /></div>
			<span class="error_message"><?php echo e($nameErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="product:price">Price</label></div>
			<div class="input-box"><input type="text" id="product:price" name="txtProductPrice" placeholder="Price" value="<?php echo e($productRow['pro_price']); ?>" required /></div>
			<span class="error_message"><?php echo e($priceErr); ?></span>
		</li>
		<li>
			<div class="label-block"><label for="product:unit">Unit Type</label></div>
			<div class="input-box">
			<select name="cmbProductUnit" id="product:unit" required>
				<option value="" disabled>--- Select Unit ---</option>
				<?php foreach ($units as $u): ?>
				<option value="<?php echo e($u['id']); ?>" <?php echo (int) $productRow['unit'] === (int) $u['id'] ? 'selected' : ''; ?>><?php echo e($u['unit_name']); ?></option>
				<?php endforeach; ?>
			</select>
			</div>
		</li>
		<li>
			<div class="label-block"><label for="product:category">Category</label></div>
			<div class="input-box">
			<select name="cmbProductCategory" id="product:category" required>
				<option value="" disabled>--- Select Category ---</option>
				<?php foreach ($categories as $c): ?>
				<option value="<?php echo e($c['cat_id']); ?>" <?php echo (int) $productRow['pro_cat'] === (int) $c['cat_id'] ? 'selected' : ''; ?>><?php echo e($c['cat_name']); ?></option>
				<?php endforeach; ?>
			</select>
			</div>
		</li>
		<li>
			<div class="label-block"><label>Stock Management</label></div>
			<input type="radio" name="rdbStock" value="1" <?php echo $stockEnabled ? 'checked' : ''; ?> required /> Enable
			<input type="radio" name="rdbStock" value="2" <?php echo !$stockEnabled ? 'checked' : ''; ?> required /> Disable
		</li>
		<li>
			<div class="label-block"><label for="product:description">Description</label></div>
			<div class="input-box"><textarea id="product:description" name="txtProductDescription" placeholder="Description"><?php echo e($productRow['pro_desc']); ?></textarea></div>
		</li>
		<li>
			<input type="submit" value="Update Product" class="submit_button" />
			<span class="error_message"><?php echo e($requireErr); ?></span>
		</li>
		</ul>
		</form>
	</section>
	<?php include __DIR__ . '/../includes/footer.inc.php'; ?>
</body>
</html>
