<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
$user = require_instructor();
$pageTitle = 'Naptár';
$activeNav = 'naptar.php';
$anchor = parse_calendar_date($_GET['datum'] ?? null);
$view = ($_GET['nezet'] ?? 'lista') === 'honap' ? 'honap' : 'lista';
$from = $view === 'honap' ? $anchor->format('Y-m-01') : $anchor->format('Y-m-d');
$to = $view === 'honap' ? $anchor->format('Y-m-t') : (clone $anchor)->modify('+21 days')->format('Y-m-d');
$sessions = query_trainings(['instructor_id' => (int) $user['id'], 'date_from' => $from, 'date_to' => $to], 'instructor');
$grouped = group_sessions_by_date($sessions);
require dirname(__DIR__) . '/includes/instructor-header.php';
?>
<div class="view-switch">
    <a class="<?= $view === 'lista' ? 'is-active' : '' ?>" href="<?= e(url('oktato/naptar.php?nezet=lista&datum=' . $anchor->format('Y-m-d'))) ?>">Lista</a>
    <a class="<?= $view === 'honap' ? 'is-active' : '' ?>" href="<?= e(url('oktato/naptar.php?nezet=honap&datum=' . $anchor->format('Y-m-d'))) ?>">Hónap</a>
</div>
<p>
    <a href="<?= e(url('oktato/naptar.php?nezet=' . $view . '&datum=' . (clone $anchor)->modify($view === 'honap' ? '-1 month' : '-7 days')->format('Y-m-d'))) ?>">Előző</a>
    · <?= e($anchor->format('Y. m. d.')) ?> ·
    <a href="<?= e(url('oktato/naptar.php?nezet=' . $view . '&datum=' . (clone $anchor)->modify($view === 'honap' ? '+1 month' : '+7 days')->format('Y-m-d'))) ?>">Következő</a>
</p>
<?php if ($view === 'honap'): ?>
    <table class="calendar">
        <thead><tr><?php for ($day = 1; $day <= 7; $day++): ?><th><?= e(hu_weekday_short($day)) ?></th><?php endfor; ?></tr></thead>
        <tbody>
        <?php foreach (calendar_month_matrix($anchor) as $week): ?>
            <tr>
                <?php foreach ($week as $cell): ?>
                    <td class="<?= $cell['in_month'] ? '' : 'out' ?>">
                        <strong><?= (int) $cell['day'] ?></strong>
                        <?php foreach ($grouped[$cell['date']] ?? [] as $session): ?>
                            <a class="cal-item" href="<?= e(url('oktato/resztvevok.php?edzes=' . (int) $session['id'])) ?>"><?= e(format_time($session['start_time']) . ' ' . $session['name']) ?> · <?= (int) $session['registered_count'] ?> fő</a>
                        <?php endforeach; ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <?php foreach ($sessions as $session): ?>
        <a class="agenda-item" href="<?= e(url('oktato/resztvevok.php?edzes=' . (int) $session['id'])) ?>">
            <strong><?= e(format_date($session['session_date'])) ?> <?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?></strong>
            <?= e($session['name']) ?> · <?= (int) $session['registered_count'] ?> fő · <?= e(label_of(training_statuses(), $session['status'])) ?>
        </a>
    <?php endforeach; ?>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/instructor-footer.php'; ?>
