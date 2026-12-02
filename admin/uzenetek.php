<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Üzenetek';
$activeNav = 'uzenetek.php';
$selectedId = (int) ($_GET['id'] ?? 0);
if ($selectedId) {
    db()->prepare("UPDATE contact_messages SET status = 'olvasott' WHERE id = ? AND status = 'uj'")->execute([$selectedId]);
}
$rows = db()->query('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 200')->fetchAll();
$selected = null;
foreach ($rows as $row) {
    if ((int) $row['id'] === $selectedId) {
        $selected = $row;
    }
}
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="two-col">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Feladó</th><th>Tárgy</th><th>Állapot</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><a href="<?= e(url('admin/uzenetek.php?id=' . (int) $row['id'])) ?>"><?= e($row['sender_name']) ?></a></td>
                    <td><?= e($row['subject']) ?></td>
                    <td><?= e($row['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div>
        <?php if ($selected): ?>
            <h2><?= e($selected['subject']) ?></h2>
            <p><?= e($selected['sender_name']) ?> · <?= e($selected['email']) ?> · <?= e(format_datetime($selected['created_at'])) ?></p>
            <div class="form-panel"><?= text_block($selected['message']) ?></div>
            <form method="post" action="<?= e(url('actions/message.php')) ?>">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $selected['id'] ?>"><input type="hidden" name="action" value="archive">
                <button type="submit">Archiválás</button>
            </form>
            <form method="post" action="<?= e(url('actions/message.php')) ?>" data-confirm="Véglegesen törli az üzenetet?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $selected['id'] ?>"><input type="hidden" name="action" value="delete">
                <button class="danger-button" type="submit">Törlés</button>
            </form>
        <?php else: ?>
            <p class="empty">Válasszon egy üzenetet.</p>
        <?php endif; ?>
    </div>
</div>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
