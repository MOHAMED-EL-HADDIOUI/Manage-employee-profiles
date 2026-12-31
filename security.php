<?php
declare(strict_types=1);

/**
 * Shared security helpers for the legacy PHP application.
 * Keep this file free of application secrets.
 */

function app_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    $isHttps = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_name('LOCCAR_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function app_csrf_token(): string
{
    app_start_session();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function app_verify_csrf_token(mixed $token): bool
{
    app_start_session();

    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function app_require_login(): void
{
    app_start_session();

    if (empty($_SESSION['cin']) || !is_string($_SESSION['cin'])) {
        header('Location: login.php', true, 302);
        exit;
    }
}


function app_require_admin(): void
{
    app_require_login();

    $adminCin = trim((string) (getenv('APP_ADMIN_CIN') ?: ''));
    if ($adminCin === '' || !hash_equals($adminCin, (string) $_SESSION['cin'])) {
        http_response_code(403);
        exit('Administrator access is not configured for this account.');
    }
}

function app_escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Store only verified raster images under a random, server-generated filename.
 * SVG and user-controlled filenames/extensions are deliberately not accepted.
 */
function app_store_profile_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Select a valid profile image.');
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    $fileSize = (int) ($file['size'] ?? 0);

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('The uploaded file is invalid.');
    }

    if ($fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
        throw new RuntimeException('Profile images must be 5 MB or smaller.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_string($mime) || !isset($extensions[$mime])) {
        throw new RuntimeException('Only JPEG, PNG, and WebP images are accepted.');
    }

    $imageInfo = getimagesize($tmpName);
    if ($imageInfo === false
        || ($imageInfo['mime'] ?? '') !== $mime
        || (int) ($imageInfo[0] ?? 0) > 8000
        || (int) ($imageInfo[1] ?? 0) > 8000) {
        throw new RuntimeException('The uploaded image could not be validated.');
    }

    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'IMAGES' . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('The image upload directory is unavailable.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $destination = $directory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        throw new RuntimeException('The profile image could not be saved.');
    }

    return 'IMAGES/uploads/' . $filename;
}
