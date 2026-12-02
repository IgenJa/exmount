<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();

action_guard(static function (): void {
    if (honeypot_tripped() || !form_timer_ok('contact', 2)) {
        throw new AppException('Az üzenetet nem sikerült ellenőrizni. Töltse be újra az oldalt.');
    }
    if (!rate_limit_allow('contact', 5, 3600)) {
        throw new AppException('Túl sok üzenet érkezett. Próbálja meg később.');
    }
    $name = post_string('sender_name', 150);
    $email = mb_strtolower(post_string('email', 190));
    $subject = post_string('subject', 180);
    $message = post_string('message', 5000);
    if ($name === '' || !valid_email($email) || $subject === '' || mb_strlen($message) < 5) {
        throw new AppException('Töltse ki a nevet, az érvényes e-mail címet, a tárgyat és az üzenetet.');
    }
    if (empty($_POST['privacy'])) {
        throw new AppException('Az üzenetküldéshez el kell fogadni az adatkezelési tájékoztatót.');
    }
    $statement = db()->prepare('INSERT INTO contact_messages (sender_name, email, subject, message, privacy_accepted_at, status, ip_hash, created_at) VALUES (?, ?, ?, ?, ?, \'uj\', ?, ?)');
    $now = sql_now();
    $statement->execute([$name, $email, $subject, $message, $now, client_ip_hash(), $now]);
    $id = (int) db()->lastInsertId();
    $stored = ['id' => $id, 'sender_name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message];
    mail_contact_copy($stored);
    notify_admins('contact_message', 'Új kapcsolati üzenet', $subject, 'admin/uzenetek.php?id=' . $id);
    flash('success', 'Üzenetét rögzítettük. Ha az e-mail kézbesítése sikertelen, az adminisztrátor akkor is látja az üzenetet.');
    redirect('kapcsolat.php');
}, 'kapcsolat.php');
