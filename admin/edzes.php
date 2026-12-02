<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$id = (int) ($_GET['id'] ?? 0);
$session = $id ? fetch_training($id, true) : null;
if ($id && !$session) {
    http_response_code(404);
    exit('Az edzés nem található.');
}
$pageTitle = $session ? 'Edzés szerkesztése' : 'Új edzés';
$activeNav = 'edzesek.php';
$errors = form_errors();
$value = static function (string $key, mixed $fallback = '') use ($session, $errors) {
    if ($errors !== []) {
        return old($key, '');
    }
    if (!$session) {
        return $fallback;
    }
    return $session[$key] ?? $fallback;
};
$flag = static function (string $key, int $fallback) use ($session, $errors): bool {
    if ($errors !== []) {
        return (string) old($key, '') === '1';
    }
    if (!$session) {
        return $fallback === 1;
    }
    return (int) ($session[$key] ?? 0) === 1;
};
$selectedAges = $errors !== [] ? array_map('intval', (array) old('age_group_ids', [])) : ($session ? array_map(static fn (array $group): int => (int) $group['id'], $session['age_groups']) : []);
$dt = static function (?string $value): string {
    if (!$value) {
        return '';
    }
    return str_replace(' ', 'T', substr($value, 0, 16));
};
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<?php render_errors(); ?>
<?php if ($session): ?>
    <p>Aktív jelentkezők: <strong><?= (int) $session['registered_count'] ?></strong> / <?= (int) $session['max_participants'] ?>, szabad hely: <strong><?= (int) $session['remaining_places'] ?></strong></p>
    <?php if (needs_instructor_attention($session)): ?><p class="urgent">Ezen az edzésen vannak jelentkezők, de nincs oktató.</p><?php endif; ?>
    <?php if (empty($session['instructor_id']) && (int) $session['registration_enabled'] === 1 && setting('allow_registration_without_instructor', '0') !== '1'): ?>
        <p class="confirm-note">A nyilvános jelentkezés az oktató kijelöléséig zárva marad, mert a beállítás ezt kéri.</p>
    <?php endif; ?>
<?php endif; ?>
<form class="form-panel stack" method="post" action="<?= e(url('actions/training.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="return_to" value="<?= e('admin/edzes.php' . ($id ? '?id=' . $id : '')) ?>">
    <label class="field"><span>Edzés neve *</span><input name="name" required maxlength="200" value="<?= e($value('name')) ?>"></label>
    <label class="field"><span>Edzés leírása</span><textarea name="description"><?= e($value('description')) ?></textarea></label>
    <div class="two-col">
        <label class="field"><span>Dátum *</span><input type="date" name="session_date" required value="<?= e($value('session_date')) ?>"></label>
        <label class="field"><span>Kezdési időpont *</span><input type="time" name="start_time" required value="<?= e(format_time((string) $value('start_time'))) ?>"></label>
        <label class="field"><span>Befejezési időpont *</span><input type="time" name="end_time" required value="<?= e(format_time((string) $value('end_time'))) ?>"></label>
        <label class="field"><span>Oktató</span>
            <select name="instructor_id">
                <option value="">Nincs, később felvehető</option>
                <?php foreach (instructor_choices($session['instructor_id'] ?? null) as $instructor): ?>
                    <option value="<?= (int) $instructor['id'] ?>"<?= selected_if($value('instructor_id'), $instructor['id']) ?>><?= e($instructor['full_name']) ?><?= (int) $instructor['is_active'] === 1 ? '' : ' (inaktív)' ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field"><span>Tudásszint *</span>
            <select name="skill_level" required>
                <?php foreach (skill_levels() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($value('skill_level', 'kezdo'), $key) ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="field"><span>Korosztály *</span>
            <select name="target_audience" data-audience required>
                <?php foreach (audiences() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($value('target_audience', 'felnott'), $key) ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </label>
    </div>
    <fieldset data-age-groups>
        <legend>Életkori csoport</legend>
        <div class="checkbox-row">
            <?php foreach (age_group_rows() as $group): ?>
                <label class="check"><input type="checkbox" name="age_group_ids[]" value="<?= (int) $group['id'] ?>" <?= checked_if(in_array((int) $group['id'], $selectedAges, true)) ?>><?= e($group['name']) ?></label>
            <?php endforeach; ?>
        </div>
        <p class="help">Csak akkor jelenik meg a jelentkezésnél, ha a korosztály gyerek vagy vegyes.</p>
    </fieldset>
    <div class="two-col">
        <label class="field"><span>Maximális létszám *</span><input type="number" min="1" max="500" name="max_participants" required value="<?= e($value('max_participants', 8)) ?>"></label>
        <label class="field"><span>Részvételi díj (Ft)</span><input name="fee_amount" inputmode="decimal" value="<?= e($session && $errors === [] && $session['fee_amount'] !== null ? (string) $session['fee_amount'] : $value('fee_amount')) ?>"></label>
        <label class="field"><span>Helyszín</span><input name="location" maxlength="255" value="<?= e($value('location')) ?>"></label>
        <label class="field"><span>Jelentkezési határidő</span><input type="datetime-local" name="registration_deadline" value="<?= e($dt((string) $value('registration_deadline'))) ?>"></label>
        <label class="field"><span>Lemondási határidő</span><input type="datetime-local" name="cancellation_deadline" value="<?= e($dt((string) $value('cancellation_deadline'))) ?>"></label>
        <label class="field"><span>Állapot</span>
            <select name="status">
                <?php foreach (training_statuses() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($value('status', 'piszkozat'), $key) ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </label>
    </div>
    <p class="help">Ha az állapot meghirdetett vagy oktatóhoz rendelt, a rendszer az oktató megléte alapján állítja be a végleges állapotot. A piszkozat, a teljesített és a lemondott állapot megmarad.</p>
    <label class="check"><input type="checkbox" name="registration_enabled" value="1" <?= checked_if($flag('registration_enabled', 0)) ?>> Jelentkezés engedélyezése</label>
    <label class="check"><input type="checkbox" name="is_public" value="1" <?= checked_if($flag('is_public', 0)) ?>> Nyilvános megjelenés</label>
    <label class="check"><input type="checkbox" name="show_on_homepage" value="1" <?= checked_if($flag('show_on_homepage', 0)) ?>> Megjelenítés a főoldalon</label>
    <label class="check"><input type="checkbox" name="show_instructor_publicly" value="1" <?= checked_if($flag('show_instructor_publicly', 1)) ?>> Oktató nevének nyilvános mutatása</label>
    <label class="field"><span>Belső megjegyzés</span><textarea name="internal_notes"><?= e($value('internal_notes')) ?></textarea></label>
    <p class="help">A belső megjegyzés nem jelenik meg a nyilvános oldalon.</p>
    <button type="submit">Mentés</button>
</form>
<?php if ($session): ?>
    <div class="quick-actions stack-top">
        <a class="button" href="<?= e(url('admin/jelentkezes.php?edzes=' . $id)) ?>">Résztvevő hozzáadása</a>
        <a class="button" href="<?= e(url('admin/jelentkezesek.php?entity_id=' . $id)) ?>">Jelentkezések</a>
        <a class="button" href="<?= e(url('admin/edzes-masolas.php?id=' . $id)) ?>">Másolás</a>
    </div>
    <form class="inline-form" method="post" action="<?= e(url('actions/training.php')) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="complete"><input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit">Teljesítettnek jelölés</button>
    </form>
    <?php if (!empty($session['instructor_id']) && release_allowed($session, true)): ?>
        <form class="inline-form" method="post" action="<?= e(url('actions/training.php')) ?>" data-confirm="Leválasztja az oktatót? A jelentkezések megmaradnak.">
            <?= csrf_field() ?><input type="hidden" name="action" value="release"><input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit">Oktató leválasztása</button>
        </form>
    <?php endif; ?>
    <?php if ($session['status'] === 'piszkozat'): ?>
        <form class="inline-form" method="post" action="<?= e(url('actions/training.php')) ?>" data-confirm="Törli a piszkozatot?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $id ?>">
            <button class="danger-button" type="submit">Piszkozat törlése</button>
        </form>
    <?php endif; ?>
    <?php if ($session['status'] !== 'lemondva'): ?>
        <form class="form-panel stack stack-top" method="post" action="<?= e(url('actions/training.php')) ?>" data-confirm="Lemondja az edzést, és értesíti a jelentkezőket?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="id" value="<?= $id ?>">
            <h2>Edzés lemondása</h2>
            <label class="field"><span>Indoklás a résztvevőknek</span><textarea name="cancellation_reason"></textarea></label>
            <button class="danger-button" type="submit">Edzés lemondása</button>
        </form>
    <?php endif; ?>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
