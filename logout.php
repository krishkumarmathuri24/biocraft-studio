<?php
/**
 * BioCraft Studio - Logout
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'] ?? '/',
        $params['domain'] ?? '',
        (bool) ($params['secure'] ?? false),
        (bool) ($params['httponly'] ?? true)
    );
}

session_destroy();

header('Location: login.php?logged_out=1');
exit;
