<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

$instructor = current_user();
$pageTitle = $pageTitle ?? 'Oktatói felület';
$activeNav = $activeNav ?? '';
$unread = $instructor ? unread_notification_count((int) $instructor['id']) : 0;
$items = [
    'index.php' => 'Áttekintés',
    'felveheto.php' => 'Felvehető edzések',
    'edzeseim.php' => 'Saját edzéseim',
    'naptar.php' => 'Naptár',
    'resztvevok.php' => 'Résztvevők',
    'korabbi.php' => 'Korábbi edzéseim',
    'ertesitesek.php' => 'Értesítések',
    'profil.php' => 'Profilom',
];
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> | Oktató</title>
    <link rel="icon" href="<?= e(url('assets/images/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/responsive.css')) ?>">
</head>
<body class="site-admin site-instructor">
<a class="skip-link" href="#tartalom">Ugrás a tartalomhoz</a>
<div class="shell">
    <aside class="sidebar" id="oldalsav" data-sidebar>
        <a class="side-brand" href="<?= e(url('oktato/index.php')) ?>">Exmount</a>
        <p class="side-role"><?= e($instructor['full_name'] ?? 'Oktató') ?></p>
        <nav aria-label="Oktatói menü">
            <?php foreach ($items as $file => $label): ?>
                <a class="<?= $activeNav === $file ? 'is-active' : '' ?>" href="<?= e(url('oktato/' . $file)) ?>"><?= e($label) ?><?php if ($file === 'ertesitesek.php' && $unread > 0): ?> <span class="count"><?= (int) $unread ?></span><?php endif; ?></a>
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
            <a class="notice-link" href="<?= e(url('oktato/ertesitesek.php')) ?>">Értesítések<?= $unread > 0 ? ' (' . (int) $unread . ')' : '' ?></a>
        </header>
        <?php $flash = pull_flash(); ?>
        <?php if ($flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <main id="tartalom" class="workspace-main">
