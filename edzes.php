<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();

$session = fetch_training((int) ($_GET['id'] ?? 0), false);
if (!$session || (int) $session['is_public'] !== 1 || $session['status'] === 'piszkozat') {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
$pageTitle = $session['name'];
$pageDescription = mb_substr(trim(preg_replace('/\s+/', ' ', (string) $session['description']) ?? ''), 0, 160);
$state = availability_state($session, 'training');
$reason = registration_closed_reason($session, 'training', 'online');
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap detail-grid">
        <div>
            <p class="kicker">Edzés</p>
            <h1><?= e($session['name']) ?></h1>
            <?php render_availability($session, 'training'); ?>
            <div class="text"><?= text_block($session['description']) ?></div>
            <?php if ($state === 'cancelled' && !empty($session['cancellation_reason'])): ?>
                <p><strong>Elmaradás oka:</strong> <?= e($session['cancellation_reason']) ?></p>
            <?php elseif ($reason && $state !== 'full'): ?>
                <p><?= e($reason) ?></p>
            <?php endif; ?>
        </div>
        <aside class="form-panel">
            <ul class="fact-list">
                <li><span>Dátum</span><strong><?= e(format_date($session['session_date'])) ?></strong></li>
                <li><span>Időpont</span><strong><?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?></strong></li>
                <li><span>Tudásszint</span><strong><?= e(label_of(skill_levels(), $session['skill_level'])) ?></strong></li>
                <li><span>Korosztály</span><strong><?= e(label_of(audiences(), $session['target_audience'])) ?></strong></li>
                <?php if ($session['age_groups']): ?>
                    <li><span>Életkori csoport</span><strong><?= e(implode(', ', array_column($session['age_groups'], 'name'))) ?></strong></li>
                <?php endif; ?>
                <?php if (!empty($session['instructor_name'])): ?>
                    <li><span>Oktató</span><strong><?= e($session['instructor_name']) ?></strong></li>
                <?php endif; ?>
                <li><span>Helyszín</span><strong><?= e($session['location'] ?: 'Nincs megadva') ?></strong></li>
                <li><span>Létszám</span><strong><?= (int) $session['registered_count'] ?> / <?= (int) $session['max_participants'] ?></strong></li>
                <li><span>Szabad hely</span><strong><?= (int) $session['remaining_places'] ?></strong></li>
                <li><span>Részvételi díj</span><strong><?= e(format_money($session['fee_amount'])) ?></strong></li>
            </ul>
            <?php if ($state === 'open' || $state === 'few'): ?>
                <p><a class="button" href="<?= e(url('jelentkezes.php?id=' . (int) $session['id'])) ?>">Jelentkezés edzésre</a></p>
            <?php endif; ?>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
