<?php

require __DIR__ . '/includes/bootstrap.php';
require_installed();
if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin/index.php' : 'oktato/index.php');
}
$pageTitle = 'Belépés';
$pageDescription = 'Munkatársi belépés.';
$noindex = true;
header('X-Robots-Tag: noindex, nofollow');
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="wrap">
        <h1>Munkatársi belépés</h1>
        <form class="form-panel stack" method="post" action="<?= e(url('actions/auth.php')) ?>">
            <?= csrf_field() ?>
            <?php render_errors(); ?>
            <label class="field" for="email"><span>E-mail cím</span><input id="email" type="email" name="email" required autocomplete="username" value="<?= e(old('email')) ?>"></label>
            <label class="field" for="password"><span>Jelszó</span><input id="password" type="password" name="password" required autocomplete="current-password"></label>
            <button type="submit">Belépés</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
