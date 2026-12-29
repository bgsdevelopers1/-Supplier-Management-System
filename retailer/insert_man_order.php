<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('retailer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('order_items.php');
}

if (!verifyCsrf()) {
    setFlash('error', '* Invalid session token. Please try again.');
    redirectTo('order_items.php');
}

$retailerId = (int) $_SESSION['retailer_id'];
$currentDate = date('Y-m-d');

$products = $d1->fetchAll('SELECT pro_id, pro_name, pro_price, quantity FROM products ORDER BY pro_id');
$orderLines = [];
$totalAmount = 0.0;

foreach ($products as $pro) {
    $proId = (int) $pro['pro_id'];
    $field = 'txtQuantity' . $proId;
    $rawQty = trim((string) ($_POST[$field] ?? ''));
    if ($rawQty === '' || $rawQty === '0') {
        continue;
    }
    if (!ctype_digit($rawQty) || (int) $rawQty <= 0) {
        setFlash('error', 'Invalid quantity entered for ' . $pro['pro_name'] . '.');
        redirectTo('order_items.php');
    }
    $qty = (int) $rawQty;
    if ($pro['quantity'] !== null && $qty > (int) $pro['quantity']) {
        setFlash('error', 'Requested quantity for ' . $pro['pro_name'] . ' exceeds available stock (' . (int) $pro['quantity'] . ').');
        redirectTo('order_items.php');
    }
    $lineTotal = round((float) $pro['pro_price'] * $qty, 3);
    $totalAmount += $lineTotal;
    $orderLines[] = [
        'pro_id' => $proId,
        'quantity' => $qty,
    ];
}

if (empty($orderLines)) {
    setFlash('error', 'Please enter a quantity for at least one product.');
    redirectTo('order_items.php');
}

$totalAmount = round($totalAmount, 2);

try {
    $res = $d1->execute(
        'INSERT INTO orders(date, retailer_id, approved, status, total_amount) VALUES (?, ?, 0, 0, ?)',
        [$currentDate, $retailerId, $totalAmount]
    );
    $orderId = $res['last_row_id'];
    if ($orderId <= 0) {
        $row = $d1->fetchOne('SELECT order_id FROM orders WHERE retailer_id = ? ORDER BY order_id DESC LIMIT 1', [$retailerId]);
        $orderId = (int) ($row['order_id'] ?? 0);
    }

    $batch = [];
    foreach ($orderLines as $line) {
        $batch[] = [
            'sql' => 'INSERT INTO order_items(order_id, pro_id, quantity) VALUES (?, ?, ?)',
            'params' => [$orderId, $line['pro_id'], $line['quantity']],
        ];
    }
    $d1->batch($batch);

    setFlash('success', "Order #{$orderId} placed successfully.");
    redirectTo('view_my_orders.php');
} catch (Throwable $ex) {
    setFlash('error', 'There was an error posting your order.');
    redirectTo('order_items.php');
}
