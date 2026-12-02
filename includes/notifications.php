<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function notify_user(int $userId, string $type, string $title, string $body, ?string $link = null): void
{
    $statement = db()->prepare('INSERT INTO notifications (user_id, notification_type, title, body, link_url, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)');
    $statement->execute([$userId, $type, mb_substr($title, 0, 200), $body, $link, sql_now()]);
}

function notify_admins(string $type, string $title, string $body, ?string $link = null): void
{
    $statement = db()->query("SELECT id, email FROM users WHERE role = 'admin' AND is_active = 1");
    foreach ($statement as $admin) {
        notify_user((int) $admin['id'], $type, $title, $body, $link);
    }
}

function unread_notification_count(int $userId): int
{
    $statement = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $statement->execute([$userId]);
    return (int) $statement->fetchColumn();
}

function mark_notification_read(int $userId, int $notificationId): void
{
    $statement = db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $statement->execute([$notificationId, $userId]);
}

function mark_all_notifications_read(int $userId): void
{
    $statement = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
    $statement->execute([$userId]);
}

function admin_email_address(): string
{
    $configured = trim((string) setting('notify_admin_email', ''));
    if (valid_email($configured)) {
        return $configured;
    }
    $contact = content('contact_email', '');
    return valid_email($contact) ? $contact : '';
}

function dispatch_after_commit(array $jobs): void
{
    foreach ($jobs as $job) {
        try {
            $job();
        } catch (Throwable $exception) {
            log_exception($exception);
        }
    }
}
