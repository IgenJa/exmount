<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();

$action = (string) ($_POST['action'] ?? 'create');
$kind = ($_POST['kind'] ?? '') === 'program' ? 'program' : 'training';
$entityId = (int) ($_POST['entity_id'] ?? 0);

if ($action === 'create') {
    $fallback = $kind === 'program' ? 'program-jelentkezes.php?id=' . $entityId : 'jelentkezes.php?id=' . $entityId;
    action_guard(static function () use ($kind, $entityId): void {
        if (honeypot_tripped() || !form_timer_ok($kind . '-' . $entityId, 2)) {
            throw new AppException('A jelentkezést nem sikerült ellenőrizni. Töltse be újra az oldalt, és próbálja meg újra.');
        }
        if (!rate_limit_allow('registration', 10, 3600)) {
            throw new AppException('Túl sok jelentkezés érkezett erről a címről. Próbálja meg később.');
        }
        create_registration($kind, $entityId, $_POST, 'online', null);
        redirect('visszaigazolas.php');
    }, $fallback);
}

if ($action === 'cancel_token') {
    action_guard(static function () use ($kind): void {
        $token = (string) ($_POST['token'] ?? '');
        $registration = find_registration_by_token($token, $kind);
        if (!$registration) {
            throw new AppException('A lemondási hivatkozás érvénytelen.');
        }
        cancel_registration($kind, (int) $registration['id'], 'participant', null, $token);
        flash('success', 'A jelentkezést lemondtuk. A felszabadult helyeket visszavettük, és visszaigazolást küldünk, ha az e-mail cím még elérhető.');
        redirect('lemondas.php?t=' . urlencode($token) . ($kind === 'program' ? '&tipus=program' : ''));
    }, 'lemondas.php');
}

if ($action === 'admin_create') {
    $admin = require_admin();
    $fallback = (string) ($_POST['return_to'] ?? 'admin/jelentkezesek.php');
    action_guard(static function () use ($kind, $entityId, $admin): void {
        create_registration($kind, $entityId, $_POST, 'manual', (int) $admin['id']);
        flash('success', 'A jelentkezést rögzítettük.');
        redirect(safe_return((string) ($_POST['return_to'] ?? ''), 'admin/jelentkezesek.php'));
    }, $fallback);
}

if ($action === 'admin_update') {
    $admin = require_admin();
    action_guard(static function () use ($kind, $admin): void {
        update_registration($kind, (int) ($_POST['registration_id'] ?? 0), $_POST, (int) $admin['id']);
        flash('success', 'A jelentkezés módosítása sikerült.');
        redirect(safe_return((string) ($_POST['return_to'] ?? ''), 'admin/jelentkezesek.php'));
    }, (string) ($_POST['return_to'] ?? 'admin/jelentkezesek.php'));
}

if ($action === 'admin_cancel') {
    $admin = require_admin();
    action_guard(static function () use ($kind, $admin): void {
        cancel_registration($kind, (int) ($_POST['registration_id'] ?? 0), 'admin', (int) $admin['id']);
        flash('success', 'A jelentkezést lemondtuk, a helyek felszabadultak.');
        redirect(safe_return((string) ($_POST['return_to'] ?? ''), 'admin/jelentkezesek.php'));
    }, (string) ($_POST['return_to'] ?? 'admin/jelentkezesek.php'));
}

if ($action === 'anonymize') {
    $admin = require_admin();
    action_guard(static function () use ($kind, $admin): void {
        anonymize_registration($kind, (int) ($_POST['registration_id'] ?? 0), (int) $admin['id']);
        flash('success', 'A személyes adatokat anonimizáltuk.');
        redirect(safe_return((string) ($_POST['return_to'] ?? ''), 'admin/jelentkezesek.php'));
    }, (string) ($_POST['return_to'] ?? 'admin/jelentkezesek.php'));
}

http_response_code(400);
echo 'Ismeretlen művelet.';
