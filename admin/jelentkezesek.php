<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Edzésjelentkezések';
$activeNav = 'jelentkezesek.php';
$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'status' => $_GET['status'] ?? '',
    'entity_id' => $_GET['entity_id'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$countResult = search_registrations('training', $filters, 1, 0);
$pager = paginate($countResult['total'], $page, 25);
$result = search_registrations('training', $filters, $pager['per_page'], $pager['offset']);
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<form class="filters" method="get">
    <label class="field"><span>Név, e-mail vagy hivatkozás</span><input name="q" value="<?= e($filters['q']) ?>"></label>
    <label class="field"><span>Edzés azonosító</span><input name="entity_id" value="<?= e($filters['entity_id']) ?>"></label>
    <label class="field"><span>Állapot</span><select name="status"><option value="">Összes</option><?php foreach (registration_statuses() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($filters['status'], $key) ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Dátumtól</span><input type="date" name="date_from" value="<?= e($filters['date_from']) ?>"></label>
    <label class="field"><span>Dátumig</span><input type="date" name="date_to" value="<?= e($filters['date_to']) ?>"></label>
    <button type="submit">Szűrés</button>
</form>
<form method="post" action="<?= e(url('actions/export.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="kind" value="training">
    <input type="hidden" name="q" value="<?= e($filters['q']) ?>">
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <input type="hidden" name="entity_id" value="<?= e($filters['entity_id']) ?>">
    <button type="submit">CSV export</button>
</form>
<div class="table-wrap stack-top">
    <table class="data">
        <thead><tr><th>Hivatkozás</th><th>Név</th><th>Edzés</th><th>Fő</th><th>Állapot</th><th>Rögzítve</th></tr></thead>
        <tbody>
        <?php foreach ($result['rows'] as $row): ?>
            <tr>
                <td><a href="<?= e(url('admin/jelentkezes.php?id=' . (int) $row['id'])) ?>"><?= e($row['reference_code']) ?></a></td>
                <td><?= e($row['contact_name']) ?><br><?= e($row['email']) ?></td>
                <td><?= e($row['entity_name']) ?><br><?= e(format_date($row['session_date'])) ?> <?= e(format_time($row['start_time'])) ?></td>
                <td><?= (int) $row['participant_count'] ?></td>
                <td><?= e(label_of(registration_statuses(), $row['status'])) ?></td>
                <td><?= e(format_datetime($row['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php render_pagination($pager, 'admin/jelentkezesek.php?' . http_build_query(array_filter($filters, static fn ($value): bool => $value !== '' && $value !== null))); ?>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
