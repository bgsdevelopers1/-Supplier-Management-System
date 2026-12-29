<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireRole('manufacturer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('view_orders.php');
}

$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
if (!$orderId || $orderId <= 0) {
    setFlash('error', 'Invalid order ID.');
    redirectTo('view_orders.php');
}

if (!verifyCsrf()) {
    setFlash('error', '* Invalid session token. Please try again.');
    redirectTo('generate_invoice.php?id=' . $orderId);
}

$distId = filter_input(INPUT_POST, 'distributor', FILTER_VALIDATE_INT);
if (!$distId || $distId <= 0) {
    setFlash('error', '* Please choose a distributor.');
    redirectTo('generate_invoice.php?id=' . $orderId);
}

$distributor = $d1->fetchOne('SELECT dist_id FROM distributor WHERE dist_id = ?', [$distId]);
if (!$distributor) {
    setFlash('error', '* Selected distributor was not found.');
    redirectTo('generate_invoice.php?id=' . $orderId);
}

$order = $d1->fetchOne('SELECT order_id, retailer_id, approved, status, total_amount FROM orders WHERE order_id = ?', [$orderId]);
if (!$order || (int) $order['approved'] !== 1) {
    setFlash('error', 'Order must exist and be confirmed before generating an invoice.');
    redirectTo('view_orders.php');
}

$existingInvoice = $d1->fetchOne('SELECT invoice_id FROM invoice WHERE order_id = ?', [$orderId]);
if ($existingInvoice) {
    redirectTo('view_invoice_items.php?id=' . (int) $existingInvoice['invoice_id']);
}

$orderItems = $d1->fetchAll('SELECT pro_id, quantity FROM order_items WHERE order_id = ?', [$orderId]);
if (empty($orderItems)) {
    setFlash('error', 'Cannot generate invoice for an empty order.');
    redirectTo('view_orders.php');
}

$currentDate = date('Y-m-d');
$comment = trim((string) ($_POST['txtComment'] ?? ''));
if (strlen($comment) > 400) {
    $comment = substr($comment, 0, 400);
}

try {
    $res = $d1->execute(
        'INSERT INTO invoice(order_id, retailer_id, dist_id, date, total_amount, comments) VALUES (?, ?, ?, ?, ?, ?)',
        [$orderId, (int) $order['retailer_id'], $distId, $currentDate, (float) $order['total_amount'], $comment]
    );
    $invoiceId = $res['last_row_id'];
    if ($invoiceId <= 0) {
        $row = $d1->fetchOne('SELECT invoice_id FROM invoice WHERE order_id = ?', [$orderId]);
        $invoiceId = (int) ($row['invoice_id'] ?? 0);
    }

    $batch = [];
    foreach ($orderItems as $item) {
        $batch[] = [
            'sql' => 'INSERT INTO invoice_items(invoice_id, product_id, quantity) VALUES (?, ?, ?)',
            'params' => [$invoiceId, (int) $item['pro_id'], (int) $item['quantity']],
        ];
    }
    $batch[] = [
        'sql' => 'UPDATE orders SET status = 1 WHERE order_id = ?',
        'params' => [$orderId],
    ];
    $d1->batch($batch);

    setFlash('success', 'Invoice Generated Successfully.');
    redirectTo('view_invoice_items.php?id=' . $invoiceId);
} catch (Throwable $ex) {
    setFlash('error', 'Failed to generate invoice.');
    redirectTo('generate_invoice.php?id=' . $orderId);
}
