<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();
$pageTitle = 'Jelentkezés lemondása';
$pageDescription = 'Jelentkezés lemondása.';
$noindex = true;
header('X-Robots-Tag: noindex, nofollow');
$kind = ($_GET['tipus'] ?? 'edzes') === 'program' ? 'program' : 'training';
$token = (string) ($_GET['t'] ?? '');
$registration = find_registration_by_token($token, $kind);
$entity = null;
$block = 'A lemondási hivatkozás érvénytelen.';
if ($registration) {
    $entity = $kind === 'training'
        ? fetch_training((int) $registration['training_session_id'], true)
        : fetch_program((int) $registration['program_id'], true);
    $block = $entity ? participant_cancel_block($registration, $entity, $kind) : $block;
}
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <h1>Jelentkezés lemondása</h1>
        <?php if (!$registration || !$entity): ?>
            <p>A lemondási hivatkozás érvénytelen.</p>
        <?php else: ?>
            <ul class="fact-list">
                <li><span>Hivatkozási szám</span><strong><?= e($registration['reference_code']) ?></strong></li>
                <li><span>Megnevezés</span><strong><?= e($entity['name']) ?></strong></li>
                <li><span>Résztvevők</span><strong><?= (int) $registration['participant_count'] ?></strong></li>
                <li><span>Állapot</span><strong><?= e(label_of(registration_statuses(), $registration['status'])) ?></strong></li>
            </ul>
            <?php if ($block === null): ?>
                <form method="post" action="<?= e(url('actions/registration.php')) ?>" data-confirm="Biztosan lemondja a jelentkezést?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel_token">
                    <input type="hidden" name="kind" value="<?= e($kind) ?>">
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <button type="submit">Jelentkezés lemondása</button>
                </form>
            <?php else: ?>
                <p><?= e($block) ?></p>
            <?php endif; ?>
        <?php endif; ?>
        <p><?= e(content('contact_email')) ?> · <?= e(content('contact_phone')) ?></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
