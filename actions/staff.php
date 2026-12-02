<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
$admin = require_admin();

action_guard(static function () use ($admin): void {
    $action = (string) ($_POST['action'] ?? 'save');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'create') {
        $newId = create_staff_user('instructor', post_string('full_name', 150), post_string('email', 190), (string) ($_POST['password'] ?? ''), post_string('phone', 40), post_bool('is_active'));
        $now = sql_now();
        db()->prepare('UPDATE instructor_profiles SET short_intro=?, experience=?, qualifications=?, specializations=?, is_public=?, updated_at=? WHERE user_id=?')
            ->execute([post_string('short_intro', 2000), post_string('experience', 2000), post_string('qualifications', 2000), post_string('specializations', 2000), post_bool('is_public'), $now, $newId]);
        log_activity('instructor_saved', 'Oktatói fiók létrehozva.', (int) $admin['id'], 'admin', 'user', $newId);
        flash('success', 'Az oktatói fiók elkészült.');
        redirect('admin/oktato.php?id=' . $newId);
    }
    $statement = db()->prepare("SELECT * FROM users WHERE id = ? AND role = 'instructor'");
    $statement->execute([$id]);
    $user = $statement->fetch();
    if (!$user) {
        throw new AppException('Az oktató nem található.');
    }
    $email = mb_strtolower(post_string('email', 190));
    if (!valid_email($email)) {
        throw new AppException('Az e-mail cím érvénytelen.');
    }
    $phone = post_string('phone', 40);
    if ($phone !== '' && !valid_phone($phone)) {
        throw new AppException('A telefonszám érvénytelen.');
    }
    $name = post_string('full_name', 150);
    if ($name === '') {
        throw new AppException('A név kötelező.');
    }
    $now = sql_now();
    try {
        db()->prepare('UPDATE users SET email=?, full_name=?, phone=?, is_active=?, updated_at=? WHERE id=?')
            ->execute([$email, $name, $phone !== '' ? $phone : null, post_bool('is_active'), $now, $id]);
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
            throw new AppException('Ez az e-mail cím már foglalt.');
        }
        throw $exception;
    }
    $password = (string) ($_POST['password'] ?? '');
    if ($password !== '') {
        if (!password_is_strong($password)) {
            throw new AppException('Az új jelszó legalább 10 karakter legyen, és tartalmazzon betűt és számot.');
        }
        db()->prepare('UPDATE users SET password_hash=?, updated_at=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $now, $id]);
    }
    $photo = null;
    if (!empty($_FILES['photo']['name'])) {
        $photo = store_upload($_FILES['photo'], 'instructors');
    }
    if ($photo !== null) {
        $old = db()->prepare('SELECT photo_path FROM instructor_profiles WHERE user_id = ?');
        $old->execute([$id]);
        delete_managed_upload((string) $old->fetchColumn());
        db()->prepare('UPDATE instructor_profiles SET photo_path=? WHERE user_id=?')->execute([$photo, $id]);
    }
    db()->prepare('UPDATE instructor_profiles SET short_intro=?, experience=?, qualifications=?, specializations=?, is_public=?, updated_at=? WHERE user_id=?')
        ->execute([post_string('short_intro', 5000), post_string('experience', 5000), post_string('qualifications', 5000), post_string('specializations', 5000), post_bool('is_public'), $now, $id]);
    log_activity('instructor_saved', 'Oktatói fiók módosítva: ' . $name, (int) $admin['id'], 'admin', 'user', $id);
    flash('success', 'Az oktató adatai mentésre kerültek.');
    redirect('admin/oktato.php?id=' . $id);
}, 'admin/oktatok.php');
