<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();

$meta = page_meta('home', 'Exmount Síiskola', 'Az Exmount Síiskola edzései és programjai.');
$pageTitle = $meta['title'];
$pageDescription = $meta['description'];
$heroImage = content('hero_image');
$heroUrl = $heroImage !== '' ? url($heroImage) : url('assets/images/pulcsi.jpg');
$trainings = homepage_trainings();
$programs = query_programs(['homepage' => 1, 'type' => 'program', 'upcoming' => 1], 'public');
$events = query_programs(['homepage' => 1, 'type' => 'esemeny', 'upcoming' => 1], 'public');
$instructors = db()->query("SELECT u.full_name, p.photo_path, p.short_intro FROM users u JOIN instructor_profiles p ON p.user_id = u.id WHERE u.role = 'instructor' AND u.is_active = 1 AND p.is_public = 1 ORDER BY u.full_name")->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-copy">
        <p class="kicker"><?= e(content('hero_kicker', 'Síiskola')) ?></p>
        <h1><?= e(content('hero_title', 'Exmount Síiskola')) ?></h1>
        <p><?= e(content('hero_text')) ?></p>
        <div class="actions">
            <a class="button" href="<?= e(url('edzesek.php')) ?>"><?= e(content('cta_trainings', 'Edzések megtekintése')) ?></a>
            <a class="button-secondary" href="<?= e(url('rolunk.php')) ?>"><?= e(content('cta_about', 'Ismerj meg minket')) ?></a>
        </div>
    </div>
    <div class="hero-photo">
        <img src="<?= e($heroUrl) ?>" alt="Exmount oktatói pulóver, síoktató felirattal">
    </div>
</section>
<section class="section section-plain">
    <div class="wrap prose">
        <h2><?= e(content('intro_title', 'Bemutatkozás')) ?></h2>
        <p><?= nl2br(e(content('intro_text'))) ?></p>
        <div class="actions">
            <a class="button" href="<?= e(url('edzesek.php')) ?>"><?= e(content('cta_register', 'Jelentkezés edzésre')) ?></a>
            <a class="button-secondary" href="<?= e(url('kapcsolat.php')) ?>"><?= e(content('cta_contact', 'Kapcsolatfelvétel')) ?></a>
        </div>
    </div>
</section>
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2>Közelgő edzések</h2>
            <a href="<?= e(url('edzesek.php')) ?>"><?= e(content('cta_trainings', 'Edzések megtekintése')) ?></a>
        </div>
        <?php render_training_list(array_slice($trainings, 0, 6)); ?>
    </div>
</section>
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2><?= e(content('cta_programs', 'Aktuális programjaink')) ?></h2>
        </div>
        <?php render_program_list($programs); ?>
    </div>
</section>
<section class="section">
    <div class="wrap">
        <h2>Különleges események</h2>
        <?php render_program_list($events); ?>
    </div>
</section>
<section class="section">
    <div class="wrap">
        <h2>Oktatók</h2>
        <?php if ($instructors === []): ?>
            <p class="empty">Jelenleg nincs közzétett oktatói bemutatkozás.</p>
        <?php else: ?>
            <div class="people-grid">
                <?php foreach ($instructors as $person): ?>
                    <article class="person">
                        <?php if (!empty($person['photo_path'])): ?>
                            <img src="<?= e(url($person['photo_path'])) ?>" alt="" loading="lazy">
                        <?php endif; ?>
                        <h3><?= e($person['full_name']) ?></h3>
                        <p><?= e($person['short_intro']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php if (content('benefit_1_title') !== '' || !defined('EXMOUNT_PUBLIC_PREVIEW')): ?>
<section class="section">
    <div class="wrap">
        <h2>Miért érdemes jönni</h2>
        <div class="benefit-grid">
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <article class="benefit">
                    <h3><?= e(content('benefit_' . $i . '_title')) ?></h3>
                    <p><?= e(content('benefit_' . $i . '_text')) ?></p>
                </article>
            <?php endfor; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<section class="section section-plain">
    <div class="wrap prose">
        <h2>Kapcsolat</h2>
        <p><?= e(content('contact_address')) ?></p>
        <p><?= e(content('contact_phone')) ?></p>
        <p><?= e(content('contact_email')) ?></p>
        <a class="button" href="<?= e(url('kapcsolat.php')) ?>"><?= e(content('cta_contact', 'Kapcsolatfelvétel')) ?></a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
