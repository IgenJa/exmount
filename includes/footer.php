<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}
$phone = content('contact_phone');
$email = content('contact_email');
$address = content('contact_address');
?>
</main>
<footer class="site-footer">
    <div class="footer-grid">
        <div>
            <img class="footer-logo" src="<?= e(url('assets/images/logo.png')) ?>" alt="" width="140" height="93">
            <p><?= e(content('footer_text')) ?></p>
        </div>
        <div>
            <h2>Elérhetőség</h2>
            <p><?= e($address) ?></p>
            <?php if (!contact_is_placeholder($phone)): ?>
                <p><a href="tel:<?= e(preg_replace('/\s+/', '', $phone) ?? '') ?>"><?= e($phone) ?></a></p>
            <?php else: ?>
                <p><?= e($phone) ?></p>
            <?php endif; ?>
            <?php if (!contact_is_placeholder($email)): ?>
                <p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
            <?php else: ?>
                <p><?= e($email) ?></p>
            <?php endif; ?>
        </div>
        <div>
            <h2>Oldalak</h2>
            <p><a href="<?= e(url('edzesek.php')) ?>">Edzések</a></p>
            <p><a href="<?= e(url('arlista.php')) ?>">Árlista</a></p>
            <p><a href="<?= e(url('adatkezeles.php')) ?>">Adatkezelési tájékoztató</a></p>
            <?php if (!defined('EXMOUNT_PUBLIC_PREVIEW')): ?>
                <p><a href="<?= e(url('belepes.php')) ?>">Munkatársi belépés</a></p>
            <?php endif; ?>
        </div>
    </div>
    <p class="footer-note">© <?= e(now_local()->format('Y')) ?> Exmount Síiskola</p>
</footer>
<script src="<?= e(url('assets/js/public.js')) ?>"></script>
</body>
</html>
