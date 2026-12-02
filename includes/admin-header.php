<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

$admin = current_user();
$pageTitle = $pageTitle ?? 'Adminisztráció';
$activeNav = $activeNav ?? '';
$unread = $admin ? unread_notification_count((int) $admin['id']) : 0;
$items = [
    'index.php' => 'Áttekintés',
    'edzesek.php' => 'Edzések',
    'naptar.php' => 'Naptár',
    'oktatok.php' => 'Oktatók',
    'jelentkezesek.php' => 'Edzésjelentkezések',
    'programok.php' => 'Promóciós programok',
    'program-jelentkezesek.php' => 'Programjelentkezések',
    'arlista.php' => 'Árlista',
    'gyik.php' => 'GYIK',
    'tartalom.php' => 'Weboldal tartalma',
    'uzenetek.php' => 'Üzenetek',
    'ertesitesek.php' => 'Értesítések',
    'naplo.php' => 'Tevékenységnapló',
    'beallitasok.php' => 'Beállítások',
];
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> | Adminisztráció</title>
    <link rel="icon" href="<?= e(url('assets/images/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/responsive.css')) ?>">
</head>
<body class="site-admin">
<a class="skip-link" href="#tartalom">Ugrás a tartalomhoz</a>
<div class="shell">
    <aside class="sidebar" id="oldalsav" data-sidebar>
        <a class="side-brand" href="<?= e(url('admin/index.php')) ?>">Exmount</a>
        <p class="side-role">Adminisztráció</p>
        <nav aria-label="Adminisztráció">
            <?php foreach ($items as $file => $label): ?>
                <a class="<?= $activeNav === $file ? 'is-active' : '' ?>" href="<?= e(url('admin/' . $file)) ?>"><?= e($label) ?><?php if ($file === 'ertesitesek.php' && $unread > 0): ?> <span class="count"><?= (int) $unread ?></span><?php endif; ?></a>
            <?php endforeach; ?>
            <form method="post" action="<?= e(url('kijelentkezes.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit">Kijelentkezés</button>
            </form>
        </nav>
    </aside>
    <div class="workspace">
        <header class="workspace-bar">
            <button class="nav-toggle" type="button" data-sidebar-toggle aria-expanded="false" aria-controls="oldalsav">Menü</button>
            <h1><?= e($pageTitle) ?></h1>
            <a class="notice-link" href="<?= e(url('admin/ertesitesek.php')) ?>">Értesítések<?= $unread > 0 ? ' (' . (int) $unread . ')' : '' ?></a>
        </header>
        <?php $flash = pull_flash(); ?>
        <?php if ($flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <main id="tartalom" class="workspace-main">
