<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (defined('EXMOUNT_PUBLIC_PREVIEW')) {
        $pdo = new PDO('sqlite:' . ROOT_PATH . '/database/public-preview.sqlite', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA query_only = ON');
        return $pdo;
    }
    if (!is_array($GLOBALS['exmount_config'] ?? null)) {
        throw new AppException('A rendszer még nincs telepítve. Nyissa meg a telepites.php oldalt.');
    }
    $config = $GLOBALS['exmount_config'];
    $dsn = 'mysql:host=' . $config['db_host'] . ';port=' . (int) ($config['db_port'] ?? 3306) . ';dbname=' . $config['db_name'] . ';charset=utf8mb4';
    try {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (defined('EXMOUNT_VERCEL') && getenv('DB_SSL_CA')) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = getenv('DB_SSL_CA');
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $pdo = new PDO($dsn, (string) $config['db_user'], (string) $config['db_pass'], $options);
        $offset = (new DateTime('now', app_timezone()))->format('P');
        $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_hungarian_ci');
        $pdo->exec('SET time_zone = ' . $pdo->quote($offset));
    } catch (PDOException $exception) {
        log_exception($exception);
        throw new AppException('Az adatbázishoz jelenleg nem lehet kapcsolódni.');
    }
    return $pdo;
}

function db_transaction(callable $callback): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $callback($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function db_lock_user(PDO $pdo, int $userId): void
{
    $statement = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
    $statement->execute([$userId]);
    if (!$statement->fetch()) {
        throw new AppException('A felhasználó nem található.');
    }
}

function import_sql_file(PDO $pdo, string $path): void
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('A telepítő SQL fájl nem olvasható.');
    }
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $parts = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];
    foreach ($parts as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        $pdo->exec($statement);
    }
}
