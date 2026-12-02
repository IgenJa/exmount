<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
$admin = require_admin();

action_guard(static function () use ($admin): void {
    if (($_POST['action'] ?? '') === 'anonymize_expired') {
        $count = anonymize_expired_personal_data((int) $admin['id']);
        flash('success', 'A lejárt adatok feldolgozása kész. Anonimizált jelentkezések: ' . $count . '.');
        redirect('admin/beallitasok.php');
    }
    $hours = (int) ($_POST['instructor_release_hours'] ?? 24);
    if ($hours < 0 || $hours > 240) {
        throw new AppException('A leadási határidő 0 és 240 óra között lehet.');
    }
    $months = (int) ($_POST['data_retention_months'] ?? 24);
    if ($months < 1 || $months > 120) {
        throw new AppException('A megőrzési idő 1 és 120 hónap között lehet.');
    }
    $threshold = (int) ($_POST['few_places_threshold'] ?? 3);
    if ($threshold < 1 || $threshold > 50) {
        throw new AppException('A kevés hely küszöbe 1 és 50 között lehet.');
    }
    save_setting('allow_registration_without_instructor', post_bool('allow_registration_without_instructor') ? '1' : '0');
    save_setting('instructor_release_hours', (string) $hours);
    save_setting('data_retention_months', (string) $months);
    save_setting('few_places_threshold', (string) $threshold);
    save_setting('smtp_host', post_string('smtp_host', 190));
    save_setting('smtp_port', (string) max(1, (int) ($_POST['smtp_port'] ?? 587)));
    save_setting('smtp_user', post_string('smtp_user', 190));
    $pass = (string) ($_POST['smtp_pass'] ?? '');
    if ($pass !== '') {
        save_setting('smtp_pass', $pass);
    }
    $encryption = (string) ($_POST['smtp_encryption'] ?? 'tls');
    if (!in_array($encryption, ['none', 'tls', 'ssl'], true)) {
        $encryption = 'tls';
    }
    save_setting('smtp_encryption', $encryption);
    $from = post_string('mail_from', 190);
    if ($from !== '' && !valid_email($from)) {
        throw new AppException('A feladó e-mail címe érvénytelen.');
    }
    save_setting('mail_from', $from);
    save_setting('mail_from_name', post_string('mail_from_name', 150));
    $notify = post_string('notify_admin_email', 190);
    if ($notify !== '' && !valid_email($notify)) {
        throw new AppException('Az értesítési e-mail cím érvénytelen.');
    }
    save_setting('notify_admin_email', $notify);
    log_activity('settings_saved', 'Rendszerbeállítások módosítva. Az SMTP jelszó nem került a naplóba.', (int) $admin['id'], 'admin', 'settings', null);
    flash('success', 'A beállítások mentésre kerültek.');
    redirect('admin/beallitasok.php');
}, 'admin/beallitasok.php');
