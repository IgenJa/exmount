<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Edzések';
$activeNav = 'edzesek.php';
$filters = [
    'date_from' => $_GET['date_from'] ?? now_local()->format('Y-m-d'),
    'date_to' => $_GET['date_to'] ?? '',
    'instructor_id' => $_GET['instructor_id'] ?? '',
    'skill_level' => $_GET['skill_level'] ?? '',
    'audience' => $_GET['audience'] ?? '',
    'status' => $_GET['status'] ?? '',
    'q' => trim((string) ($_GET['q'] ?? '')),
    'unassigned' => isset($_GET['unassigned']) ? 1 : 0,
];
$sessions = query_trainings($filters, 'admin');
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<p><a class="button" href="<?= e(url('admin/edzes.php')) ?>">Új edzés</a></p>
<form class="filters" method="get">
    <label class="field"><span>Keresés</span><input name="q" value="<?= e($filters['q']) ?>"></label>
    <label class="field"><span>Dátumtól</span><input type="date" name="date_from" value="<?= e($filters['date_from']) ?>"></label>
    <label class="field"><span>Dátumig</span><input type="date" name="date_to" value="<?= e($filters['date_to']) ?>"></label>
    <label class="field"><span>Állapot</span>
        <select name="status"><option value="">Összes</option><?php foreach (training_statuses() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($filters['status'], $key) ?>><?= e($label) ?></option><?php endforeach; ?></select>
    </label>
    <label class="field"><span>Oktató</span>
        <select name="instructor_id"><option value="">Összes</option><?php foreach (instructor_choices() as $instructor): ?><option value="<?= (int) $instructor['id'] ?>"<?= selected_if($filters['instructor_id'], $instructor['id']) ?>><?= e($instructor['full_name']) ?></option><?php endforeach; ?></select>
    </label>
    <label class="field"><span>Tudásszint</span>
        <select name="skill_level"><option value="">Összes</option><?php foreach (skill_levels() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($filters['skill_level'], $key) ?>><?= e($label) ?></option><?php endforeach; ?></select>
    </label>
    <label class="field"><span>Korosztály</span>
        <select name="audience"><option value="">Összes</option><?php foreach (audiences() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($filters['audience'], $key) ?>><?= e($label) ?></option><?php endforeach; ?></select>
    </label>
    <label class="check"><input type="checkbox" name="unassigned" value="1" <?= checked_if($filters['unassigned']) ?>> Csak oktató nélkül</label>
    <button type="submit">Szűrés</button>
</form>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Edzés</th><th>Időpont</th><th>Oktató</th><th>Létszám</th><th>Állapot</th></tr></thead>
        <tbody>
        <?php foreach ($sessions as $session): ?>
            <tr>
                <td><a href="<?= e(url('admin/edzes.php?id=' . (int) $session['id'])) ?>"><?= e($session['name']) ?></a>
                    <?php if (needs_instructor_attention($session)): ?><span class="urgent">Sürgős: nincs oktató</span><?php endif; ?>
                </td>
                <td><?= e(format_date($session['session_date'])) ?> <?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?></td>
                <td><?= e($session['instructor_name'] ?: 'Nincs') ?></td>
                <td><?= (int) $session['registered_count'] ?> / <?= (int) $session['max_participants'] ?> (szabad: <?= (int) $session['remaining_places'] ?>)</td>
                <td><span class="badge status-<?= e($session['status']) ?>"><?= e(label_of(training_statuses(), $session['status'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
