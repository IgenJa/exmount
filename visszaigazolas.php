<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();
$pageTitle = 'Jelentkezés visszaigazolása';
$pageDescription = 'A jelentkezés visszaigazolása.';
$noindex = true;
$data = $_SESSION['last_registration'] ?? null;
unset($_SESSION['last_registration']);
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <h1>Jelentkezés visszaigazolása</h1>
        <?php if (!$data): ?>
            <p>Ha a jelentkezés sikeres volt, a részleteket és a lemondási hivatkozást e-mailben küldjük. A hivatkozási számot a visszaigazoló oldalon is megmutatjuk közvetlenül a rögzítés után.</p>
        <?php else: ?>
            <p>A jelentkezést rögzítettük.</p>
            <p><strong>Hivatkozási szám:</strong> <?= e($data['reference']) ?></p>
            <p><strong>Megnevezés:</strong> <?= e($data['name']) ?></p>
            <?php if (empty($data['email_sent'])): ?>
                <p>A visszaigazoló e-mailt most nem sikerült elküldeni. A jelentkezés ettől függetlenül érvényes. Jegyezze fel a hivatkozási számot.</p>
            <?php else: ?>
                <p>A részleteket és a lemondási hivatkozást elküldtük e-mailben.</p>
            <?php endif; ?>
        <?php endif; ?>
        <p><a class="button" href="<?= e(url('edzesek.php')) ?>">Vissza az edzésekhez</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
