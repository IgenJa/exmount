<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Árlista';
$activeNav = 'arlista.php';
$categories = db()->query('SELECT * FROM pricing_categories ORDER BY sort_order, id')->fetchAll();
$items = db()->query('SELECT * FROM pricing_items ORDER BY sort_order, id')->fetchAll();
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<p class="help">Ne találjon ki árat. Hagja üresen az összeget, és a megjelenő szöveg legyen például: Ár megadása szükséges.</p>
<h2>Új kategória</h2>
<form class="filters" method="post" action="<?= e(url('actions/catalog.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="price_category">
    <label class="field"><span>Név</span><input name="name" required></label>
    <label class="field"><span>Sorrend</span><input type="number" name="sort_order" value="0"></label>
    <label class="check"><input type="checkbox" name="is_visible" value="1" checked> Látható</label>
    <button type="submit">Hozzáadás</button>
</form>
<?php foreach ($categories as $category): ?>
    <form class="form-panel stack stack-top" method="post" action="<?= e(url('actions/catalog.php')) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="price_category_save"><input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
        <label class="field"><span>Kategória</span><input name="name" value="<?= e($category['name']) ?>"></label>
        <label class="field"><span>Sorrend</span><input type="number" name="sort_order" value="<?= (int) $category['sort_order'] ?>"></label>
        <label class="check"><input type="checkbox" name="is_visible" value="1" <?= checked_if((int) $category['is_visible'] === 1) ?>> Látható</label>
        <button type="submit">Kategória mentése</button>
    </form>
<?php endforeach; ?>
<h2>Új tétel</h2>
<form class="form-panel stack" method="post" action="<?= e(url('actions/catalog.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="price_item">
    <label class="field"><span>Kategória</span><select name="category_id"><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Név</span><input name="name" required></label>
    <label class="field"><span>Leírás</span><textarea name="description"></textarea></label>
    <label class="field"><span>Összeg (üresen hagyható)</span><input name="price_amount"></label>
    <label class="field"><span>Megjelenő szöveg, ha nincs összeg</span><input name="price_label" value="Ár megadása szükséges"></label>
    <label class="field"><span>Sorrend</span><input type="number" name="sort_order" value="0"></label>
    <label class="check"><input type="checkbox" name="is_visible" value="1" checked> Látható</label>
    <button type="submit">Tétel hozzáadása</button>
</form>
<?php foreach ($items as $item): ?>
    <form class="form-panel stack stack-top" method="post" action="<?= e(url('actions/catalog.php')) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="price_item_save"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
        <label class="field"><span>Kategória</span><select name="category_id"><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>"<?= selected_if($item['category_id'], $category['id']) ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>Név</span><input name="name" value="<?= e($item['name']) ?>"></label>
        <label class="field"><span>Leírás</span><textarea name="description"><?= e($item['description']) ?></textarea></label>
        <label class="field"><span>Összeg</span><input name="price_amount" value="<?= e($item['price_amount']) ?>"></label>
        <label class="field"><span>Szöveg</span><input name="price_label" value="<?= e($item['price_label']) ?>"></label>
        <label class="field"><span>Sorrend</span><input type="number" name="sort_order" value="<?= (int) $item['sort_order'] ?>"></label>
        <label class="check"><input type="checkbox" name="is_visible" value="1" <?= checked_if((int) $item['is_visible'] === 1) ?>> Látható</label>
        <button type="submit">Tétel mentése</button>
    </form>
    <form method="post" action="<?= e(url('actions/catalog.php')) ?>" data-confirm="Törli az ártételt?">
        <?= csrf_field() ?><input type="hidden" name="action" value="price_item_delete"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
        <button class="danger-button" type="submit">Tétel törlése</button>
    </form>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
