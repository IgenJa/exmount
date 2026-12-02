<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return $user = null;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!$id || !app_installed()) {
        return $user = null;
    }
    $statement = db()->prepare('SELECT id, email, role, full_name, phone, is_active FROM users WHERE id = ?');
    $statement->execute([(int) $id]);
    $row = $statement->fetch();
    if (!$row || (int) $row['is_active'] !== 1) {
        $_SESSION = [];
        return $user = null;
    }
    $_SESSION['role'] = $row['role'];
    return $user = $row;
}

function attempt_login(string $email, string $password): array
{
    $email = mb_strtolower(trim($email));
    $ipHash = client_ip_hash();
    $cutoff = (clone now_local())->modify('-15 minutes')->format('Y-m-d H:i:s');
    $pdo = db();
    $count = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_hash = ? AND success = 0 AND attempted_at >= ?');
    $count->execute([$email, $ipHash, $cutoff]);
    if ((int) $count->fetchColumn() >= 8) {
        throw new AppException('Túl sok sikertelen próbálkozás. Próbálja újra 15 perc múlva.');
    }

    $statement = $pdo->prepare('SELECT id, email, password_hash, role, full_name, is_active FROM users WHERE email = ?');
    $statement->execute([$email]);
    $row = $statement->fetch();
    $valid = $row && (int) $row['is_active'] === 1 && password_verify($password, $row['password_hash']);

    $log = $pdo->prepare('INSERT INTO login_attempts (email, ip_hash, success, attempted_at) VALUES (?, ?, ?, ?)');
    $log->execute([$email, $ipHash, $valid ? 1 : 0, sql_now()]);

    if (!$valid) {
        log_activity('login_failed', 'Sikertelen belépési kísérlet.', isset($row['id']) ? (int) $row['id'] : null, $row['role'] ?? null, 'user', isset($row['id']) ? (int) $row['id'] : null, false);
        throw new AppException('Hibás e-mail cím vagy jelszó.');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $row['id'];
    $_SESSION['role'] = $row['role'];
    $_SESSION['regenerated_at'] = time();
    $_SESSION['last_activity'] = time();
    log_activity('login_success', 'Sikeres belépés.', (int) $row['id'], $row['role'], 'user', (int) $row['id']);
    return $row;
}

function logout_user(): void
{
    $_SESSION = [];
    if (PHP_SAPI !== 'cli') {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], true);
    }
    session_destroy();
}

function create_staff_user(string $role, string $name, string $email, string $password, ?string $phone, int $active = 1): int
{
    if (!in_array($role, ['admin', 'instructor'], true)) {
        throw new AppException('Ismeretlen szerepkör.');
    }
    $name = trim($name);
    $email = mb_strtolower(trim($email));
    if ($name === '' || mb_strlen($name) > 150) {
        throw new AppException('A név megadása kötelező.');
    }
    if (!valid_email($email)) {
        throw new AppException('Az e-mail cím érvénytelen.');
    }
    if (!password_is_strong($password)) {
        throw new AppException('A jelszó legalább 10 karakter legyen, és tartalmazzon betűt és számot.');
    }
    if ($phone !== null && $phone !== '' && !valid_phone($phone)) {
        throw new AppException('A telefonszám érvénytelen.');
    }
    $now = sql_now();
    $pdo = db();
    try {
        $statement = $pdo->prepare('INSERT INTO users (email, password_hash, role, full_name, phone, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $statement->execute([$email, password_hash($password, PASSWORD_DEFAULT), $role, $name, $phone !== '' ? $phone : null, $active, $now, $now]);
    } catch (PDOException $exception) {
        if ((int) $exception->errorInfo[1] === 1062) {
            throw new AppException('Ez az e-mail cím már foglalt.');
        }
        throw $exception;
    }
    $id = (int) $pdo->lastInsertId();
    if ($role === 'instructor') {
        $profile = $pdo->prepare('INSERT INTO instructor_profiles (user_id, short_intro, experience, qualifications, specializations, is_public, updated_at) VALUES (?, ?, ?, ?, ?, 0, ?)');
        $profile->execute([$id, '', '', '', '', $now]);
    }
    return $id;
}
