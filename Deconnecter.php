<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';
app_start_session();

$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => $params['path'] ?? '/',
    'domain' => $params['domain'] ?? '',
    'secure' => (bool) ($params['secure'] ?? false),
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_destroy();
header('Location: index.php', true, 302);
exit;
