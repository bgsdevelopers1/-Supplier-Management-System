<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('manufacturer');

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId || $orderId <= 0) {
    setFlash('error', 'Invalid order selected.');
    redirectTo('view_orders.php');
}

$order = $d1->fetchOne('SELECT order_id, approved FROM orders WHERE order_id = ?', [$orderId]);
if (!$order) {
    setFlash('error', 'Order not found.');
    redirectTo('view_orders.php');
}

if ((int) $order['approved'] === 1) {
    setFlash('success', 'Order is already confirmed.');
    redirectTo('view_orders.php');
}

$orderItems = $d1->fetchAll(
    'SELECT order_items.pro_id, order_items.quantity AS req_qty, products.pro_name, products.quantity AS avail_qty
     FROM order_items
     INNER JOIN products ON order_items.pro_id = products.pro_id
     WHERE order_items.order_id = ?',
    [$orderId]
);

if (empty($orderItems)) {
    setFlash('error', 'Cannot confirm an empty order.');
    redirectTo('view_orders.php');
}

$batchStatements = [];
$insufficient = [];

foreach ($orderItems as $item) {
    if ($item['avail_qty'] !== null) {
        $avail = (int) $item['avail_qty'];
        $req = (int) $item['req_qty'];
        if ($avail < $req) {
            $insufficient[] = $item['pro_name'] . " (needed {$req}, available {$avail})";
        } else {
            $batchStatements[] = [
                'sql' => 'UPDATE products SET quantity = quantity - ? WHERE pro_id = ? AND quantity >= ?',
                'params' => [$req, (int) $item['pro_id'], $req],
            ];
        }
    }
}

if (!empty($insufficient)) {
    setFlash('error', "Insufficient stock to approve order #{$orderId}: " . implode(', ', $insufficient));
    redirectTo('view_orders.php');
}

$batchStatements[] = [
    'sql' => 'UPDATE orders SET approved = 1 WHERE order_id = ? AND approved = 0',
    'params' => [$orderId],
];

try {
    $d1->batch($batchStatements);
    setFlash('success', "Order #{$orderId} has been confirmed.");
} catch (Throwable $ex) {
    setFlash('error', 'There was an issue approving the order.');
}

redirectTo('view_orders.php');
