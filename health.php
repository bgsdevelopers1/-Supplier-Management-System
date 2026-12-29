<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/D1Client.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    $d1 = D1Client::fromEnv();
    if ($d1->ping()) {
        http_response_code(200);
        echo json_encode([
            'status' => 'ok',
            'database' => 'connected',
        ]);
        exit;
    }
    throw new RuntimeException('D1 ping returned false');
} catch (Throwable $ex) {
    error_log('Health check failed: ' . $ex->getMessage());
    http_response_code(503);
    echo json_encode([
        'status' => 'error',
        'database' => 'disconnected',
    ]);
    exit;
}
