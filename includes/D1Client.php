<?php
declare(strict_types=1);

/**
 * Lightweight Cloudflare D1 REST API (/query) client for SQLite.
 * Uses cURL when available and falls back to TLS PHP streams.
 */
class D1Client
{
    private string $accountId;
    private string $apiToken;
    private string $databaseId;
    private string $endpoint;
    private int $lastInsertId = 0;
    private int $lastChanges = 0;

    public function __construct(string $accountId, string $apiToken, string $databaseId)
    {
        $this->accountId = trim($accountId);
        $this->apiToken = trim($apiToken);
        $this->databaseId = trim($databaseId);

        if ($this->accountId === '' || $this->apiToken === '' || $this->databaseId === '') {
            throw new RuntimeException('Cloudflare D1 credentials are not configured.');
        }

        $this->endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );
    }

    public static function fromEnv(): self
    {
        $accountId = envValue(['CF_ACCOUNT_ID', 'CLOUDFLARE_ACCOUNT_ID'], '') ?? '';
        $apiToken = envValue(['CF_API_TOKEN', 'CLOUDFLARE_API_TOKEN'], '') ?? '';
        $databaseId = envValue(['CF_D1_DATABASE_ID', 'CLOUDFLARE_D1_DATABASE_ID'], '') ?? '';

        return new self($accountId, $apiToken, $databaseId);
    }

    /**
     * Execute a single parameterized SQL query against Cloudflare D1.
     *
     * @param array<int, mixed> $params
     * @return array<string, mixed>
     */
    public function query(string $sql, array $params = []): array
    {
        $payload = ['sql' => $sql];
        if (!empty($params)) {
            $payload['params'] = array_values($params);
        }

        $results = $this->request($payload);
        $first = $results[0] ?? ['results' => [], 'meta' => []];
        $meta = $first['meta'] ?? [];
        $this->lastInsertId = isset($meta['last_row_id']) ? (int) $meta['last_row_id'] : 0;
        $this->lastChanges = isset($meta['changes']) ? (int) $meta['changes'] : 0;

        return $first;
    }

    /**
     * Execute multiple parameterized statements atomically using D1 batch mode.
     *
     * @param array<int, array{sql: string, params?: array<int, mixed>}> $statements
     * @return array<int, array<string, mixed>>
     */
    public function batch(array $statements): array
    {
        if (empty($statements)) {
            return [];
        }

        $batch = [];
        foreach ($statements as $stmt) {
            $entry = ['sql' => (string) $stmt['sql']];
            if (!empty($stmt['params'])) {
                $entry['params'] = array_values($stmt['params']);
            }
            $batch[] = $entry;
        }

        $results = $this->request(['batch' => $batch]);
        $last = end($results);
        if (is_array($last)) {
            $meta = $last['meta'] ?? [];
            $this->lastInsertId = isset($meta['last_row_id']) ? (int) $meta['last_row_id'] : 0;
            $this->lastChanges = isset($meta['changes']) ? (int) $meta['changes'] : 0;
        }

        return $results;
    }

    /**
     * Fetch all rows for a SELECT query.
     *
     * @param array<int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $res = $this->query($sql, $params);
        return $res['results'] ?? [];
    }

    /**
     * Fetch the first row or null.
     *
     * @param array<int, mixed> $params
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? null;
    }

    /**
     * Execute an INSERT/UPDATE/DELETE and return meta summary.
     *
     * @param array<int, mixed> $params
     * @return array{changes: int, last_row_id: int}
     */
    public function execute(string $sql, array $params = []): array
    {
        $this->query($sql, $params);
        return [
            'changes' => $this->lastChanges,
            'last_row_id' => $this->lastInsertId,
        ];
    }

    public function lastInsertId(): int
    {
        return $this->lastInsertId;
    }

    public function lastChanges(): int
    {
        return $this->lastChanges;
    }

    public function ping(): bool
    {
        $row = $this->fetchOne('SELECT 1 AS ok');
        return isset($row['ok']) && (int) $row['ok'] === 1;
    }

    /**
     * Send JSON payload to Cloudflare D1 /query endpoint.
     *
     * @param array<string, mixed> $payload
     * @return array<int, array<string, mixed>>
     */
    private function request(array $payload): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('Failed to encode D1 request payload.');
        }

        if (function_exists('curl_init')) {
            [$statusCode, $body] = $this->sendViaCurl($json);
        } else {
            [$statusCode, $body] = $this->sendViaStream($json);
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Invalid JSON response from Cloudflare D1 (HTTP {$statusCode}).");
        }

        if ($statusCode < 200 || $statusCode >= 300 || empty($decoded['success'])) {
            $errMsg = 'Cloudflare D1 query failed';
            if (!empty($decoded['errors'][0]['message'])) {
                $errMsg = (string) $decoded['errors'][0]['message'];
            } elseif (!empty($decoded['messages'][0]['message'])) {
                $errMsg = (string) $decoded['messages'][0]['message'];
            }
            throw new RuntimeException($errMsg . " (HTTP {$statusCode})");
        }

        $results = $decoded['result'] ?? [];
        foreach ($results as $item) {
            if (isset($item['success']) && $item['success'] === false) {
                $msg = $item['error'] ?? 'D1 statement execution failed.';
                throw new RuntimeException((string) $msg);
            }
        }

        return $results;
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function sendViaCurl(string $json): array
    {
        $ch = curl_init($this->endpoint);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL for D1 request.');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $body = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('cURL request to Cloudflare D1 failed: ' . $curlError);
        }

        return [$statusCode, (string) $body];
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function sendViaStream(string $json): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Authorization: Bearer {$this->apiToken}\r\nContent-Type: application/json\r\n",
                'content' => $json,
                'ignore_errors' => true,
                'timeout' => 20,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $body = @file_get_contents($this->endpoint, false, $context);
        if ($body === false) {
            $err = error_get_last();
            throw new RuntimeException('TLS stream request to Cloudflare D1 failed: ' . ($err['message'] ?? 'unknown error'));
        }

        $statusCode = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $headerLine) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $headerLine, $m)) {
                    $statusCode = (int) $m[1];
                }
            }
        }

        return [$statusCode, $body];
    }
}
