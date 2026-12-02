<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
$user = require_instructor();
$pageTitle = 'Felvehető edzések';
$activeNav = 'felveheto.php';
$sessions = query_trainings([], 'claimable');
require dirname(__DIR__) . '/includes/instructor-header.php';
?>
<?php if ($sessions === []): ?><p class="empty">Jelenleg nincs felvehető edzés.</p><?php endif; ?>
<?php foreach ($sessions as $session): ?>
    <article class="session-row">
        <div>
            <h2><?= e($session['name']) ?></h2>
            <p><?= e(format_date($session['session_date'])) ?> <?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?></p>
            <p class="session-meta"><?= e(label_of(skill_levels(), $session['skill_level'])) ?> · <?= e(label_of(audiences(), $session['target_audience'])) ?>
                <?php if ($session['age_groups']): ?> · <?= e(implode(', ', array_column($session['age_groups'], 'name'))) ?><?php endif; ?>
            </p>
            <p>Létszám: <?= (int) $session['max_participants'] ?> · jelentkezők: <?= (int) $session['registered_count'] ?></p>
            <?php if ($session['description']): ?><p><?= e($session['description']) ?></p><?php endif; ?>
        </div>
        <form method="post" action="<?= e(url('actions/claim.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="claim">
            <input type="hidden" name="id" value="<?= (int) $session['id'] ?>">
            <button type="submit">Edzés felvétele</button>
        </form>
    </article>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/includes/instructor-footer.php'; ?>
