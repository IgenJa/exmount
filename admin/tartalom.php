<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Weboldal tartalma';
$activeNav = 'tartalom.php';
$fields = [
    'Főoldal' => ['hero_kicker' => 'Bevezető címke', 'hero_title' => 'Főcím', 'hero_text' => 'Nyitószöveg', 'intro_title' => 'Bemutatkozás címe', 'intro_text' => 'Bemutatkozás'],
    'Előnyök' => ['benefit_1_title' => '1. cím', 'benefit_1_text' => '1. szöveg', 'benefit_2_title' => '2. cím', 'benefit_2_text' => '2. szöveg', 'benefit_3_title' => '3. cím', 'benefit_3_text' => '3. szöveg', 'benefit_4_title' => '4. cím', 'benefit_4_text' => '4. szöveg'],
    'Gombfeliratok' => ['cta_trainings' => 'Edzések', 'cta_register' => 'Jelentkezés', 'cta_programs' => 'Programok', 'cta_about' => 'Rólunk', 'cta_contact' => 'Kapcsolat'],
    'Rólunk' => ['about_title' => 'Oldalcím', 'about_intro' => 'Bevezető', 'about_mission_title' => 'Küldetés címe', 'about_mission' => 'Küldetés', 'about_philosophy_title' => 'Filozófia címe', 'about_philosophy' => 'Filozófia'],
    'Kapcsolat' => ['contact_address' => 'Cím', 'contact_phone' => 'Telefon', 'contact_email' => 'E-mail', 'contact_hours' => 'Nyitvatartás', 'map_embed_url' => 'Térkép beágyazási cím'],
    'Közösségi linkek' => ['social_facebook' => 'Facebook', 'social_instagram' => 'Instagram', 'social_youtube' => 'YouTube', 'social_tiktok' => 'TikTok'],
    'Lábléc és adatkezelés' => ['footer_text' => 'Lábléc', 'privacy_policy' => 'Adatkezelési tájékoztató'],
    'Keresőcímkék' => [
        'meta_home_title' => 'Főoldal cím', 'meta_home_description' => 'Főoldal leírás',
        'meta_trainings_title' => 'Edzések cím', 'meta_trainings_description' => 'Edzések leírás',
        'meta_pricing_title' => 'Árlista cím', 'meta_pricing_description' => 'Árlista leírás',
        'meta_about_title' => 'Rólunk cím', 'meta_about_description' => 'Rólunk leírás',
        'meta_faq_title' => 'GYIK cím', 'meta_faq_description' => 'GYIK leírás',
        'meta_contact_title' => 'Kapcsolat cím', 'meta_contact_description' => 'Kapcsolat leírás',
        'meta_privacy_title' => 'Adatkezelés cím', 'meta_privacy_description' => 'Adatkezelés leírás',
    ],
];
$long = ['hero_text', 'intro_text', 'about_intro', 'about_mission', 'about_philosophy', 'contact_hours', 'footer_text', 'privacy_policy'];
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<form class="form-panel stack" method="post" action="<?= e(url('actions/content.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label class="field"><span>Főoldali kép cseréje</span><input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp,image/gif"></label>
    <?php if (content('hero_image') !== ''): ?><p>Jelenlegi kép: <?= e(content('hero_image')) ?></p><?php endif; ?>
    <?php foreach ($fields as $heading => $group): ?>
        <h2><?= e($heading) ?></h2>
        <?php foreach ($group as $key => $label): ?>
            <label class="field"><span><?= e($label) ?></span>
                <?php if (in_array($key, $long, true)): ?>
                    <textarea name="<?= e($key) ?>"><?= e(content($key)) ?></textarea>
                <?php else: ?>
                    <input name="<?= e($key) ?>" value="<?= e(content($key)) ?>">
                <?php endif; ?>
            </label>
        <?php endforeach; ?>
    <?php endforeach; ?>
    <button type="submit">Tartalom mentése</button>
</form>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
