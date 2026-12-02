<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
$user = require_instructor();
$pageTitle = 'Saját edzéseim';
$activeNav = 'edzeseim.php';
$sessions = query_trainings(['instructor_id' => (int) $user['id'], 'date_from' => now_local()->format('Y-m-d')], 'instructor');
require dirname(__DIR__) . '/includes/instructor-header.php';
?>
<?php if ($sessions === []): ?><p class="empty">Nincs közelgő saját edzés.</p><?php endif; ?>
<?php foreach ($sessions as $session): ?>
    <article class="form-panel stack-top">
        <h2><?= e($session['name']) ?></h2>
        <p><?= e(format_date($session['session_date'])) ?> <?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?> · <?= (int) $session['registered_count'] ?> fő · <?= e(label_of(training_statuses(), $session['status'])) ?></p>
        <p><a href="<?= e(url('oktato/resztvevok.php?edzes=' . (int) $session['id'])) ?>">Résztvevők</a></p>
        <?php if (release_allowed($session, false)): ?>
            <form method="post" action="<?= e(url('actions/claim.php')) ?>" data-confirm="Biztosan leadja ezt az edzést? A meglévő jelentkezések megmaradnak.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="release">
                <input type="hidden" name="id" value="<?= (int) $session['id'] ?>">
                <button type="submit">Edzés leadása</button>
            </form>
        <?php elseif (!in_array($session['status'], ['lemondva', 'teljesitve'], true) && !session_has_started($session)): ?>
            <p>Az edzés leadási határideje lejárt. Az edzés kezdete előtt <?= (int) setting('instructor_release_hours', '24') ?> órával már nem adható le. Forduljon az adminisztrátorhoz.</p>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/includes/instructor-footer.php'; ?>
