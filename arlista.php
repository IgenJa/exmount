<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();
$meta = page_meta('pricing', 'Árlista', 'Edzések és programok díjai.');
$pageTitle = $meta['title'];
$pageDescription = $meta['description'];
$categories = db()->query('SELECT * FROM pricing_categories WHERE is_visible = 1 ORDER BY sort_order, id')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <h1>Árlista</h1>
        <?php if (!defined('EXMOUNT_PUBLIC_PREVIEW')): ?>
            <p class="help">A díjak helykitöltők, amíg az üzemeltető meg nem adja a valós árakat.</p>
        <?php endif; ?>
        <?php if ($categories === []): ?>
            <p class="empty">Az árlista jelenleg üres.</p>
        <?php endif; ?>
        <?php foreach ($categories as $category): ?>
            <?php
            $items = db()->prepare('SELECT * FROM pricing_items WHERE category_id = ? AND is_visible = 1 ORDER BY sort_order, id');
            $items->execute([(int) $category['id']]);
            $rows = $items->fetchAll();
            if ($rows === []) {
                continue;
            }
            ?>
            <section class="price-group">
                <h2><?= e($category['name']) ?></h2>
                <?php foreach ($rows as $item): ?>
                    <article class="price-row">
                        <div>
                            <strong><?= e($item['name']) ?></strong>
                            <p><?= e($item['description']) ?></p>
                        </div>
                        <div><?= e(format_money($item['price_amount'], $item['price_label'])) ?></div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
