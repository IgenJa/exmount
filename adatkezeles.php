<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();
$meta = page_meta('privacy', 'Adatkezelési tájékoztató', 'Adatkezelési tájékoztató.');
$pageTitle = $meta['title'];
$pageDescription = $meta['description'];
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <h1>Adatkezelési tájékoztató</h1>
        <div class="form-panel"><?= text_block(content('privacy_policy')) ?></div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
