<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
$user = require_instructor();
$pageTitle = 'Áttekintés';
$activeNav = 'index.php';
$today = now_local()->format('Y-m-d');
$mine = query_trainings(['instructor_id' => (int) $user['id'], 'date_from' => $today], 'instructor');
$upcoming = array_values(array_filter($mine, static fn (array $session): bool => !in_array($session['status'], ['lemondva', 'teljesitve'], true)));
$next = $upcoming[0] ?? null;
$claimable = query_trainings([], 'claimable');
$monthStart = now_local()->format('Y-m-01');
$monthEnd = now_local()->format('Y-m-t');
$monthCount = count(query_trainings(['instructor_id' => (int) $user['id'], 'date_from' => $monthStart, 'date_to' => $monthEnd], 'instructor'));
$notes = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 5');
$notes->execute([(int) $user['id']]);
$announcements = db()->query('SELECT * FROM announcements WHERE is_active = 1 ORDER BY id DESC LIMIT 5')->fetchAll();
require dirname(__DIR__) . '/includes/instructor-header.php';
?>
<?php if ($announcements !== []): ?>
    <section class="confirm-note">
        <h2>Közlemények</h2>
        <?php foreach ($announcements as $item): ?>
            <p><strong><?= e($item['title']) ?></strong><br><?= e($item['body']) ?></p>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<div class="stats stack-top">
    <article class="stat"><b><?= $next ? e(format_date($next['session_date']) . ' ' . format_time($next['start_time'])) : '–' ?></b>Következő edzés</article>
    <article class="stat"><b><?= count($upcoming) ?></b>Közelgő saját edzés</article>
    <article class="stat"><b><?= count($claimable) ?></b>Felvehető edzés</article>
    <article class="stat"><b><?= $monthCount ?></b>Ebben a hónapban</article>
</div>
<h2>Közelgő edzések</h2>
<?php if ($upcoming === []): ?><p class="empty">Nincs közelgő edzése.</p><?php endif; ?>
<?php foreach (array_slice($upcoming, 0, 5) as $session): ?>
    <a class="agenda-item" href="<?= e(url('oktato/resztvevok.php?edzes=' . (int) $session['id'])) ?>">
        <strong><?= e(format_date($session['session_date'])) ?> <?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?></strong>
        <?= e($session['name']) ?> · <?= (int) $session['registered_count'] ?> fő
    </a>
<?php endforeach; ?>
<h2>Értesítések</h2>
<?php foreach ($notes as $note): ?>
    <p><?= (int) $note['is_read'] === 0 ? 'Új: ' : '' ?><?= e($note['title']) ?></p>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/includes/instructor-footer.php'; ?>
