<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();

$program = fetch_program((int) ($_GET['id'] ?? 0), true);
if (!$program || (int) $program['is_public'] !== 1 || !in_array($program['status'], ['publikalt', 'lemondva'], true)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
$pageTitle = $program['name'];
$pageDescription = $program['short_description'];
$state = availability_state($program, 'program');
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap detail-grid">
        <div>
            <p class="kicker"><?= $program['program_type'] === 'esemeny' ? 'Esemény' : 'Program' ?></p>
            <h1><?= e($program['name']) ?></h1>
            <?php if (!empty($program['cover_image'])): ?>
                <p><img src="<?= e(url($program['cover_image'])) ?>" alt=""></p>
            <?php endif; ?>
            <?php render_availability($program, 'program'); ?>
            <p><?= e($program['short_description']) ?></p>
            <div><?= text_block($program['full_description']) ?></div>
            <?php if ($program['status'] === 'lemondva' && !empty($program['cancellation_reason'])): ?>
                <p><strong>Elmaradás oka:</strong> <?= e($program['cancellation_reason']) ?></p>
            <?php endif; ?>
        </div>
        <aside class="form-panel">
            <ul class="fact-list">
                <li><span>Kezdés</span><strong><?= e(format_datetime($program['starts_at'] ?? '')) ?></strong></li>
                <li><span>Befejezés</span><strong><?= e(format_datetime($program['ends_at'] ?? '') ?: 'Nincs megadva') ?></strong></li>
                <li><span>Helyszín</span><strong><?= e($program['location'] ?: 'Nincs megadva') ?></strong></li>
                <li><span>Korosztály</span><strong><?= e(label_of(audiences(), $program['target_audience'])) ?></strong></li>
                <li><span>Szabad hely</span><strong><?= (int) $program['remaining_places'] ?> / <?= (int) $program['max_participants'] ?></strong></li>
                <li><span>Részvételi díj</span><strong><?= e(format_money($program['fee_amount'])) ?></strong></li>
            </ul>
            <?php if ($state === 'open' || $state === 'few'): ?>
                <p><a class="button" href="<?= e(url('program-jelentkezes.php?id=' . (int) $program['id'])) ?>">Jelentkezés a programra</a></p>
            <?php endif; ?>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
