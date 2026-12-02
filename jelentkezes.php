<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['refresh_fields'])) {
    csrf_verify();
    form_remember($_POST, []);
    redirect('jelentkezes.php?id=' . (int) ($_POST['entity_id'] ?? 0));
}

$session = fetch_training((int) ($_GET['id'] ?? 0), false);
if (!$session || (int) $session['is_public'] !== 1 || $session['status'] === 'piszkozat') {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
$pageTitle = 'Jelentkezés';
$pageDescription = 'Jelentkezés az edzésre fiók nélkül.';
$noindex = true;
form_timer_start('training-' . (int) $session['id']);
$state = availability_state($session, 'training');
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <h1>Jelentkezés: <?= e($session['name']) ?></h1>
        <p><?= e(format_date($session['session_date'])) ?> <?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?> · Szabad hely: <?= (int) $session['remaining_places'] ?></p>
        <?php if ($state === 'open' || $state === 'few'): ?>
            <?php
            $entity = $session;
            $kind = 'training';
            $action = 'actions/registration.php';
            $refreshAction = url('jelentkezes.php?id=' . (int) $session['id']);
            require __DIR__ . '/includes/partials/registration-form.php';
            ?>
        <?php else: ?>
            <?php render_availability($session, 'training'); ?>
            <p><?= e(registration_closed_reason($session, 'training', 'online') ?: 'Erre az edzésre most nem lehet jelentkezni.') ?></p>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
