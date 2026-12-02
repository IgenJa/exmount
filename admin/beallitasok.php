<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Beállítások';
$activeNav = 'beallitasok.php';
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<form class="form-panel stack" method="post" action="<?= e(url('actions/settings.php')) ?>">
    <?= csrf_field() ?>
    <h2>Edzésszervezés</h2>
    <label class="check"><input type="checkbox" name="allow_registration_without_instructor" value="1" <?= checked_if(setting('allow_registration_without_instructor', '0') === '1') ?>> Jelentkezés engedélyezése oktató nélkül is</label>
    <p class="help">Alapértelmezés szerint ki van kapcsolva, hogy ne lehessen olyan edzésre jelentkezni, amely még nincs oktatóhoz rendelve.</p>
    <label class="field"><span>Oktatói leadási határidő (órával a kezdés előtt)</span><input type="number" min="0" max="240" name="instructor_release_hours" value="<?= e(setting('instructor_release_hours', '24')) ?>"></label>
    <label class="field"><span>Kevés szabad hely küszöbe</span><input type="number" min="1" max="50" name="few_places_threshold" value="<?= e(setting('few_places_threshold', '3')) ?>"></label>
    <h2>Adatmegőrzés</h2>
    <label class="field"><span>Személyes adatok megőrzése (hónap)</span><input type="number" min="1" max="120" name="data_retention_months" value="<?= e(setting('data_retention_months', '24')) ?>"></label>
    <p class="help">A lejárt adatok anonimizálása nem fut automatikusan. Az alábbi gomb indítja el.</p>
    <h2>E-mail</h2>
    <label class="field"><span>SMTP kiszolgáló</span><input name="smtp_host" value="<?= e(setting('smtp_host', '')) ?>"></label>
    <label class="field"><span>Port</span><input name="smtp_port" value="<?= e(setting('smtp_port', '587')) ?>"></label>
    <label class="field"><span>Titkosítás</span>
        <select name="smtp_encryption">
            <?php foreach (['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'Nincs'] as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= selected_if(setting('smtp_encryption', 'tls'), $key) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="field"><span>SMTP felhasználó</span><input name="smtp_user" value="<?= e(setting('smtp_user', '')) ?>" autocomplete="off"></label>
    <label class="field"><span>SMTP jelszó</span><input type="password" name="smtp_pass" value="" autocomplete="new-password" placeholder="Üresen hagyva a régi marad"></label>
    <label class="field"><span>Feladó e-mail</span><input type="email" name="mail_from" value="<?= e(setting('mail_from', '')) ?>"></label>
    <label class="field"><span>Feladó neve</span><input name="mail_from_name" value="<?= e(setting('mail_from_name', 'Exmount Síiskola')) ?>"></label>
    <label class="field"><span>Adminisztrátori értesítési e-mail</span><input type="email" name="notify_admin_email" value="<?= e(setting('notify_admin_email', '')) ?>"></label>
    <p class="help">Ha az SMTP üres, a rendszer a tárhely mail() függvényét próbálja. A sikertelen küldés nem vonja vissza a jelentkezést.</p>
    <button type="submit">Beállítások mentése</button>
</form>
<form class="stack-top" method="post" action="<?= e(url('actions/settings.php')) ?>" data-confirm="Anonimizálja a megőrzési időn túli személyes adatokat?">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="anonymize_expired">
    <button type="submit">Lejárt személyes adatok anonimizálása</button>
</form>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
