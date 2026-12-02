<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
$admin = require_admin();

action_guard(static function () use ($admin): void {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'archive') {
        db()->prepare("UPDATE contact_messages SET status = 'archivalt' WHERE id = ?")->execute([$id]);
    } elseif ($action === 'read') {
        db()->prepare("UPDATE contact_messages SET status = 'olvasott' WHERE id = ? AND status = 'uj'")->execute([$id]);
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
    } else {
        throw new AppException('Ismeretlen művelet.');
    }
    log_activity('message_updated', 'Kapcsolati üzenet kezelve.', (int) $admin['id'], 'admin', 'contact_message', $id);
    flash('success', 'Az üzenet állapota frissült.');
    redirect('admin/uzenetek.php' . ($action === 'delete' ? '' : '?id=' . $id));
}, 'admin/uzenetek.php');
