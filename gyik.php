<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();
$meta = page_meta('faq', 'GYIK', 'Gyakran ismételt kérdések.');
$pageTitle = $meta['title'];
$pageDescription = $meta['description'];
$categories = db()->query('SELECT * FROM faq_categories WHERE is_visible = 1 ORDER BY sort_order, id')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <h1>Gyakran ismételt kérdések</h1>
        <?php $any = false; ?>
        <?php foreach ($categories as $category): ?>
            <?php
            $items = db()->prepare('SELECT * FROM faq_items WHERE category_id = ? AND is_published = 1 ORDER BY sort_order, id');
            $items->execute([(int) $category['id']]);
            $rows = $items->fetchAll();
            if ($rows === []) {
                continue;
            }
            $any = true;
            ?>
            <h2><?= e($category['name']) ?></h2>
            <?php foreach ($rows as $item): ?>
                <div class="faq-item" data-accordion>
                    <h3>
                        <button type="button" aria-expanded="false"><?= e($item['question']) ?></button>
                    </h3>
                    <div class="answer"><?= text_block($item['answer']) ?></div>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?php if (!$any): ?>
            <p class="empty">Még nincs publikált kérdés.</p>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
