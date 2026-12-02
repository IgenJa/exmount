<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$id = (int) ($_GET['id'] ?? 0);
$program = $id ? fetch_program($id, true) : null;
if ($id && !$program) {
    http_response_code(404);
    exit('A program nem található.');
}
$pageTitle = $program ? 'Program szerkesztése' : 'Új program';
$activeNav = 'programok.php';
$errors = form_errors();
$val = static function (string $key, mixed $fallback = '') use ($program, $errors) {
    if ($errors !== []) {
        return old($key, '');
    }
    return $program[$key] ?? $fallback;
};
$flag = static function (string $key, int $fallback) use ($program, $errors): bool {
    if ($errors !== []) {
        return (string) old($key, '') === '1';
    }
    return $program ? (int) ($program[$key] ?? 0) === 1 : $fallback === 1;
};
$selected = $errors !== [] ? array_map('intval', (array) old('age_group_ids', [])) : ($program ? array_map(static fn (array $group): int => (int) $group['id'], $program['age_groups']) : []);
$dt = static fn (?string $value): string => $value ? str_replace(' ', 'T', substr($value, 0, 16)) : '';
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<?php render_errors(); ?>
<?php if ($program): ?><p>Foglalt hely: <?= (int) $program['registered_count'] ?> / <?= (int) $program['max_participants'] ?></p><?php endif; ?>
<form class="form-panel stack" method="post" action="<?= e(url('actions/program.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= $id ?>">
    <label class="field"><span>Program neve *</span><input name="name" required value="<?= e($val('name')) ?>"></label>
    <label class="field"><span>Típus</span><select name="program_type"><option value="program"<?= selected_if($val('program_type', 'program'), 'program') ?>>Program</option><option value="esemeny"<?= selected_if($val('program_type'), 'esemeny') ?>>Különleges esemény</option></select></label>
    <label class="field"><span>Rövid leírás *</span><textarea name="short_description" required maxlength="600"><?= e($val('short_description')) ?></textarea></label>
    <label class="field"><span>Teljes leírás</span><textarea name="full_description"><?= e($val('full_description')) ?></textarea></label>
    <label class="field"><span>Borítókép</span><input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp,image/gif"></label>
    <?php if (!empty($program['cover_image'])): ?><p><img src="<?= e(url($program['cover_image'])) ?>" alt="" width="180"></p><?php endif; ?>
    <div class="two-col">
        <label class="field"><span>Kezdés</span><input type="datetime-local" name="starts_at" value="<?= e($dt((string) $val('starts_at'))) ?>"></label>
        <label class="field"><span>Befejezés</span><input type="datetime-local" name="ends_at" value="<?= e($dt((string) $val('ends_at'))) ?>"></label>
        <label class="field"><span>Helyszín</span><input name="location" value="<?= e($val('location')) ?>"></label>
        <label class="field"><span>Részvételi díj (Ft)</span><input name="fee_amount" value="<?= e($val('fee_amount')) ?>"></label>
        <label class="field"><span>Maximális létszám *</span><input type="number" min="1" name="max_participants" required value="<?= e($val('max_participants', 20)) ?>"></label>
        <label class="field"><span>Korosztály</span><select name="target_audience" data-audience><?php foreach (audiences() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($val('target_audience', 'vegyes'), $key) ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>Jelentkezési határidő</span><input type="datetime-local" name="registration_deadline" value="<?= e($dt((string) $val('registration_deadline'))) ?>"></label>
        <label class="field"><span>Lemondási határidő</span><input type="datetime-local" name="cancellation_deadline" value="<?= e($dt((string) $val('cancellation_deadline'))) ?>"></label>
        <label class="field"><span>Állapot</span><select name="status"><?php foreach (program_statuses() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($val('status', 'piszkozat'), $key) ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    </div>
    <fieldset data-age-groups>
        <legend>Életkori csoport</legend>
        <div class="checkbox-row">
            <?php foreach (age_group_rows() as $group): ?>
                <label class="check"><input type="checkbox" name="age_group_ids[]" value="<?= (int) $group['id'] ?>" <?= checked_if(in_array((int) $group['id'], $selected, true)) ?>><?= e($group['name']) ?></label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <label class="check"><input type="checkbox" name="registration_enabled" value="1" <?= checked_if($flag('registration_enabled', 0)) ?>> Jelentkezés engedélyezése</label>
    <label class="check"><input type="checkbox" name="is_public" value="1" <?= checked_if($flag('is_public', 0)) ?>> Nyilvános megjelenés</label>
    <label class="check"><input type="checkbox" name="show_on_homepage" value="1" <?= checked_if($flag('show_on_homepage', 0)) ?>> Megjelenítés a főoldalon</label>
    <button type="submit">Mentés</button>
</form>
<?php if ($program): ?>
    <p class="stack-top"><a href="<?= e(url('admin/program-jelentkezesek.php?entity_id=' . $id)) ?>">Jelentkezések megtekintése</a></p>
    <?php if ($program['status'] !== 'lemondva'): ?>
        <form class="form-panel stack" method="post" action="<?= e(url('actions/program.php')) ?>" data-confirm="Lemondja a programot?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="id" value="<?= $id ?>">
            <label class="field"><span>Indoklás</span><textarea name="cancellation_reason"></textarea></label>
            <button class="danger-button" type="submit">Program lemondása</button>
        </form>
    <?php endif; ?>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
