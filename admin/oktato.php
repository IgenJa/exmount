<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$id = (int) ($_GET['id'] ?? 0);
$user = null;
$profile = ['short_intro' => '', 'experience' => '', 'qualifications' => '', 'specializations' => '', 'is_public' => 0, 'photo_path' => ''];
if ($id) {
    $statement = db()->prepare("SELECT * FROM users WHERE id = ? AND role = 'instructor'");
    $statement->execute([$id]);
    $user = $statement->fetch();
    if (!$user) {
        http_response_code(404);
        exit('Az oktató nem található.');
    }
    $profileStatement = db()->prepare('SELECT * FROM instructor_profiles WHERE user_id = ?');
    $profileStatement->execute([$id]);
    $profile = $profileStatement->fetch() ?: $profile;
}
$pageTitle = $user ? 'Oktató szerkesztése' : 'Új oktató';
$activeNav = 'oktatok.php';
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<?php render_errors(); ?>
<form class="form-panel stack" method="post" action="<?= e(url('actions/staff.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $user ? 'save' : 'create' ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <label class="field"><span>Név *</span><input name="full_name" required value="<?= e(old('full_name', $user['full_name'] ?? '')) ?>"></label>
    <label class="field"><span>E-mail *</span><input type="email" name="email" required value="<?= e(old('email', $user['email'] ?? '')) ?>"></label>
    <label class="field"><span>Telefon</span><input name="phone" value="<?= e(old('phone', $user['phone'] ?? '')) ?>"></label>
    <label class="field"><span><?= $user ? 'Új jelszó' : 'Jelszó *' ?></span><input type="password" name="password" <?= $user ? '' : 'required' ?> autocomplete="new-password"></label>
    <p class="help">Legalább 10 karakter, betűvel és számmal. A nyilvános oldalon a telefon és az e-mail nem jelenik meg.</p>
    <label class="field"><span>Rövid bemutatkozás</span><textarea name="short_intro"><?= e(old('short_intro', $profile['short_intro'] ?? '')) ?></textarea></label>
    <label class="field"><span>Tapasztalat</span><textarea name="experience"><?= e(old('experience', $profile['experience'] ?? '')) ?></textarea></label>
    <label class="field"><span>Képesítés</span><textarea name="qualifications"><?= e(old('qualifications', $profile['qualifications'] ?? '')) ?></textarea></label>
    <label class="field"><span>Szakterület</span><textarea name="specializations"><?= e(old('specializations', $profile['specializations'] ?? '')) ?></textarea></label>
    <label class="field"><span>Profilkép</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif"></label>
    <?php if (!empty($profile['photo_path'])): ?><p><img src="<?= e(url($profile['photo_path'])) ?>" alt="" width="120"></p><?php endif; ?>
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= checked_if(form_errors() !== [] ? old('is_active') : ($user ? (int) $user['is_active'] === 1 : true)) ?>> Aktív fiók</label>
    <label class="check"><input type="checkbox" name="is_public" value="1" <?= checked_if(form_errors() !== [] ? old('is_public') : (int) ($profile['is_public'] ?? 0) === 1) ?>> Nyilvános bemutatkozás</label>
    <button type="submit">Mentés</button>
</form>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
