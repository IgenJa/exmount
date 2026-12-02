<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();

$meta = page_meta('trainings', 'Edzések', 'Meghirdetett edzések és jelentkezés.');
$pageTitle = $meta['title'];
$pageDescription = $meta['description'];
$view = ($_GET['nezet'] ?? 'lista') === 'naptar' ? 'naptar' : 'lista';
$month = parse_calendar_date(($_GET['honap'] ?? now_local()->format('Y-m-01')) . (strlen((string) ($_GET['honap'] ?? '')) === 7 ? '-01' : ''));
if (!empty($_GET['honap']) && preg_match('/^\d{4}-\d{2}$/', (string) $_GET['honap'])) {
    $month = new DateTime($_GET['honap'] . '-01', app_timezone());
}
$filters = [
    'date_from' => $_GET['date_from'] ?? ($view === 'lista' ? now_local()->format('Y-m-d') : $month->format('Y-m-01')),
    'date_to' => $_GET['date_to'] ?? ($view === 'naptar' ? $month->format('Y-m-t') : ''),
    'instructor_id' => $_GET['instructor_id'] ?? '',
    'skill_level' => $_GET['skill_level'] ?? '',
    'audience' => $_GET['audience'] ?? '',
    'age_group_id' => $_GET['age_group_id'] ?? '',
    'available_only' => isset($_GET['available_only']) ? 1 : 0,
];
if ($view === 'lista' && $filters['date_to'] === '') {
    unset($filters['date_to']);
}
$sessions = query_trainings($filters, 'public');
$instructors = db()->query("SELECT u.id, u.full_name FROM users u JOIN training_sessions t ON t.instructor_id = u.id WHERE t.is_public = 1 AND t.show_instructor_publicly = 1 GROUP BY u.id, u.full_name ORDER BY u.full_name")->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <h1>Edzések</h1>
        <div class="view-switch">
            <a class="<?= $view === 'lista' ? 'is-active' : '' ?>" href="<?= e(url('edzesek.php?nezet=lista')) ?>">Lista</a>
            <a class="<?= $view === 'naptar' ? 'is-active' : '' ?>" href="<?= e(url('edzesek.php?nezet=naptar&honap=' . $month->format('Y-m'))) ?>">Naptár</a>
        </div>
        <form class="filters" method="get">
            <input type="hidden" name="nezet" value="<?= e($view) ?>">
            <?php if ($view === 'naptar'): ?><input type="hidden" name="honap" value="<?= e($month->format('Y-m')) ?>"><?php endif; ?>
            <label class="field"><span>Dátumtól</span><input type="date" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>"></label>
            <label class="field"><span>Dátumig</span><input type="date" name="date_to" value="<?= e($_GET['date_to'] ?? ($filters['date_to'] ?? '')) ?>"></label>
            <label class="field"><span>Oktató</span>
                <select name="instructor_id">
                    <option value="">Összes</option>
                    <?php foreach ($instructors as $instructor): ?>
                        <option value="<?= (int) $instructor['id'] ?>"<?= selected_if($_GET['instructor_id'] ?? '', $instructor['id']) ?>><?= e($instructor['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field"><span>Tudásszint</span>
                <select name="skill_level">
                    <option value="">Összes</option>
                    <?php foreach (skill_levels() as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= selected_if($_GET['skill_level'] ?? '', $key) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field"><span>Korosztály</span>
                <select name="audience">
                    <option value="">Összes</option>
                    <?php foreach (audiences() as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= selected_if($_GET['audience'] ?? '', $key) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field"><span>Életkori csoport</span>
                <select name="age_group_id">
                    <option value="">Összes</option>
                    <?php foreach (age_group_rows() as $group): ?>
                        <option value="<?= (int) $group['id'] ?>"<?= selected_if($_GET['age_group_id'] ?? '', $group['id']) ?>><?= e($group['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="check"><input type="checkbox" name="available_only" value="1" <?= checked_if(isset($_GET['available_only'])) ?>> Csak szabad hellyel</label>
            <button type="submit">Szűrés</button>
        </form>
        <?php if ($view === 'lista'): ?>
            <?php render_training_list($sessions); ?>
        <?php else: ?>
            <?php
            $grouped = group_sessions_by_date($sessions);
            $prev = (clone $month)->modify('-1 month')->format('Y-m');
            $next = (clone $month)->modify('+1 month')->format('Y-m');
            ?>
            <p>
                <a href="<?= e(url('edzesek.php?nezet=naptar&honap=' . $prev)) ?>">Előző hónap</a>
                · <strong><?= e($month->format('Y') . '. ' . hu_month((int) $month->format('n'))) ?></strong> ·
                <a href="<?= e(url('edzesek.php?nezet=naptar&honap=' . $next)) ?>">Következő hónap</a>
            </p>
            <table class="calendar">
                <thead><tr><?php for ($day = 1; $day <= 7; $day++): ?><th scope="col"><?= e(hu_weekday($day)) ?></th><?php endfor; ?></tr></thead>
                <tbody>
                <?php foreach (calendar_month_matrix($month) as $week): ?>
                    <tr>
                        <?php foreach ($week as $cell): ?>
                            <td class="<?= $cell['in_month'] ? '' : 'out' ?><?= $cell['date'] === now_local()->format('Y-m-d') ? ' today' : '' ?>">
                                <strong><?= (int) $cell['day'] ?></strong>
                                <?php foreach ($grouped[$cell['date']] ?? [] as $session): ?>
                                    <a class="cal-item" href="<?= e(url('edzes.php?id=' . (int) $session['id'])) ?>"><?= e(format_time($session['start_time']) . ' ' . $session['name']) ?></a>
                                <?php endforeach; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
