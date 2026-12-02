<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
$admin = require_admin();

action_guard(static function () use ($admin): void {
    $action = (string) ($_POST['action'] ?? 'save');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'save') {
        if (!empty($_FILES['cover_image']['name'])) {
            $_POST['cover_image'] = store_upload($_FILES['cover_image'], 'programs');
        }
        $saved = save_program($id > 0 ? $id : null, $_POST);
        flash('success', 'A program mentése sikerült.');
        redirect('admin/program.php?id=' . $saved);
    }
    if ($action === 'cancel') {
        cancel_program($id, post_string('cancellation_reason', 2000));
        flash('success', 'A programot lemondtuk.');
        redirect('admin/program.php?id=' . $id);
    }
    throw new AppException('Ismeretlen művelet.');
}, 'admin/programok.php');
