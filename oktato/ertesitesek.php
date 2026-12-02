<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
$user = require_instructor();
$pageTitle = 'Értesítések';
$activeNav = 'ertesitesek.php';
$notes = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100');
$notes->execute([(int) $user['id']]);
require dirname(__DIR__) . '/includes/instructor-header.php';
?>
<form method="post" action="<?= e(url('actions/notification.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="read_all">
    <button type="submit">Összes olvasottnak jelölése</button>
</form>
<?php foreach ($notes as $note): ?>
    <article class="form-panel stack-top">
        <h2><?= e($note['title']) ?></h2>
        <p><?= e($note['body']) ?></p>
        <p class="session-meta"><?= e(format_datetime($note['created_at'])) ?><?= (int) $note['is_read'] === 0 ? ' · olvasatlan' : '' ?></p>
        <?php if ($note['link_url']): ?>
            <form method="post" action="<?= e(url('actions/notification.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="read">
                <input type="hidden" name="id" value="<?= (int) $note['id'] ?>">
                <input type="hidden" name="link_url" value="<?= e($note['link_url']) ?>">
                <button type="submit">Megnyitás</button>
            </form>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/includes/instructor-footer.php'; ?>
