<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();

$statuses = $_POST['attendance'] ?? [];
if (!is_array($statuses)) {
    $statuses = [];
}
$sessionId = (int) ($_POST['training_session_id'] ?? 0);
$return = safe_return((string) ($_POST['return_to'] ?? ''), 'admin/jelentkezesek.php');

action_guard(static function () use ($statuses, $sessionId, $return): void {
    $user = current_user();
    if (!$user) {
        throw new AppException('A folytatáshoz be kell jelentkezni.');
    }
    if ($user['role'] === 'instructor') {
        save_attendance($sessionId, $statuses, (int) $user['id'], (int) $user['id']);
    } elseif ($user['role'] === 'admin') {
        save_attendance($sessionId, $statuses, (int) $user['id'], null);
    } else {
        throw new AppException('Ehhez nincs jogosultsága.');
    }
    flash('success', 'A jelenlétet rögzítettük.');
    redirect($return);
}, $return);
