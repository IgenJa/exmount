<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function send_email(string $to, string $subject, string $text, ?string $relatedType = null, ?int $relatedId = null): bool
{
    $to = trim($to);
    $subject = str_replace(["\r", "\n"], '', $subject);
    if (!valid_email($to)) {
        log_email($to, $subject, 'failed', 'Érvénytelen címzett.', $relatedType, $relatedId);
        return false;
    }
    try {
        $fromEmail = trim((string) setting('mail_from', ''));
        $fromName = trim((string) setting('mail_from_name', site_name()));
        if ($fromEmail === '' || !valid_email($fromEmail)) {
            $contact = content('contact_email', '');
            if (valid_email($contact)) {
                $fromEmail = $contact;
            }
        }
        if ($fromEmail === '' || !valid_email($fromEmail)) {
            throw new RuntimeException('A feladó e-mail címe nincs beállítva.');
        }
        $message = build_text_message($fromName, $fromEmail, $to, $subject, $text);
        $host = trim((string) setting('smtp_host', ''));
        if ($host !== '') {
            smtp_deliver($host, $fromEmail, $to, $message);
        } else {
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $headers = 'MIME-Version: 1.0' . "\r\n"
                . 'Content-Type: text/plain; charset=UTF-8' . "\r\n"
                . 'From: ' . encode_mail_address($fromName, $fromEmail) . "\r\n";
            $ok = @mail($to, $encodedSubject, str_replace("\n", "\r\n", $text), $headers);
            if (!$ok) {
                throw new RuntimeException('A mail() küldés sikertelen.');
            }
        }
        log_email($to, $subject, 'sent', null, $relatedType, $relatedId);
        return true;
    } catch (Throwable $exception) {
        if (!str_contains($exception->getMessage(), 'feladó e-mail címe nincs beállítva')) {
            log_exception($exception);
        }
        log_email($to, $subject, 'failed', mb_substr($exception->getMessage(), 0, 500), $relatedType, $relatedId);
        return false;
    }
}

function build_text_message(string $fromName, string $fromEmail, string $to, string $subject, string $text): string
{
    $headers = [
        'Date: ' . date(DATE_RFC2822),
        'From: ' . encode_mail_address($fromName, $fromEmail),
        'To: ' . $to,
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    $body = str_replace(["\r\n", "\r"], "\n", $text);
    $body = preg_replace('/^\./m', '..', $body) ?? $body;
    return implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $body);
}

function encode_mail_address(string $name, string $email): string
{
    $name = str_replace(["\r", "\n"], '', $name);
    $email = str_replace(["\r", "\n"], '', $email);
    if ($name === '') {
        return $email;
    }
    return '=?UTF-8?B?' . base64_encode($name) . '?= <' . $email . '>';
}

function smtp_deliver(string $host, string $fromEmail, string $to, string $message): void
{
    $port = (int) setting('smtp_port', '587');
    $encryption = (string) setting('smtp_encryption', 'tls');
    $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        throw new RuntimeException('SMTP kapcsolódás sikertelen: ' . $errstr);
    }
    stream_set_timeout($socket, 15);
    smtp_expect($socket, [220]);
    $helloHost = parse_url((string) cfg('app_url', 'https://exmount.hu'), PHP_URL_HOST) ?: 'localhost';
    smtp_command($socket, 'EHLO ' . $helloHost, [250]);
    if ($encryption === 'tls') {
        smtp_command($socket, 'STARTTLS', [220]);
        $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        }
        if (!stream_socket_enable_crypto($socket, true, $crypto)) {
            throw new RuntimeException('A STARTTLS kapcsolódás sikertelen.');
        }
        smtp_command($socket, 'EHLO ' . $helloHost, [250]);
    }
    $user = (string) setting('smtp_user', '');
    $pass = (string) setting('smtp_pass', '');
    if ($user !== '') {
        smtp_command($socket, 'AUTH LOGIN', [334]);
        smtp_command($socket, base64_encode($user), [334]);
        smtp_command($socket, base64_encode($pass), [235]);
    }
    smtp_command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
    smtp_command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
    smtp_command($socket, 'DATA', [354]);
    fwrite($socket, $message . "\r\n.\r\n");
    smtp_expect($socket, [250]);
    smtp_command($socket, 'QUIT', [221]);
    fclose($socket);
}

function smtp_command($socket, string $command, array $okCodes): void
{
    fwrite($socket, $command . "\r\n");
    smtp_expect($socket, $okCodes);
}

function smtp_expect($socket, array $okCodes): void
{
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $okCodes, true)) {
        throw new RuntimeException('SMTP válasz: ' . trim($response));
    }
}

function log_email(string $recipient, string $subject, string $status, ?string $error, ?string $relatedType, ?int $relatedId): void
{
    try {
        $statement = db()->prepare('INSERT INTO email_logs (recipient, subject, status, error_message, related_type, related_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $statement->execute([
            mb_substr($recipient, 0, 190),
            mb_substr($subject, 0, 255),
            $status,
            $error !== null ? mb_substr($error, 0, 500) : null,
            $relatedType,
            $relatedId,
            sql_now(),
        ]);
    } catch (Throwable $exception) {
        log_exception($exception);
    }
}

function mail_training_confirmation(array $registration, array $session, string $token): bool
{
    $when = format_date($session['session_date']) . ' ' . format_time($session['start_time']) . '–' . format_time($session['end_time']);
    $lines = [
        'Kedves ' . $registration['contact_name'] . '!',
        '',
        'A jelentkezését rögzítettük.',
        '',
        'Edzés: ' . $session['name'],
        'Időpont: ' . $when,
        'Helyszín: ' . (($session['location'] ?? '') !== '' ? $session['location'] : 'Nincs megadva'),
        'Résztvevők száma: ' . $registration['participant_count'],
        'Részvételi díj: ' . format_money($session['fee_amount'] ?? null),
        'Hivatkozási szám: ' . $registration['reference_code'],
        '',
        'Lemondás a határidőig ezen a hivatkozáson: ' . absolute_url('lemondas.php?t=' . urlencode($token)),
        '',
        contact_signature(),
    ];
    return send_email($registration['email'], 'Jelentkezés visszaigazolása – ' . $registration['reference_code'], implode("\n", $lines), 'training_registration', (int) $registration['id']);
}

function mail_program_confirmation(array $registration, array $program, string $token): bool
{
    $lines = [
        'Kedves ' . $registration['contact_name'] . '!',
        '',
        'A programjelentkezését rögzítettük.',
        '',
        'Program: ' . $program['name'],
        'Időpont: ' . format_datetime($program['starts_at'] ?? null),
        'Helyszín: ' . (($program['location'] ?? '') !== '' ? $program['location'] : 'Nincs megadva'),
        'Résztvevők száma: ' . $registration['participant_count'],
        'Részvételi díj: ' . format_money($program['fee_amount'] ?? null),
        'Hivatkozási szám: ' . $registration['reference_code'],
        '',
        'Lemondás a határidőig ezen a hivatkozáson: ' . absolute_url('lemondas.php?t=' . urlencode($token) . '&tipus=program'),
        '',
        contact_signature(),
    ];
    return send_email($registration['email'], 'Programjelentkezés visszaigazolása – ' . $registration['reference_code'], implode("\n", $lines), 'program_registration', (int) $registration['id']);
}

function mail_registration_cancelled(array $registration, string $title, string $when): bool
{
    $lines = [
        'Kedves ' . $registration['contact_name'] . '!',
        '',
        'A jelentkezését lemondtuk.',
        '',
        'Megnevezés: ' . $title,
        'Időpont: ' . $when,
        'Hivatkozási szám: ' . $registration['reference_code'],
        'Felszabadított helyek: ' . $registration['participant_count'],
        '',
        contact_signature(),
    ];
    return send_email($registration['email'], 'Jelentkezés lemondva – ' . $registration['reference_code'], implode("\n", $lines), 'registration', (int) $registration['id']);
}

function mail_session_cancelled(array $registration, array $session): bool
{
    $reason = trim((string) ($session['cancellation_reason'] ?? ''));
    $lines = [
        'Kedves ' . $registration['contact_name'] . '!',
        '',
        'Az alábbi edzés elmarad:',
        $session['name'],
        format_date($session['session_date']) . ' ' . format_time($session['start_time']) . '–' . format_time($session['end_time']),
        'Hivatkozási szám: ' . $registration['reference_code'],
    ];
    if ($reason !== '') {
        $lines[] = '';
        $lines[] = 'Indoklás: ' . $reason;
    }
    $lines[] = '';
    $lines[] = contact_signature();
    return send_email($registration['email'], 'Edzés elmarad – ' . $session['name'], implode("\n", $lines), 'training_registration', (int) $registration['id']);
}

function mail_session_changed(array $registration, array $session): bool
{
    $lines = [
        'Kedves ' . $registration['contact_name'] . '!',
        '',
        'Egy edzés fontos adata megváltozott, amelyre jelentkezése van.',
        '',
        'Edzés: ' . $session['name'],
        'Időpont: ' . format_date($session['session_date']) . ' ' . format_time($session['start_time']) . '–' . format_time($session['end_time']),
        'Helyszín: ' . (($session['location'] ?? '') !== '' ? $session['location'] : 'Nincs megadva'),
        'Részvételi díj: ' . format_money($session['fee_amount'] ?? null),
        'Hivatkozási szám: ' . $registration['reference_code'],
        '',
        contact_signature(),
    ];
    return send_email($registration['email'], 'Edzés adatainak változása – ' . $session['name'], implode("\n", $lines), 'training_registration', (int) $registration['id']);
}

function mail_contact_copy(array $message): bool
{
    $to = trim((string) setting('notify_admin_email', ''));
    if ($to === '' || !valid_email($to)) {
        $contact = content('contact_email', '');
        $to = valid_email($contact) ? $contact : '';
    }
    if ($to === '') {
        return false;
    }
    $lines = [
        'Új üzenet érkezett a kapcsolati űrlapon.',
        '',
        'Név: ' . $message['sender_name'],
        'E-mail: ' . $message['email'],
        'Tárgy: ' . $message['subject'],
        '',
        $message['message'],
    ];
    return send_email($to, 'Új kapcsolati üzenet – ' . $message['subject'], implode("\n", $lines), 'contact_message', (int) $message['id']);
}

function mail_staff(string $to, string $subject, string $text, ?string $relatedType = null, ?int $relatedId = null): bool
{
    if (!valid_email($to)) {
        return false;
    }
    return send_email($to, $subject, $text . "\n\n" . contact_signature(), $relatedType, $relatedId);
}

function contact_signature(): string
{
    $lines = [site_name()];
    $phone = content('contact_phone', '');
    $email = content('contact_email', '');
    $address = content('contact_address', '');
    if (!contact_is_placeholder($phone)) {
        $lines[] = 'Telefon: ' . $phone;
    }
    if (!contact_is_placeholder($email)) {
        $lines[] = 'E-mail: ' . $email;
    }
    if (!contact_is_placeholder($address)) {
        $lines[] = 'Cím: ' . $address;
    }
    return implode("\n", $lines);
}
