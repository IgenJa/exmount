<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
$user = require_login();

action_guard(static function () use ($user): void {
    $action = (string) ($_POST['action'] ?? '');
    $home = $user['role'] === 'admin' ? 'admin/ertesitesek.php' : 'oktato/ertesitesek.php';
    if ($user['role'] === 'admin' && $action === 'announce') {
        db()->prepare('INSERT INTO announcements (title, body, is_active, created_by, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([post_string('title', 180), post_string('body', 5000), post_bool('is_active'), (int) $user['id'], sql_now()]);
        flash('success', 'A közlemény mentésre került.');
        redirect($home);
    }
    if ($user['role'] === 'admin' && $action === 'announce_toggle') {
        db()->prepare('UPDATE announcements SET is_active = 1 - is_active WHERE id = ?')->execute([(int) $_POST['id']]);
        flash('success', 'A közlemény állapota megváltozott.');
        redirect($home);
    }
    if ($action === 'read_all') {
        mark_all_notifications_read((int) $user['id']);
        flash('success', 'Minden értesítést olvasottnak jelöltünk.');
        redirect($home);
    }
    if ($action === 'read') {
        mark_notification_read((int) $user['id'], (int) ($_POST['id'] ?? 0));
        $link = safe_return((string) ($_POST['link_url'] ?? ''), $home);
        redirect($link);
    }
    throw new AppException('Ismeretlen művelet.');
}, $user['role'] === 'admin' ? 'admin/ertesitesek.php' : 'oktato/ertesitesek.php');
