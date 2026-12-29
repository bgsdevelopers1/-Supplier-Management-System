<?php
declare(strict_types=1);

/**
 * Security, session, escaping, CSRF, and authorization helpers.
 */

function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
        if ($proto === 'https') {
            return true;
        }
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    return false;
}

function sendSecurityHeaders(): void
{
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

function initSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
    sendSecurityHeaders();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    initSecureSession();
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '" />';
}

function verifyCsrf(): bool
{
    initSecureSession();
    $submitted = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $stored = $_SESSION['_csrf_token'] ?? '';
    return is_string($submitted) && is_string($stored) && $stored !== '' && hash_equals($stored, $submitted);
}

function requireRole(string $role, string $redirectUrl = '../index.php'): void
{
    initSecureSession();

    $authorized = match ($role) {
        'admin' => !empty($_SESSION['admin_login']) && $_SESSION['admin_login'] === true && !empty($_SESSION['admin_id']),
        'manufacturer' => !empty($_SESSION['manufacturer_login']) && $_SESSION['manufacturer_login'] === true && !empty($_SESSION['manufacturer_id']),
        'retailer' => !empty($_SESSION['retailer_login']) && $_SESSION['retailer_login'] === true && !empty($_SESSION['retailer_id']),
        default => false,
    };

    if (!$authorized) {
        header('Location: ' . $redirectUrl);
        exit;
    }
}

function requireAjaxRole(string $role): void
{
    initSecureSession();

    $authorized = match ($role) {
        'admin' => !empty($_SESSION['admin_login']) && $_SESSION['admin_login'] === true && !empty($_SESSION['admin_id']),
        'manufacturer' => !empty($_SESSION['manufacturer_login']) && $_SESSION['manufacturer_login'] === true && !empty($_SESSION['manufacturer_id']),
        'retailer' => !empty($_SESSION['retailer_login']) && $_SESSION['retailer_login'] === true && !empty($_SESSION['retailer_id']),
        default => false,
    };

    if (!$authorized) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

function setFlash(string $type, string $message): void
{
    initSecureSession();
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function renderFlash(): string
{
    initSecureSession();
    if (empty($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        return '';
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    $class = ($flash['type'] ?? '') === 'error' ? 'error_message' : 'confirm_message';
    return '<div class="' . $class . '" style="margin:10px 0;font-weight:bold;">' . e($flash['message'] ?? '') . '</div>';
}

function redirectTo(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Verify password against bcrypt hash.
 */
function verifyPasswordSecure(string $plainPassword, string $storedHash): bool
{
    return $storedHash !== '' && password_verify($plainPassword, $storedHash);
}
