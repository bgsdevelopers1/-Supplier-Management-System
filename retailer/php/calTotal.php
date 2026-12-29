<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/config.php';
requireAjaxRole('retailer');

$quantityRaw = trim((string) ($_POST['quantity'] ?? ''));
$currentIdRaw = trim((string) ($_POST['current_id'] ?? ''));

if ($quantityRaw !== '' && preg_match('/^\d+(\.\d+)?$/', $quantityRaw) && ctype_digit($currentIdRaw)) {
    $product = $d1->fetchOne('SELECT pro_price FROM products WHERE pro_id = ?', [(int) $currentIdRaw]);
    if ($product) {
        $totalPrice = (float) $product['pro_price'] * (float) $quantityRaw;
        echo number_format($totalPrice, 2, '.', '');
        exit;
    }
}

echo 'Invalid Quantity.';
