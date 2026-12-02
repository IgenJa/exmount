<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
$user = require_instructor();

action_guard(static function () use ($user): void {
    $current = (string) ($_POST['current_password'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    $phone = post_string('phone', 40);
    if ($phone !== '' && !valid_phone($phone)) {
        throw new AppException('A telefonszám érvénytelen.');
    }
    $now = sql_now();
    db()->prepare('UPDATE users SET phone=?, updated_at=? WHERE id=?')->execute([$phone !== '' ? $phone : null, $now, (int) $user['id']]);
    if (!empty($_FILES['photo']['name'])) {
        $photo = store_upload($_FILES['photo'], 'instructors');
        $old = db()->prepare('SELECT photo_path FROM instructor_profiles WHERE user_id = ?');
        $old->execute([(int) $user['id']]);
        delete_managed_upload((string) $old->fetchColumn());
        db()->prepare('UPDATE instructor_profiles SET photo_path=? WHERE user_id=?')->execute([$photo, (int) $user['id']]);
    }
    db()->prepare('UPDATE instructor_profiles SET short_intro=?, experience=?, qualifications=?, specializations=?, updated_at=? WHERE user_id=?')
        ->execute([
            post_string('short_intro', 5000),
            post_string('experience', 5000),
            post_string('qualifications', 5000),
            post_string('specializations', 5000),
            $now,
            (int) $user['id'],
        ]);
    if ($password !== '' || $confirm !== '') {
        $row = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $row->execute([(int) $user['id']]);
        if (!password_verify($current, (string) $row->fetchColumn())) {
            throw new AppException('A jelenlegi jelszó nem megfelelő.');
        }
        if ($password !== $confirm || !password_is_strong($password)) {
            throw new AppException('Az új jelszó kétszer egyezzen, legyen legalább 10 karakter, és tartalmazzon betűt és számot.');
        }
        db()->prepare('UPDATE users SET password_hash=?, updated_at=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $now, (int) $user['id']]);
        log_activity('password_changed', 'Oktató jelszót módosított.', (int) $user['id'], 'instructor', 'user', (int) $user['id']);
    }
    log_activity('profile_updated', 'Oktató a saját profilját módosította.', (int) $user['id'], 'instructor', 'user', (int) $user['id']);
    flash('success', 'A profil mentése sikerült. A nyilvános megjelenést az adminisztrátor kapcsolja.');
    redirect('oktato/profil.php');
}, 'oktato/profil.php');
