<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
$instructor = require_instructor();
$action = (string) ($_POST['action'] ?? '');
$id = (int) ($_POST['id'] ?? 0);

action_guard(static function () use ($action, $instructor, $id): void {
    if ($action === 'claim') {
        claim_training($id, (int) $instructor['id']);
        flash('success', 'Az edzést felvette. Megjelent a saját naptárában.');
        redirect('oktato/edzeseim.php');
    }
    if ($action === 'release') {
        release_training($id, (int) $instructor['id'], false);
        flash('success', 'Az edzést leadta. A meglévő jelentkezések megmaradtak.');
        redirect('oktato/edzeseim.php');
    }
    throw new AppException('Ismeretlen művelet.');
}, 'oktato/edzeseim.php');
