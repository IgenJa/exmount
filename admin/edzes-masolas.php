<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$session = fetch_training((int) ($_GET['id'] ?? 0), true);
if (!$session) {
    http_response_code(404);
    exit('Az edzés nem található.');
}
$pageTitle = 'Edzés másolása';
$activeNav = 'edzesek.php';
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<p>A másolat átveszi a beállításokat, de nem viszi át a jelentkezéseket, a jelenlétet és az előzményeket.</p>
<?php render_errors(); ?>
<form class="form-panel stack" method="post" action="<?= e(url('actions/training.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="duplicate">
    <input type="hidden" name="id" value="<?= (int) $session['id'] ?>">
    <p><strong><?= e($session['name']) ?></strong></p>
    <label class="field"><span>Új dátum *</span><input type="date" name="session_date" required value="<?= e(old('session_date')) ?>"></label>
    <label class="field"><span>Kezdés *</span><input type="time" name="start_time" required value="<?= e(old('start_time', format_time($session['start_time']))) ?>"></label>
    <label class="field"><span>Befejezés *</span><input type="time" name="end_time" required value="<?= e(old('end_time', format_time($session['end_time']))) ?>"></label>
    <label class="field"><span>Oktató</span>
        <select name="instructor_id"><option value="">Nincs</option>
            <?php foreach (instructor_choices() as $instructor): ?>
                <option value="<?= (int) $instructor['id'] ?>"<?= selected_if(old('instructor_id'), $instructor['id']) ?>><?= e($instructor['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Másolat létrehozása</button>
</form>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
