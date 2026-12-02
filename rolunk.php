<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();
$meta = page_meta('about', 'Rólunk', 'Az Exmount bemutatkozása.');
$pageTitle = $meta['title'];
$pageDescription = $meta['description'];
$instructors = db()->query("SELECT u.full_name, p.photo_path, p.short_intro, p.experience, p.qualifications, p.specializations FROM users u JOIN instructor_profiles p ON p.user_id = u.id WHERE u.role = 'instructor' AND u.is_active = 1 AND p.is_public = 1 ORDER BY u.full_name")->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <h1><?= e(content('about_title', 'Rólunk')) ?></h1>
        <p><?= nl2br(e(content('about_intro'))) ?></p>
        <div class="two-col">
            <article>
                <h2><?= e(content('about_mission_title')) ?></h2>
                <p><?= nl2br(e(content('about_mission'))) ?></p>
            </article>
            <article>
                <h2><?= e(content('about_philosophy_title')) ?></h2>
                <p><?= nl2br(e(content('about_philosophy'))) ?></p>
            </article>
        </div>
        <h2>Oktatók</h2>
        <?php if ($instructors === []): ?>
            <p class="empty">Jelenleg nincs nyilvánosan megjelenített oktató.</p>
        <?php else: ?>
            <div class="people-grid">
                <?php foreach ($instructors as $person): ?>
                    <article class="person">
                        <?php if (!empty($person['photo_path'])): ?>
                            <img src="<?= e(url($person['photo_path'])) ?>" alt="" loading="lazy">
                        <?php endif; ?>
                        <h3><?= e($person['full_name']) ?></h3>
                        <p><?= e($person['short_intro']) ?></p>
                        <?php if ($person['experience']): ?><p><strong>Tapasztalat:</strong> <?= e($person['experience']) ?></p><?php endif; ?>
                        <?php if ($person['qualifications']): ?><p><strong>Képesítés:</strong> <?= e($person['qualifications']) ?></p><?php endif; ?>
                        <?php if ($person['specializations']): ?><p><strong>Szakterület:</strong> <?= e($person['specializations']) ?></p><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
