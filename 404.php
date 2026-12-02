<?php

if (!defined('EXMOUNT')) {
    require __DIR__ . '/includes/bootstrap.php';
}
http_response_code(404);
if (!app_installed()) {
    echo '<!DOCTYPE html><html lang="hu"><meta charset="utf-8"><title>Az oldal nem található</title><body><h1>Az oldal nem található</h1><p><a href="telepites.php">Telepítés</a></p></body></html>';
    exit;
}
$pageTitle = 'Az oldal nem található';
$pageDescription = 'A kért oldal nem található.';
$noindex = true;
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <p class="kicker">404</p>
        <h1>Az oldal nem található</h1>
        <p>A kért cím nem létezik, vagy már nem elérhető.</p>
        <p><a class="button" href="<?= e(url('index.php')) ?>">Vissza a főoldalra</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
