<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Naptár';
$activeNav = 'naptar.php';
$view = (string) ($_GET['nezet'] ?? 'honap');
if (!in_array($view, ['nap', 'het', 'honap', 'lista'], true)) {
    $view = 'honap';
}
$anchor = parse_calendar_date($_GET['datum'] ?? null);
if ($view === 'nap') {
    $from = $to = $anchor->format('Y-m-d');
} elseif ($view === 'het') {
    $days = week_dates($anchor);
    $from = $days[0];
    $to = $days[6];
} elseif ($view === 'lista') {
    $from = $_GET['date_from'] ?? $anchor->format('Y-m-d');
    $to = $_GET['date_to'] ?? '';
} else {
    $from = $anchor->format('Y-m-01');
    $to = $anchor->format('Y-m-t');
}
$filters = [
    'date_from' => $from,
    'date_to' => $to,
    'instructor_id' => $_GET['instructor_id'] ?? '',
    'status' => $_GET['status'] ?? '',
    'skill_level' => $_GET['skill_level'] ?? '',
    'audience' => $_GET['audience'] ?? '',
];
$sessions = query_trainings($filters, 'admin');
$grouped = group_sessions_by_date($sessions);
$base = 'admin/naptar.php?nezet=' . urlencode($view) . '&datum=' . urlencode($anchor->format('Y-m-d'));
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="view-switch">
    <?php foreach (['nap' => 'Napi', 'het' => 'Heti', 'honap' => 'Havi', 'lista' => 'Lista'] as $key => $label): ?>
        <a class="<?= $view === $key ? 'is-active' : '' ?>" href="<?= e(url('admin/naptar.php?nezet=' . $key . '&datum=' . $anchor->format('Y-m-d'))) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>
<form class="filters" method="get">
    <input type="hidden" name="nezet" value="<?= e($view) ?>">
    <input type="hidden" name="datum" value="<?= e($anchor->format('Y-m-d')) ?>">
    <label class="field"><span>Dátum</span><input type="date" name="datum" value="<?= e($anchor->format('Y-m-d')) ?>"></label>
    <label class="field"><span>Oktató</span><select name="instructor_id"><option value="">Összes</option><?php foreach (instructor_choices() as $instructor): ?><option value="<?= (int) $instructor['id'] ?>"<?= selected_if($_GET['instructor_id'] ?? '', $instructor['id']) ?>><?= e($instructor['full_name']) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Állapot</span><select name="status"><option value="">Összes</option><?php foreach (training_statuses() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($_GET['status'] ?? '', $key) ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Tudásszint</span><select name="skill_level"><option value="">Összes</option><?php foreach (skill_levels() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($_GET['skill_level'] ?? '', $key) ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Korosztály</span><select name="audience"><option value="">Összes</option><?php foreach (audiences() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($_GET['audience'] ?? '', $key) ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <button type="submit">Szűrés</button>
</form>
<p>
    <a href="<?= e(url('admin/naptar.php?nezet=' . $view . '&datum=' . (clone $anchor)->modify($view === 'honap' ? '-1 month' : ($view === 'het' ? '-7 days' : '-1 day'))->format('Y-m-d'))) ?>">Előző</a>
    · <?= e($anchor->format('Y. m. d.')) ?> ·
    <a href="<?= e(url('admin/naptar.php?nezet=' . $view . '&datum=' . (clone $anchor)->modify($view === 'honap' ? '+1 month' : ($view === 'het' ? '+7 days' : '+1 day'))->format('Y-m-d'))) ?>">Következő</a>
</p>
<?php
$renderItem = static function (array $session): void {
    $class = 'cal-item';
    if (empty($session['instructor_id'])) {
        $class .= ' unassigned';
    }
    if ($session['status'] === 'lemondva') {
        $class .= ' cancelled';
    }
    echo '<a class="' . e($class) . '" href="' . e(url('admin/edzes.php?id=' . (int) $session['id'])) . '">' . e(format_time($session['start_time']) . ' ' . $session['name']);
    if (needs_instructor_attention($session)) {
        echo ' – oktató szükséges';
    }
    echo '</a>';
};
?>
<?php if ($view === 'honap'): ?>
    <table class="calendar">
        <thead><tr><?php for ($day = 1; $day <= 7; $day++): ?><th><?= e(hu_weekday_short($day)) ?></th><?php endfor; ?></tr></thead>
        <tbody>
        <?php foreach (calendar_month_matrix($anchor) as $week): ?>
            <tr>
                <?php foreach ($week as $cell): ?>
                    <td class="<?= $cell['in_month'] ? '' : 'out' ?>">
                        <strong><?= (int) $cell['day'] ?></strong>
                        <?php foreach ($grouped[$cell['date']] ?? [] as $session) { $renderItem($session); } ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php elseif ($view === 'het'): ?>
    <div class="week-grid">
        <?php foreach (week_dates($anchor) as $day): ?>
            <section class="week-col">
                <h3><?= e(hu_weekday((int) (new DateTime($day))->format('N'))) ?> <?= e(format_date($day)) ?></h3>
                <?php foreach ($grouped[$day] ?? [] as $session) { $renderItem($session); } ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <?php if ($sessions === []): ?><p class="empty">Nincs edzés ebben az időszakban.</p><?php endif; ?>
    <?php foreach ($sessions as $session): ?>
        <a class="agenda-item" href="<?= e(url('admin/edzes.php?id=' . (int) $session['id'])) ?>">
            <strong><?= e(format_date($session['session_date'])) ?> <?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?></strong>
            <?= e($session['name']) ?>
            · <?= e($session['instructor_name'] ?: 'Nincs oktató') ?>
            · <?= (int) $session['registered_count'] ?>/<?= (int) $session['max_participants'] ?>
            · <?= e(label_of(training_statuses(), $session['status'])) ?>
            <?php if (needs_instructor_attention($session)): ?><span class="urgent">Oktató szükséges</span><?php endif; ?>
        </a>
    <?php endforeach; ?>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
