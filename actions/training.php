<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
$admin = require_admin();
$action = (string) ($_POST['action'] ?? 'save');
$fallback = 'admin/edzesek.php';

action_guard(static function () use ($action, $admin, $fallback): void {
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'save') {
        $saved = save_training($id > 0 ? $id : null, $_POST, (int) $admin['id']);
        flash('success', 'Az edzés mentése sikerült.');
        redirect('admin/edzes.php?id=' . $saved);
    }
    if ($action === 'duplicate') {
        $saved = duplicate_training($id, $_POST, (int) $admin['id']);
        flash('success', 'Az edzés másolata elkészült. A jelentkezések nem kerültek át.');
        redirect('admin/edzes.php?id=' . $saved);
    }
    if ($action === 'cancel') {
        cancel_training($id, post_string('cancellation_reason', 2000), (int) $admin['id']);
        flash('success', 'Az edzést lemondtuk. A résztvevők és az oktató értesítést kapnak.');
        redirect('admin/edzes.php?id=' . $id);
    }
    if ($action === 'complete') {
        complete_training($id, (int) $admin['id']);
        flash('success', 'Az edzést teljesítettnek jelöltük.');
        redirect('admin/edzes.php?id=' . $id);
    }
    if ($action === 'delete') {
        delete_draft_training($id, (int) $admin['id']);
        flash('success', 'A piszkozatot töröltük.');
        redirect('admin/edzesek.php');
    }
    if ($action === 'release') {
        $session = fetch_training($id, true);
        if (!$session || empty($session['instructor_id'])) {
            throw new AppException('Az edzésnek nincs oktatója.');
        }
        release_training($id, (int) $session['instructor_id'], true);
        flash('success', 'Az oktatót leválasztottuk. A jelentkezések megmaradtak.');
        redirect('admin/edzes.php?id=' . $id);
    }
    throw new AppException('Ismeretlen művelet.');
}, $fallback);
