<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$id = (int) ($_GET['id'] ?? 0);
$trainingId = (int) ($_GET['edzes'] ?? 0);
$registration = $id ? load_registration('training', $id) : null;
if ($id && !$registration) {
    http_response_code(404);
    exit('A jelentkezés nem található.');
}
if (!$registration && $trainingId === 0) {
    $options = query_trainings(['date_from' => (clone now_local())->modify('-30 days')->format('Y-m-d')], 'admin');
} else {
    $options = [];
}
$session = $registration['entity'] ?? ($trainingId ? fetch_training($trainingId, true) : null);
$pageTitle = $registration ? 'Jelentkezés' : 'Kézi jelentkezés';
$activeNav = 'jelentkezesek.php';
$audience = $session['target_audience'] ?? 'felnott';
$participants = $registration['participants'] ?? [['full_name' => '', 'is_child' => 0, 'age_group_id' => '']];
if (form_errors() !== []) {
    $posted = old('participants', []);
    if (is_array($posted) && $posted !== []) {
        $participants = $posted;
    }
}
$wanted = (int) ($_GET['letszam'] ?? 0);
if ($wanted > count($participants) && $wanted <= 30 && form_errors() === []) {
    while (count($participants) < $wanted) {
        $participants[] = ['full_name' => '', 'is_child' => $audience === 'gyerek' ? 1 : 0, 'age_group_id' => ''];
    }
}
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<?php render_errors(); ?>
<?php if (!$session && $options !== []): ?>
    <form class="filters" method="get">
        <label class="field"><span>Edzés</span>
            <select name="edzes" required>
                <?php foreach ($options as $option): ?>
                    <option value="<?= (int) $option['id'] ?>"><?= e(format_date($option['session_date']) . ' ' . format_time($option['start_time']) . ' ' . $option['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Kiválasztás</button>
    </form>
<?php elseif ($session): ?>
    <p><?= e($session['name']) ?> · <?= e(format_date($session['session_date'])) ?> <?= e(format_time($session['start_time'])) ?> · foglalt <?= (int) $session['registered_count'] ?> / <?= (int) $session['max_participants'] ?></p>
    <?php if ($registration): ?>
        <p>Hivatkozás: <strong><?= e($registration['reference_code']) ?></strong> · <?= e(label_of(registration_statuses(), $registration['status'])) ?> · forrás: <?= e($registration['source']) ?></p>
    <?php endif; ?>
    <?php if (!$registration || $registration['status'] === 'aktiv'): ?>
        <form class="form-panel stack" method="post" action="<?= e(url('actions/registration.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $registration ? 'admin_update' : 'admin_create' ?>">
            <input type="hidden" name="kind" value="training">
            <input type="hidden" name="entity_id" value="<?= (int) $session['id'] ?>">
            <?php if ($registration): ?><input type="hidden" name="registration_id" value="<?= (int) $registration['id'] ?>"><?php endif; ?>
            <input type="hidden" name="return_to" value="<?= e($registration ? 'admin/jelentkezes.php?id=' . (int) $registration['id'] : 'admin/jelentkezes.php?edzes=' . (int) $session['id']) ?>">
            <input type="hidden" name="privacy" value="1">
            <label class="field"><span>Név *</span><input name="contact_name" required value="<?= e(old('contact_name', $registration['contact_name'] ?? '')) ?>"></label>
            <label class="field"><span>E-mail *</span><input type="email" name="email" required value="<?= e(old('email', $registration['email'] ?? '')) ?>"></label>
            <label class="field"><span>Telefon *</span><input name="phone" required value="<?= e(old('phone', $registration['phone'] ?? '')) ?>"></label>
            <label class="field"><span>Résztvevők száma *</span><input type="number" min="1" max="30" name="participant_count" required value="<?= e(old('participant_count', $registration['participant_count'] ?? count($participants))) ?>"></label>
            <?php foreach ($participants as $index => $person): ?>
                <fieldset class="participant-block">
                    <legend><?= (int) $index + 1 ?>. résztvevő</legend>
                    <label class="field"><span>Név</span><input name="participants[<?= (int) $index ?>][full_name]" value="<?= e($person['full_name'] ?? '') ?>"></label>
                    <?php if ($audience !== 'felnott'): ?>
                        <label class="check"><input type="checkbox" name="participants[<?= (int) $index ?>][is_child]" value="1" <?= checked_if(!empty($person['is_child'])) ?>> Gyerek</label>
                        <label class="field"><span>Életkori csoport</span>
                            <select name="participants[<?= (int) $index ?>][age_group_id]">
                                <option value="">Nincs</option>
                                <?php foreach ($session['age_groups'] as $group): ?>
                                    <option value="<?= (int) $group['id'] ?>"<?= selected_if($person['age_group_id'] ?? '', $group['id']) ?>><?= e($group['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                </fieldset>
            <?php endforeach; ?>
            <p class="help">Gyerekedzésnél a kapcsolattartó a szülő vagy gondviselő. Több névmező: <a href="<?= e(url('admin/jelentkezes.php?' . http_build_query($registration ? ['id' => (int) $registration['id'], 'letszam' => count($participants) + 1] : ['edzes' => (int) $session['id'], 'letszam' => count($participants) + 1]))) ?>">Újabb résztvevő mező</a>. A létszámnak egyeznie kell a kitöltött névmezőkkel.</p>
            <label class="field"><span>Megjegyzés</span><textarea name="comments"><?= e(old('comments', $registration['comments'] ?? '')) ?></textarea></label>
            <button type="submit"><?= $registration ? 'Módosítás' : 'Kézi rögzítés' ?></button>
        </form>
    <?php endif; ?>
    <?php if ($registration && $registration['status'] === 'aktiv'): ?>
        <h2>Jelenlét</h2>
        <form method="post" action="<?= e(url('actions/attendance.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="training_session_id" value="<?= (int) $session['id'] ?>">
            <input type="hidden" name="return_to" value="<?= e('admin/jelentkezes.php?id=' . (int) $registration['id']) ?>">
            <?php foreach (session_participant_rows((int) $session['id'], true) as $row): ?>
                <?php if ((int) $row['registration_id'] !== (int) $registration['id']) { continue; } ?>
                <label class="field"><span><?= e($row['full_name']) ?></span>
                    <select name="attendance[<?= (int) $row['participant_id'] ?>]">
                        <option value="">Nincs rögzítve</option>
                        <?php foreach (attendance_statuses() as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= selected_if($row['attendance_status'], $key) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
            <button type="submit">Jelenlét mentése</button>
        </form>
        <form method="post" action="<?= e(url('actions/registration.php')) ?>" data-confirm="Lemondja ezt a jelentkezést?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="admin_cancel">
            <input type="hidden" name="kind" value="training">
            <input type="hidden" name="registration_id" value="<?= (int) $registration['id'] ?>">
            <input type="hidden" name="return_to" value="<?= e('admin/jelentkezes.php?id=' . (int) $registration['id']) ?>">
            <button class="danger-button" type="submit">Jelentkezés lemondása</button>
        </form>
    <?php endif; ?>
    <?php if ($registration && empty($registration['anonymized_at'])): ?>
        <form method="post" action="<?= e(url('actions/registration.php')) ?>" data-confirm="Anonimizálja a személyes adatokat?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="anonymize">
            <input type="hidden" name="kind" value="training">
            <input type="hidden" name="registration_id" value="<?= (int) $registration['id'] ?>">
            <button type="submit">Személyes adatok anonimizálása</button>
        </form>
    <?php endif; ?>
<?php else: ?>
    <p class="empty">Nincs választható edzés.</p>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
