<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Programjelentkezések';
$activeNav = 'program-jelentkezesek.php';
$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'status' => $_GET['status'] ?? '',
    'entity_id' => $_GET['entity_id'] ?? '',
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$total = search_registrations('program', $filters, 1, 0)['total'];
$pager = paginate($total, $page, 25);
$result = search_registrations('program', $filters, $pager['per_page'], $pager['offset']);
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<form class="filters" method="get">
    <label class="field"><span>Keresés</span><input name="q" value="<?= e($filters['q']) ?>"></label>
    <label class="field"><span>Program azonosító</span><input name="entity_id" value="<?= e($filters['entity_id']) ?>"></label>
    <label class="field"><span>Állapot</span><select name="status"><option value="">Összes</option><?php foreach (registration_statuses() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($filters['status'], $key) ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <button type="submit">Szűrés</button>
</form>
<form method="post" action="<?= e(url('actions/export.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="kind" value="program"><input type="hidden" name="q" value="<?= e($filters['q']) ?>"><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><input type="hidden" name="entity_id" value="<?= e($filters['entity_id']) ?>">
    <button type="submit">CSV export</button>
</form>
<div class="table-wrap stack-top">
    <table class="data">
        <thead><tr><th>Hivatkozás</th><th>Név</th><th>Program</th><th>Fő</th><th>Állapot</th></tr></thead>
        <tbody>
        <?php foreach ($result['rows'] as $row): ?>
            <tr>
                <td><a href="<?= e(url('admin/program-jelentkezes.php?id=' . (int) $row['id'])) ?>"><?= e($row['reference_code']) ?></a></td>
                <td><?= e($row['contact_name']) ?><br><?= e($row['email']) ?></td>
                <td><?= e($row['entity_name']) ?></td>
                <td><?= (int) $row['participant_count'] ?></td>
                <td><?= e(label_of(registration_statuses(), $row['status'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
