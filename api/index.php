<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = match ($path) {
    '/' => '/index.php',
    '/admin', '/admin/' => '/admin/index.php',
    '/oktato', '/oktato/' => '/oktato/index.php',
    default => $path,
};
$upload = is_string($path) && preg_match('~^/uploads/(?:content|programs|instructors)/[a-f0-9]{32}\.(jpg|png|gif|webp)$~D', $path, $image);
$page = is_string($path) && preg_match('~^/(?:(?:admin|oktato|actions)/)?[a-z0-9-]+\.php$~D', $path)
    && is_file($root . $path);
if (!$page && !$upload) {
    http_response_code(404);
    exit('Az oldal nem található.');
}

define('EXMOUNT_VERCEL', true);
$_SERVER['HTTPS'] = 'on';
$_SERVER['SCRIPT_NAME'] = $path;
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if (!getenv('DB_HOST') || !getenv('DB_NAME') || !getenv('DB_USER') || !getenv('APP_KEY')) {
    $publicPages = ['/index.php', '/edzesek.php', '/arlista.php', '/rolunk.php', '/gyik.php', '/kapcsolat.php', '/adatkezeles.php'];
    if (!in_array($path, $publicPages, true) || !in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        http_response_code(503);
        header('Content-Type: text/html; charset=UTF-8');
        require $root . '/includes/vercel-welcome.php';
        exit;
    }
    define('EXMOUNT_PUBLIC_PREVIEW', true);
}
if ($upload) {
    require $root . '/includes/bootstrap.php';
    $statement = db()->prepare('SELECT image_data FROM vercel_uploads WHERE path = ?');
    $statement->execute([substr($path, 1)]);
    $data = $statement->fetchColumn();
    if ($data === false) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/' . ($image[1] === 'jpg' ? 'jpeg' : $image[1]));
    echo $data;
    exit;
}
require $root . $path;
