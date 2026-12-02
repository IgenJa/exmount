<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
$user = require_instructor();
$pageTitle = 'Profilom';
$activeNav = 'profil.php';
$profileStatement = db()->prepare('SELECT * FROM instructor_profiles WHERE user_id = ?');
$profileStatement->execute([(int) $user['id']]);
$profile = $profileStatement->fetch() ?: [];
require dirname(__DIR__) . '/includes/instructor-header.php';
?>
<?php render_errors(); ?>
<form class="form-panel stack" method="post" action="<?= e(url('actions/profile.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <p><strong><?= e($user['full_name']) ?></strong><br><?= e($user['email']) ?></p>
    <p class="help">A nevet, az e-mail címet és a nyilvános megjelenést az adminisztrátor kezeli. A telefonszám és az e-mail a nyilvános oldalon nem látszik.</p>
    <label class="field"><span>Telefon</span><input name="phone" value="<?= e(old('phone', $user['phone'] ?? '')) ?>"></label>
    <label class="field"><span>Rövid bemutatkozás</span><textarea name="short_intro"><?= e(old('short_intro', $profile['short_intro'] ?? '')) ?></textarea></label>
    <label class="field"><span>Tapasztalat</span><textarea name="experience"><?= e(old('experience', $profile['experience'] ?? '')) ?></textarea></label>
    <label class="field"><span>Képesítés</span><textarea name="qualifications"><?= e(old('qualifications', $profile['qualifications'] ?? '')) ?></textarea></label>
    <label class="field"><span>Szakterület</span><textarea name="specializations"><?= e(old('specializations', $profile['specializations'] ?? '')) ?></textarea></label>
    <label class="field"><span>Profilkép</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif"></label>
    <h2>Jelszócsere</h2>
    <label class="field"><span>Jelenlegi jelszó</span><input type="password" name="current_password" autocomplete="current-password"></label>
    <label class="field"><span>Új jelszó</span><input type="password" name="password" autocomplete="new-password"></label>
    <label class="field"><span>Új jelszó még egyszer</span><input type="password" name="password_confirm" autocomplete="new-password"></label>
    <button type="submit">Profil mentése</button>
</form>
<?php require dirname(__DIR__) . '/includes/instructor-footer.php'; ?>
