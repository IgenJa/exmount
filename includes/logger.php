<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function log_activity(
    string $action,
    string $description,
    ?int $userId = null,
    ?string $role = null,
    ?string $entityType = null,
    ?int $entityId = null,
    bool $fillUser = true
): void {
    if ($fillUser && $userId === null && function_exists('current_user')) {
        $current = current_user();
        if ($current) {
            $userId = (int) $current['id'];
            $role = $current['role'];
        }
    }
    $description = mb_substr(trim($description), 0, 500);
    $statement = db()->prepare('INSERT INTO activity_logs (user_id, user_role, action_type, entity_type, entity_id, description, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $statement->execute([
        $userId,
        $role,
        $action,
        $entityType,
        $entityId,
        $description,
        sql_now(),
    ]);
}
