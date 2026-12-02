<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();
$meta = page_meta('contact', 'Kapcsolat', 'Az Exmount elérhetőségei.');
$pageTitle = $meta['title'];
$pageDescription = $meta['description'];
form_timer_start('contact');
$map = content('map_embed_url');
$socials = [
    'Facebook' => content('social_facebook'),
    'Instagram' => content('social_instagram'),
    'YouTube' => content('social_youtube'),
    'TikTok' => content('social_tiktok'),
];
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap contact-grid">
        <div>
            <h1>Kapcsolat</h1>
            <p><strong>Cím:</strong> <?= e(content('contact_address')) ?></p>
            <p><strong>Telefon:</strong> <?= e(content('contact_phone')) ?></p>
            <p><strong>E-mail:</strong> <?= e(content('contact_email')) ?></p>
            <h2>Nyitvatartás</h2>
            <p><?= nl2br(e(content('contact_hours'))) ?></p>
            <h2>Közösségi oldalak</h2>
            <?php $hasSocial = false; ?>
            <?php foreach ($socials as $label => $link): ?>
                <?php if ($link !== '' && str_starts_with($link, 'https://')): ?>
                    <?php $hasSocial = true; ?>
                    <p><a href="<?= e($link) ?>"><?= e($label) ?></a></p>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$hasSocial): ?>
                <p class="help">A közösségi linkek még nincsenek megadva.</p>
            <?php endif; ?>
            <?php if ($map !== '' && map_embed_is_safe($map)): ?>
                <iframe class="map-frame" src="<?= e($map) ?>" title="Térkép" loading="lazy"></iframe>
            <?php endif; ?>
        </div>
        <?php if (defined('EXMOUNT_PUBLIC_PREVIEW')): ?>
            <p>Az online üzenetküldés jelenleg szünetel.</p>
        <?php else: ?>
        <form class="form-panel stack" method="post" action="<?= e(url('actions/contact.php')) ?>">
            <?= csrf_field() ?>
            <h2>Üzenet</h2>
            <?php render_errors(); ?>
            <p class="hp-field" aria-hidden="true"><label>Cégweboldal <input type="text" name="company_website" tabindex="-1" autocomplete="off"></label></p>
            <label class="field" for="sender_name"><span>Név *</span><input id="sender_name" name="sender_name" required maxlength="150" value="<?= e(old('sender_name')) ?>"></label>
            <label class="field" for="email"><span>E-mail cím *</span><input id="email" type="email" name="email" required maxlength="190" value="<?= e(old('email')) ?>"></label>
            <label class="field" for="subject"><span>Tárgy *</span><input id="subject" name="subject" required maxlength="180" value="<?= e(old('subject')) ?>"></label>
            <label class="field" for="message"><span>Üzenet *</span><textarea id="message" name="message" required maxlength="5000"><?= e(old('message')) ?></textarea></label>
            <label class="check"><input type="checkbox" name="privacy" value="1" required <?= checked_if(old('privacy')) ?>> Elfogadom az <a href="<?= e(url('adatkezeles.php')) ?>">adatkezelési tájékoztatót</a>.</label>
            <button type="submit">Üzenet elküldése</button>
        </form>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
