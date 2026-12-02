<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Tevékenységnapló';
$activeNav = 'naplo.php';
$where = [];
$params = [];
if (!empty($_GET['user_id'])) {
    $where[] = 'a.user_id = ?';
    $params[] = (int) $_GET['user_id'];
}
if (!empty($_GET['action_type']) && isset(activity_actions()[$_GET['action_type']])) {
    $where[] = 'a.action_type = ?';
    $params[] = $_GET['action_type'];
}
if (!empty($_GET['date_from']) && valid_date($_GET['date_from'])) {
    $where[] = 'a.created_at >= ?';
    $params[] = $_GET['date_from'] . ' 00:00:00';
}
if (!empty($_GET['date_to']) && valid_date($_GET['date_to'])) {
    $where[] = 'a.created_at <= ?';
    $params[] = $_GET['date_to'] . ' 23:59:59';
}
if (!empty($_GET['entity_id'])) {
    $where[] = 'a.entity_id = ?';
    $params[] = (int) $_GET['entity_id'];
}
$sql = 'SELECT a.*, u.full_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id';
if ($where !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY a.id DESC LIMIT 200';
$statement = db()->prepare($sql);
$statement->execute($params);
$rows = $statement->fetchAll();
$users = db()->query('SELECT id, full_name, role FROM users ORDER BY full_name')->fetchAll();
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<form class="filters" method="get">
    <label class="field"><span>Felhasználó</span><select name="user_id"><option value="">Összes</option><?php foreach ($users as $user): ?><option value="<?= (int) $user['id'] ?>"<?= selected_if($_GET['user_id'] ?? '', $user['id']) ?>><?= e($user['full_name']) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Művelet</span><select name="action_type"><option value="">Összes</option><?php foreach (activity_actions() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($_GET['action_type'] ?? '', $key) ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Dátumtól</span><input type="date" name="date_from" value="<?= e($_GET['date_from'] ?? '') ?>"></label>
    <label class="field"><span>Dátumig</span><input type="date" name="date_to" value="<?= e($_GET['date_to'] ?? '') ?>"></label>
    <label class="field"><span>Kapcsolódó azonosító</span><input name="entity_id" value="<?= e($_GET['entity_id'] ?? '') ?>"></label>
    <button type="submit">Szűrés</button>
</form>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Időpont</th><th>Felhasználó</th><th>Művelet</th><th>Leírás</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e(format_datetime($row['created_at'])) ?></td>
                <td><?= e($row['full_name'] ?: 'Rendszer') ?> (<?= e($row['user_role'] ?: '–') ?>)</td>
                <td><?= e(label_of(activity_actions(), $row['action_type'])) ?></td>
                <td><?= e($row['description']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
