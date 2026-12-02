<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();

action_guard(static function (): void {
    $user = attempt_login(post_string('email', 190), (string) ($_POST['password'] ?? ''));
    redirect($user['role'] === 'admin' ? 'admin/index.php' : 'oktato/index.php');
}, 'belepes.php');
