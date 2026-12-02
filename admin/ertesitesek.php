<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
$admin = require_admin();
$pageTitle = 'Értesítések';
$activeNav = 'ertesitesek.php';
$rows = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100');
$rows->execute([(int) $admin['id']]);
$notes = $rows->fetchAll();
$announcements = db()->query('SELECT * FROM announcements ORDER BY id DESC LIMIT 30')->fetchAll();
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<form method="post" action="<?= e(url('actions/notification.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="read_all">
    <button type="submit">Összes olvasottnak jelölése</button>
</form>
<div class="stack-top">
    <?php foreach ($notes as $note): ?>
        <article class="session-row">
            <div>
                <h2><?= e($note['title']) ?><?= (int) $note['is_read'] === 0 ? ' · új' : '' ?></h2>
                <p><?= e($note['body']) ?></p>
                <p class="session-meta"><?= e(format_datetime($note['created_at'])) ?></p>
                <?php if ((int) $note['is_read'] === 0): ?>
                    <form method="post" action="<?= e(url('actions/notification.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="read">
                        <input type="hidden" name="id" value="<?= (int) $note['id'] ?>">
                        <input type="hidden" name="link_url" value="<?= e($note['link_url'] ?: 'admin/ertesitesek.php') ?>">
                        <button type="submit"><?= $note['link_url'] ? 'Megnyitás' : 'Olvasott' ?></button>
                    </form>
                <?php elseif ($note['link_url']): ?>
                    <a href="<?= e(url($note['link_url'])) ?>">Megnyitás</a>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<h2>Közlemény oktatóknak</h2>
<form class="form-panel stack" method="post" action="<?= e(url('actions/notification.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="announce">
    <label class="field"><span>Cím</span><input name="title" required></label>
    <label class="field"><span>Szöveg</span><textarea name="body" required></textarea></label>
    <label class="check"><input type="checkbox" name="is_active" value="1" checked> Aktív</label>
    <button type="submit">Közlemény mentése</button>
</form>
<?php foreach ($announcements as $item): ?>
    <form method="post" action="<?= e(url('actions/notification.php')) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="announce_toggle"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
        <p><strong><?= e($item['title']) ?></strong> – <?= (int) $item['is_active'] === 1 ? 'aktív' : 'rejtett' ?></p>
        <button type="submit">Állapot váltása</button>
    </form>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
