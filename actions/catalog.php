<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
$admin = require_admin();

action_guard(static function () use ($admin): void {
    $action = (string) ($_POST['action'] ?? '');
    $pdo = db();
    $now = sql_now();
    if ($action === 'price_category') {
        $pdo->prepare('INSERT INTO pricing_categories (name, sort_order, is_visible) VALUES (?, ?, ?)')
            ->execute([post_string('name', 120), (int) ($_POST['sort_order'] ?? 0), post_bool('is_visible')]);
    } elseif ($action === 'price_category_save') {
        $pdo->prepare('UPDATE pricing_categories SET name=?, sort_order=?, is_visible=? WHERE id=?')
            ->execute([post_string('name', 120), (int) ($_POST['sort_order'] ?? 0), post_bool('is_visible'), (int) $_POST['id']]);
    } elseif ($action === 'price_item') {
        $amount = trim((string) ($_POST['price_amount'] ?? ''));
        $value = $amount === '' ? null : number_format((float) str_replace([' ', ','], ['', '.'], $amount), 2, '.', '');
        $pdo->prepare('INSERT INTO pricing_items (category_id, name, description, price_amount, price_label, sort_order, is_visible) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([(int) $_POST['category_id'], post_string('name', 180), post_string('description', 2000), $value, post_string('price_label', 120), (int) ($_POST['sort_order'] ?? 0), post_bool('is_visible')]);
    } elseif ($action === 'price_item_save') {
        $amount = trim((string) ($_POST['price_amount'] ?? ''));
        $value = $amount === '' ? null : number_format((float) str_replace([' ', ','], ['', '.'], $amount), 2, '.', '');
        $pdo->prepare('UPDATE pricing_items SET category_id=?, name=?, description=?, price_amount=?, price_label=?, sort_order=?, is_visible=? WHERE id=?')
            ->execute([(int) $_POST['category_id'], post_string('name', 180), post_string('description', 2000), $value, post_string('price_label', 120), (int) ($_POST['sort_order'] ?? 0), post_bool('is_visible'), (int) $_POST['id']]);
    } elseif ($action === 'price_item_delete') {
        $pdo->prepare('DELETE FROM pricing_items WHERE id=?')->execute([(int) $_POST['id']]);
    } elseif ($action === 'faq_category') {
        $pdo->prepare('INSERT INTO faq_categories (name, sort_order, is_visible) VALUES (?, ?, ?)')
            ->execute([post_string('name', 120), (int) ($_POST['sort_order'] ?? 0), post_bool('is_visible')]);
    } elseif ($action === 'faq_category_save') {
        $pdo->prepare('UPDATE faq_categories SET name=?, sort_order=?, is_visible=? WHERE id=?')
            ->execute([post_string('name', 120), (int) ($_POST['sort_order'] ?? 0), post_bool('is_visible'), (int) $_POST['id']]);
    } elseif ($action === 'faq_item') {
        $pdo->prepare('INSERT INTO faq_items (category_id, question, answer, sort_order, is_published) VALUES (?, ?, ?, ?, ?)')
            ->execute([(int) $_POST['category_id'], post_string('question', 255), post_string('answer', 8000), (int) ($_POST['sort_order'] ?? 0), post_bool('is_published')]);
    } elseif ($action === 'faq_item_save') {
        $pdo->prepare('UPDATE faq_items SET category_id=?, question=?, answer=?, sort_order=?, is_published=? WHERE id=?')
            ->execute([(int) $_POST['category_id'], post_string('question', 255), post_string('answer', 8000), (int) ($_POST['sort_order'] ?? 0), post_bool('is_published'), (int) $_POST['id']]);
    } elseif ($action === 'faq_item_delete') {
        $pdo->prepare('DELETE FROM faq_items WHERE id=?')->execute([(int) $_POST['id']]);
    } else {
        throw new AppException('Ismeretlen művelet.');
    }
    $type = str_starts_with($action, 'faq') ? 'faq_saved' : 'pricing_saved';
    log_activity($type, 'Katalógus módosítva: ' . $action, (int) $admin['id'], 'admin', 'catalog', null);
    flash('success', 'A módosítás mentésre került.');
    redirect(str_starts_with($action, 'faq') ? 'admin/gyik.php' : 'admin/arlista.php');
}, 'admin/arlista.php');
