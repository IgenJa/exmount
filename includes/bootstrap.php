<?php

declare(strict_types=1);

define('EXMOUNT', true);
define('ROOT_PATH', dirname(__DIR__));

date_default_timezone_set('Europe/Budapest');
mb_internal_encoding('UTF-8');
ini_set('default_charset', 'UTF-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (defined('EXMOUNT_VERCEL')) {
    $GLOBALS['exmount_config'] = [
        'db_host' => getenv('DB_HOST'),
        'db_port' => (int) (getenv('DB_PORT') ?: 3306),
        'db_name' => getenv('DB_NAME'),
        'db_user' => getenv('DB_USER'),
        'db_pass' => (string) getenv('DB_PASS'),
        'app_key' => getenv('APP_KEY'),
        'app_url' => rtrim(getenv('APP_URL') ?: 'https://' . getenv('VERCEL_URL'), '/'),
    ];
} else {
    $storageDir = ROOT_PATH . '/storage';
    if (!is_dir($storageDir)) {
        @mkdir($storageDir, 0755, true);
    }
    ini_set('error_log', $storageDir . '/php-error.log');
    $configFile = ROOT_PATH . '/config/config.php';
    $GLOBALS['exmount_config'] = is_file($configFile) ? require $configFile : null;
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/permissions.php';
require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/training.php';
require_once __DIR__ . '/programs.php';
require_once __DIR__ . '/registrations.php';
require_once __DIR__ . '/calendar.php';
require_once __DIR__ . '/ui.php';

if (PHP_SAPI !== 'cli' && !defined('EXMOUNT_PUBLIC_PREVIEW')) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443');
    session_name('EXMOUNTSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() === '' ? '/' : base_path(),
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (defined('EXMOUNT_VERCEL')) {
        require_once __DIR__ . '/vercel-session.php';
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        session_set_save_handler(new VercelSession(db()), true);
    }
    session_start();

    if (!empty($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > 28800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = time();
    if (!empty($_SESSION['user_id']) && (time() - (int) ($_SESSION['regenerated_at'] ?? 0)) > 1800) {
        session_regenerate_id(true);
        $_SESSION['regenerated_at'] = time();
    }

}
if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-src https://www.openstreetmap.org https://www.google.com https://maps.google.com; form-action 'self'; base-uri 'self'; object-src 'none'");
}

load_form_state();

set_exception_handler(static function (Throwable $exception): void {
    if ($exception instanceof AppException) {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $exception->getMessage() . PHP_EOL);
            exit(1);
        }
        http_response_code(400);
        echo '<!DOCTYPE html><html lang="hu"><meta charset="utf-8"><title>Hiba</title><body><p>'
            . e($exception->getMessage()) . '</p></body></html>';
        exit;
    }
    log_exception($exception);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $exception->getMessage() . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="hu"><meta charset="utf-8"><title>Hiba</title><body><p>Váratlan hiba történt. Kérjük, próbálja meg később.</p></body></html>';
    exit;
});
