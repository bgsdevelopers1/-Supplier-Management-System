<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
requireAjaxRole('retailer');

$row = $d1->fetchOne('SELECT COALESCE(MAX(pro_id), 0) AS max_id FROM products');
echo (int) ($row['max_id'] ?? 0);
