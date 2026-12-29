<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/D1Client.php';
require_once __DIR__ . '/security.php';

try {
    $d1 = D1Client::fromEnv();
} catch (Throwable $ex) {
    error_log('D1 initialization error: ' . $ex->getMessage());
    http_response_code(500);
    exit('Database configuration error.');
}
