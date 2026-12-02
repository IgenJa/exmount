<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['refresh_fields'])) {
    csrf_verify();
    form_remember($_POST, []);
    redirect('program-jelentkezes.php?id=' . (int) ($_POST['entity_id'] ?? 0));
}
$program = fetch_program((int) ($_GET['id'] ?? 0), true);
if (!$program || (int) $program['is_public'] !== 1 || $program['status'] !== 'publikalt') {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
$pageTitle = 'Jelentkezés programra';
$pageDescription = 'Jelentkezés programra fiók nélkül.';
$noindex = true;
form_timer_start('program-' . (int) $program['id']);
$state = availability_state($program, 'program');
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <h1>Jelentkezés: <?= e($program['name']) ?></h1>
        <p>Szabad hely: <?= (int) $program['remaining_places'] ?></p>
        <?php if ($state === 'open' || $state === 'few'): ?>
            <?php
            $entity = $program;
            $kind = 'program';
            $action = 'actions/registration.php';
            $refreshAction = url('program-jelentkezes.php?id=' . (int) $program['id']);
            require __DIR__ . '/includes/partials/registration-form.php';
            ?>
        <?php else: ?>
            <?php render_availability($program, 'program'); ?>
            <p><?= e(registration_closed_reason($program, 'program', 'online') ?: 'Erre a programra most nem lehet jelentkezni.') ?></p>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
