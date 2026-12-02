<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

$pageTitle = $pageTitle ?? site_name();
$pageDescription = $pageDescription ?? '';
$noindex = $noindex ?? false;
$fullTitle = $pageTitle === site_name() ? $pageTitle : $pageTitle . ' | ' . site_name();
$script = basename($_SERVER['SCRIPT_NAME'] ?? '');
$nav = [
    'index.php' => 'Főoldal',
    'edzesek.php' => 'Edzések',
    'arlista.php' => 'Árlista',
    'rolunk.php' => 'Rólunk',
    'gyik.php' => 'GYIK',
    'kapcsolat.php' => 'Kapcsolat',
];
$activeMap = [
    'edzes.php' => 'edzesek.php',
    'jelentkezes.php' => 'edzesek.php',
    'program.php' => 'index.php',
    'program-jelentkezes.php' => 'index.php',
];
$active = $activeMap[$script] ?? $script;
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <?php if ($noindex): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <link rel="canonical" href="<?= e(rtrim((string) cfg('app_url', ''), '/') . ($_SERVER['REQUEST_URI'] ?? url($script))) ?>">
    <meta property="og:locale" content="hu_HU">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:image" content="<?= e(absolute_url('assets/images/logo.png')) ?>">
    <link rel="icon" href="<?= e(url('assets/images/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/responsive.css')) ?>">
</head>
<body class="site-public">
<a class="skip-link" href="#tartalom">Ugrás a tartalomhoz</a>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <img src="<?= e(url('assets/images/logo.png')) ?>" alt="Exmount Síiskola" width="168" height="112">
        </a>
        <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="fo-nav">Menü</button>
        <nav id="fo-nav" class="site-nav" data-nav aria-label="Főmenü">
            <?php foreach ($nav as $file => $label): ?>
                <a class="<?= $active === $file ? 'is-active' : '' ?>" href="<?= e(url($file)) ?>"<?= $active === $file ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<?php $flash = pull_flash(); ?>
<?php if ($flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<main id="tartalom">
