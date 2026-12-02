<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
$user = require_instructor();
$pageTitle = 'Korábbi edzéseim';
$activeNav = 'korabbi.php';
$sessions = query_trainings([
    'instructor_id' => (int) $user['id'],
    'date_to' => (clone now_local())->modify('-1 day')->format('Y-m-d'),
], 'instructor');
require dirname(__DIR__) . '/includes/instructor-header.php';
?>
<?php if ($sessions === []): ?><p class="empty">Még nincs korábbi edzése.</p><?php endif; ?>
<?php foreach (array_reverse($sessions) as $session): ?>
    <a class="agenda-item" href="<?= e(url('oktato/resztvevok.php?edzes=' . (int) $session['id'])) ?>">
        <?= e(format_date($session['session_date'])) ?> <?= e(format_time($session['start_time'])) ?> – <?= e($session['name']) ?> · <?= e(label_of(training_statuses(), $session['status'])) ?>
    </a>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/includes/instructor-footer.php'; ?>
