<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$registration = load_registration('program', (int) ($_GET['id'] ?? 0));
if (!$registration) {
    http_response_code(404);
    exit('A jelentkezés nem található.');
}
$pageTitle = 'Programjelentkezés';
$activeNav = 'program-jelentkezesek.php';
$program = $registration['entity'];
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<h2><?= e($registration['reference_code']) ?></h2>
<p><?= e($program['name'] ?? '') ?> · <?= e($registration['contact_name']) ?> · <?= e($registration['email']) ?> · <?= e($registration['phone']) ?></p>
<ul>
    <?php foreach ($registration['participants'] as $person): ?>
        <li><?= e($person['full_name']) ?><?= (int) $person['is_child'] === 1 ? ' (gyerek)' : '' ?></li>
    <?php endforeach; ?>
</ul>
<?php if ($registration['status'] === 'aktiv'): ?>
    <form method="post" action="<?= e(url('actions/registration.php')) ?>" data-confirm="Lemondja a programjelentkezést?">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="admin_cancel">
        <input type="hidden" name="kind" value="program">
        <input type="hidden" name="registration_id" value="<?= (int) $registration['id'] ?>">
        <input type="hidden" name="return_to" value="<?= e('admin/program-jelentkezes.php?id=' . (int) $registration['id']) ?>">
        <button class="danger-button" type="submit">Lemondás</button>
    </form>
<?php endif; ?>
<?php if (empty($registration['anonymized_at'])): ?>
    <form method="post" action="<?= e(url('actions/registration.php')) ?>" data-confirm="Anonimizálja az adatokat?">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="anonymize">
        <input type="hidden" name="kind" value="program">
        <input type="hidden" name="registration_id" value="<?= (int) $registration['id'] ?>">
        <input type="hidden" name="return_to" value="<?= e('admin/program-jelentkezes.php?id=' . (int) $registration['id']) ?>">
        <button type="submit">Anonimizálás</button>
    </form>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
