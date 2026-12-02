<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'A folytatáshoz be kell jelentkezni.');
        redirect('belepes.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Ehhez a felülethez nincs jogosultsága.');
    }
    if (PHP_SAPI !== 'cli') {
        header('X-Robots-Tag: noindex, nofollow');
    }
    return $user;
}

function require_instructor(): array
{
    $user = require_login();
    if ($user['role'] !== 'instructor') {
        http_response_code(403);
        exit('Ehhez a felülethez nincs jogosultsága.');
    }
    if (PHP_SAPI !== 'cli') {
        header('X-Robots-Tag: noindex, nofollow');
    }
    return $user;
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        exit('Ez a művelet csak űrlapból indítható.');
    }
}

function assert_instructor_session(array $session, array $user): void
{
    if ((int) ($session['instructor_id'] ?? 0) !== (int) $user['id']) {
        http_response_code(403);
        exit('Ehhez az edzéshez nincs jogosultsága.');
    }
}
