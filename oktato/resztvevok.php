<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
$user = require_instructor();
$pageTitle = 'Résztvevők';
$activeNav = 'resztvevok.php';
$sessions = query_trainings(['instructor_id' => (int) $user['id']], 'instructor');
$selectedId = (int) ($_GET['edzes'] ?? 0);
$selected = null;
foreach ($sessions as $session) {
    if ((int) $session['id'] === $selectedId) {
        $selected = $session;
    }
}
if ($selectedId && !$selected) {
    http_response_code(403);
    exit('Ehhez az edzéshez nincs jogosultsága.');
}
$rows = $selected ? session_participant_rows((int) $selected['id'], false) : [];
require dirname(__DIR__) . '/includes/instructor-header.php';
?>
<form class="filters" method="get">
    <label class="field"><span>Edzés</span>
        <select name="edzes">
            <option value="">Válasszon</option>
            <?php foreach ($sessions as $session): ?>
                <option value="<?= (int) $session['id'] ?>"<?= selected_if($selectedId, $session['id']) ?>><?= e(format_date($session['session_date']) . ' ' . format_time($session['start_time']) . ' ' . $session['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Megnyitás</button>
</form>
<?php if ($selected): ?>
    <p><?= (int) $selected['registered_count'] ?> aktív résztvevő / <?= (int) $selected['max_participants'] ?> hely</p>
    <?php if ($rows === []): ?><p class="empty">Nincs aktív jelentkező.</p><?php endif; ?>
    <form method="post" action="<?= e(url('actions/attendance.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="training_session_id" value="<?= (int) $selected['id'] ?>">
        <input type="hidden" name="return_to" value="<?= e('oktato/resztvevok.php?edzes=' . (int) $selected['id']) ?>">
        <?php foreach ($rows as $row): ?>
            <fieldset class="participant-block">
                <legend><?= e($row['full_name']) ?></legend>
                <p>Kapcsolattartó: <?= e($row['contact_name']) ?> · <?= e($row['phone']) ?><?php if ($row['age_group_name']): ?> · <?= e($row['age_group_name']) ?><?php endif; ?></p>
                <?php if ($row['comments']): ?><p>Megjegyzés: <?= e($row['comments']) ?></p><?php endif; ?>
                <label class="field"><span>Jelenlét</span>
                    <select name="attendance[<?= (int) $row['participant_id'] ?>]">
                        <option value="">Nincs rögzítve</option>
                        <?php foreach (attendance_statuses() as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= selected_if($row['attendance_status'], $key) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </fieldset>
        <?php endforeach; ?>
        <?php if ($rows !== []): ?><button type="submit">Jelenlét mentése</button><?php endif; ?>
    </form>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/instructor-footer.php'; ?>
