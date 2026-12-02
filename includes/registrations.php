<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function registration_tables(string $kind): array
{
    if ($kind === 'training') {
        return [
            'reg' => 'training_registrations',
            'parts' => 'training_registration_participants',
            'fk' => 'training_session_id',
        ];
    }
    if ($kind === 'program') {
        return [
            'reg' => 'program_registrations',
            'parts' => 'program_registration_participants',
            'fk' => 'program_id',
        ];
    }
    throw new AppException('Ismeretlen jelentkezési típus.');
}

function registration_closed_reason(array $row, string $kind, string $source): ?string
{
    if (($row['status'] ?? '') === 'lemondva') {
        return $kind === 'training' ? 'Az edzés elmarad.' : 'A program elmarad.';
    }
    if ($kind === 'training' && ($row['status'] ?? '') === 'teljesitve') {
        return 'Az edzés már lezárult.';
    }
    if (($row['status'] ?? '') === 'piszkozat' || ($kind === 'program' && ($row['status'] ?? '') === 'archivalt')) {
        return 'A jelentkezés nem elérhető.';
    }
    if ($source === 'online' && (int) ($row['is_public'] ?? 0) !== 1) {
        return 'A jelentkezés nem elérhető.';
    }
    if ($source === 'online' && (int) ($row['registration_enabled'] ?? 0) !== 1) {
        return 'A jelentkezés nincs engedélyezve.';
    }
    $start = $kind === 'training' ? session_bounds($row)[0] : (string) ($row['starts_at'] ?? '');
    if ($source === 'online' && $start !== '' && sql_now() >= $start) {
        return $kind === 'training' ? 'Az edzés már elkezdődött.' : 'A program már elkezdődött.';
    }
    if ($source === 'online' && !empty($row['registration_deadline']) && sql_now() > $row['registration_deadline']) {
        return 'A jelentkezési határidő lejárt.';
    }
    if ($kind === 'training' && $source === 'online' && empty($row['instructor_id']) && setting('allow_registration_without_instructor', '0') !== '1') {
        return 'A jelentkezés az oktató kijelölése után nyílik meg.';
    }
    return null;
}

function availability_state(array $row, string $kind): string
{
    if (($row['status'] ?? '') === 'lemondva') {
        return 'cancelled';
    }
    if (registration_closed_reason($row, $kind, 'online') !== null) {
        return 'closed';
    }
    $remaining = (int) $row['max_participants'] - (int) ($row['registered_count'] ?? 0);
    if ($remaining <= 0) {
        return 'full';
    }
    $threshold = max(1, (int) setting('few_places_threshold', '3'));
    if ($remaining <= $threshold) {
        return 'few';
    }
    return 'open';
}

function availability_label(string $state): string
{
    return availability_labels()[$state] ?? $state;
}

function extract_participants(array $input, array $entity): array
{
    $audience = (string) ($entity['target_audience'] ?? 'vegyes');
    $count = (int) ($input['participant_count'] ?? 0);
    if ($count < 1 || $count > 30) {
        throw new AppException('A résztvevők száma 1 és 30 között lehet.');
    }
    $rows = $input['participants'] ?? [];
    if (!is_array($rows)) {
        $rows = [];
    }
    $clean = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $isChild = 0;
        if ($audience === 'gyerek') {
            $isChild = 1;
        } elseif ($audience === 'vegyes') {
            $isChild = !empty($row['is_child']) ? 1 : 0;
        }
        $clean[] = [
            'full_name' => trim((string) ($row['full_name'] ?? '')),
            'is_child' => $isChild,
            'age_group_id' => (int) ($row['age_group_id'] ?? 0),
        ];
    }
    if ($audience === 'felnott' && $count === 1 && ($clean === [] || $clean[0]['full_name'] === '')) {
        $clean = [[
            'full_name' => trim((string) ($input['contact_name'] ?? '')),
            'is_child' => 0,
            'age_group_id' => 0,
        ]];
    }
    if (count($clean) !== $count) {
        throw new AppException('A résztvevők száma nem egyezik a megadott névsorral. Frissítse a résztvevő mezőket.');
    }
    $allowed = [];
    foreach ($entity['age_groups'] ?? [] as $group) {
        $allowed[] = (int) $group['id'];
    }
    foreach ($clean as &$person) {
        if ($person['full_name'] === '' || mb_strlen($person['full_name']) > 150) {
            throw new AppException('Minden résztvevő nevét meg kell adni.');
        }
        if ($person['is_child'] === 1) {
            if ($person['age_group_id'] <= 0 || ($allowed !== [] && !in_array($person['age_group_id'], $allowed, true))) {
                throw new AppException('Gyermek résztvevőnél a meghirdetett életkori csoportot ki kell választani.');
            }
        } else {
            $person['age_group_id'] = null;
        }
    }
    unset($person);
    return $clean;
}

function validate_registration_contact(array $input): array
{
    $name = trim((string) ($input['contact_name'] ?? ''));
    $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
    $phone = trim((string) ($input['phone'] ?? ''));
    $comments = trim((string) ($input['comments'] ?? ''));
    if ($name === '' || mb_strlen($name) > 150) {
        throw new AppException('A név megadása kötelező.');
    }
    if (!valid_email($email)) {
        throw new AppException('Az e-mail cím érvénytelen.');
    }
    if (!valid_phone($phone)) {
        throw new AppException('A telefonszám érvénytelen.');
    }
    if (mb_strlen($comments) > 2000) {
        throw new AppException('A megjegyzés legfeljebb 2000 karakter lehet.');
    }
    if (empty($input['privacy'])) {
        throw new AppException('A jelentkezéshez el kell fogadni az adatkezelési tájékoztatót.');
    }
    return [
        'contact_name' => $name,
        'email' => $email,
        'phone' => $phone,
        'comments' => $comments !== '' ? $comments : null,
    ];
}

function make_reference(PDO $pdo, string $table): string
{
    $allowed = ['training_registrations' => true, 'program_registrations' => true];
    if (!isset($allowed[$table])) {
        throw new AppException('Érvénytelen hivatkozás.');
    }
    for ($i = 0; $i < 5; $i++) {
        $reference = 'EX-' . now_local()->format('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $statement = $pdo->prepare('SELECT id FROM ' . $table . ' WHERE reference_code = ?');
        $statement->execute([$reference]);
        if (!$statement->fetch()) {
            return $reference;
        }
    }
    throw new AppException('Nem sikerült hivatkozási számot képezni. Próbálja újra.');
}

function create_registration(string $kind, int $entityId, array $input, string $source, ?int $actorId): array
{
    if (!in_array($source, ['online', 'manual'], true)) {
        throw new AppException('Érvénytelen jelentkezési forrás.');
    }
    $contact = validate_registration_contact($input);
    $created = db_transaction(function (PDO $pdo) use ($kind, $entityId, $input, $source, $actorId, $contact): array {
        if ($kind === 'training') {
            $entity = lock_training_row($pdo, $entityId);
            $entity = attach_age_groups_single($pdo, $entity, 'training');
        } else {
            $entity = lock_program_row($pdo, $entityId);
            $entity = attach_age_groups_single($pdo, $entity, 'program');
        }
        $closed = registration_closed_reason($entity, $kind, $source);
        if ($closed !== null) {
            throw new AppException($closed);
        }
        $participants = extract_participants($input, $entity);
        $count = count($participants);
        $used = active_registration_count($pdo, $kind, $entityId);
        $remaining = (int) $entity['max_participants'] - $used;
        if ($count > $remaining) {
            throw new AppException('Nincs elég szabad hely. Szabad helyek száma: ' . max(0, $remaining) . '.');
        }
        $tables = registration_tables($kind);
        $token = bin2hex(random_bytes(32));
        $now = sql_now();
        $reference = make_reference($pdo, $tables['reg']);
        $statement = $pdo->prepare(
            'INSERT INTO ' . $tables['reg'] . ' (' . $tables['fk'] . ', reference_code, contact_name, email, phone, participant_count, comments, privacy_accepted_at, status, cancel_token_hash, source, created_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'aktiv\', ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $entityId,
            $reference,
            $contact['contact_name'],
            $contact['email'],
            $contact['phone'],
            $count,
            $contact['comments'],
            $now,
            hash('sha256', $token),
            $source,
            $actorId,
            $now,
            $now,
        ]);
        $registrationId = (int) $pdo->lastInsertId();
        $part = $pdo->prepare('INSERT INTO ' . $tables['parts'] . ' (registration_id, full_name, age_group_id, is_child) VALUES (?, ?, ?, ?)');
        foreach ($participants as $person) {
            $part->execute([$registrationId, $person['full_name'], $person['age_group_id'], $person['is_child']]);
        }
        log_activity(
            'registration_created',
            ($kind === 'training' ? 'Edzésjelentkezés' : 'Programjelentkezés') . ' rögzítve: ' . $reference . ', ' . $count . ' fő, ' . $entity['name'],
            $actorId,
            $source === 'manual' ? 'admin' : null,
            $kind === 'training' ? 'training_registration' : 'program_registration',
            $registrationId,
            $source === 'manual'
        );
        return [
            'id' => $registrationId,
            'reference' => $reference,
            'token' => $token,
            'count' => $count,
            'contact' => $contact,
            'entity' => $entity,
            'kind' => $kind,
        ];
    });
    registration_created_side_effects($created);
    return $created;
}

function attach_age_groups_single(PDO $pdo, array $entity, string $kind): array
{
    if ($kind === 'training') {
        $sql = 'SELECT a.id, a.name FROM training_session_age_groups g JOIN age_groups a ON a.id = g.age_group_id WHERE g.training_session_id = ? ORDER BY a.sort_order';
    } else {
        $sql = 'SELECT a.id, a.name FROM program_age_groups g JOIN age_groups a ON a.id = g.age_group_id WHERE g.program_id = ? ORDER BY a.sort_order';
    }
    $statement = $pdo->prepare($sql);
    $statement->execute([(int) $entity['id']]);
    $entity['age_groups'] = $statement->fetchAll();
    return $entity;
}

function registration_created_side_effects(array $created): void
{
    dispatch_after_commit([
        static function () use ($created): void {
            $registration = [
                'id' => $created['id'],
                'contact_name' => $created['contact']['contact_name'],
                'email' => $created['contact']['email'],
                'participant_count' => $created['count'],
                'reference_code' => $created['reference'],
            ];
            $sent = $created['kind'] === 'training'
                ? mail_training_confirmation($registration, $created['entity'], $created['token'])
                : mail_program_confirmation($registration, $created['entity'], $created['token']);
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['last_registration'] = [
                    'kind' => $created['kind'],
                    'id' => $created['id'],
                    'reference' => $created['reference'],
                    'email_sent' => $sent,
                    'name' => $created['entity']['name'],
                ];
            }
            $title = $created['kind'] === 'training' ? 'Új edzésjelentkezés' : 'Új programjelentkezés';
            $link = $created['kind'] === 'training'
                ? 'admin/jelentkezes.php?id=' . $created['id']
                : 'admin/program-jelentkezes.php?id=' . $created['id'];
            notify_admins(
                $created['kind'] === 'training' ? 'training_registration' : 'program_registration',
                $title,
                $created['reference'] . ' – ' . $created['entity']['name'] . ', ' . $created['count'] . ' fő',
                $link
            );
            $adminMail = admin_email_address();
            if ($adminMail !== '') {
                mail_staff($adminMail, $title, $created['reference'] . "\n" . $created['entity']['name'] . "\n" . $created['count'] . ' fő', $created['kind'], $created['id']);
            }
            if ($created['kind'] === 'training' && !empty($created['entity']['instructor_id'])) {
                $instructorId = (int) $created['entity']['instructor_id'];
                notify_user($instructorId, 'participant_registered', 'Új jelentkező az edzésére', $created['entity']['name'] . ' – ' . $created['count'] . ' fő', 'oktato/resztvevok.php?edzes=' . $created['entity']['id']);
                mail_staff(user_email($instructorId), 'Új jelentkező', $created['entity']['name'] . ' – ' . $created['count'] . ' új résztvevő.', 'training_session', (int) $created['entity']['id']);
            }
        },
    ]);
}

function find_registration_by_token(string $token, string $kind): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $tables = registration_tables($kind);
    $statement = db()->prepare('SELECT * FROM ' . $tables['reg'] . ' WHERE cancel_token_hash = ?');
    $statement->execute([hash('sha256', $token)]);
    $row = $statement->fetch();
    return $row ?: null;
}

function load_registration(string $kind, int $id): ?array
{
    $tables = registration_tables($kind);
    $statement = db()->prepare('SELECT * FROM ' . $tables['reg'] . ' WHERE id = ?');
    $statement->execute([$id]);
    $row = $statement->fetch();
    if (!$row) {
        return null;
    }
    $parts = db()->prepare('SELECT * FROM ' . $tables['parts'] . ' WHERE registration_id = ? ORDER BY id');
    $parts->execute([$id]);
    $row['participants'] = $parts->fetchAll();
    if ($kind === 'training') {
        $row['entity'] = fetch_training((int) $row['training_session_id'], true);
    } else {
        $row['entity'] = fetch_program((int) $row['program_id'], true);
    }
    return $row;
}

function participant_cancel_block(array $registration, array $entity, string $kind): ?string
{
    if (($registration['status'] ?? '') !== 'aktiv') {
        return 'Ez a jelentkezés már nem aktív.';
    }
    if (!empty($registration['anonymized_at'])) {
        return 'A lemondási hivatkozás érvénytelen.';
    }
    if (($entity['status'] ?? '') === 'lemondva') {
        return 'A foglalkozás elmaradt, külön lemondás nem szükséges.';
    }
    $deadline = $entity['cancellation_deadline'] ?? null;
    if ($deadline) {
        if (sql_now() > $deadline) {
            return 'A lemondási határidő lejárt. Ha mégis le szeretné mondani, vegye fel a kapcsolatot az üzemeltetővel.';
        }
        return null;
    }
    $start = $kind === 'training' ? session_bounds($entity)[0] : (string) ($entity['starts_at'] ?? '');
    if ($start !== '' && sql_now() >= $start) {
        return 'A foglalkozás már elkezdődött, ezen a hivatkozáson már nem mondható le.';
    }
    return null;
}

function cancel_registration(string $kind, int $registrationId, string $source, ?int $actorId, ?string $token = null): array
{
    $packed = db_transaction(function (PDO $pdo) use ($kind, $registrationId, $source, $actorId, $token): array {
        $tables = registration_tables($kind);
        $statement = $pdo->prepare('SELECT * FROM ' . $tables['reg'] . ' WHERE id = ? FOR UPDATE');
        $statement->execute([$registrationId]);
        $registration = $statement->fetch();
        if (!$registration) {
            throw new AppException('A lemondási hivatkozás érvénytelen.');
        }
        if ($token !== null && !hash_equals((string) $registration['cancel_token_hash'], hash('sha256', $token))) {
            throw new AppException('A lemondási hivatkozás érvénytelen.');
        }
        $entityId = (int) $registration[$tables['fk']];
        $entity = $kind === 'training' ? lock_training_row($pdo, $entityId) : lock_program_row($pdo, $entityId);
        if ($registration['status'] !== 'aktiv') {
            throw new AppException('Ez a jelentkezés már le van mondva.');
        }
        if ($source === 'participant') {
            $block = participant_cancel_block($registration, $entity, $kind);
            if ($block !== null) {
                throw new AppException($block);
            }
        }
        $now = sql_now();
        $pdo->prepare('UPDATE ' . $tables['reg'] . ' SET status = \'lemondva\', cancelled_at = ?, cancellation_source = ?, updated_at = ? WHERE id = ?')
            ->execute([$now, $source === 'participant' ? 'participant' : 'admin', $now, $registrationId]);
        log_activity(
            'registration_cancelled',
            'Jelentkezés lemondva: ' . $registration['reference_code'] . ', ' . $registration['participant_count'] . ' hely felszabadult.',
            $actorId,
            $source === 'participant' ? null : 'admin',
            $kind === 'training' ? 'training_registration' : 'program_registration',
            $registrationId,
            $source !== 'participant'
        );
        return ['registration' => $registration, 'entity' => $entity];
    });
    dispatch_after_commit([
        static function () use ($packed, $kind): void {
            $registration = $packed['registration'];
            $entity = $packed['entity'];
            $when = $kind === 'training'
                ? format_date($entity['session_date']) . ' ' . format_time($entity['start_time'])
                : format_datetime($entity['starts_at'] ?? null);
            if (empty($registration['anonymized_at'])) {
                mail_registration_cancelled($registration, $entity['name'], $when);
            }
            $link = $kind === 'training' ? 'admin/jelentkezes.php?id=' . $registration['id'] : 'admin/program-jelentkezes.php?id=' . $registration['id'];
            notify_admins('registration_cancelled', 'Jelentkezés lemondva', $registration['reference_code'] . ' – ' . $entity['name'], $link);
            if ($kind === 'training' && !empty($entity['instructor_id'])) {
                notify_user((int) $entity['instructor_id'], 'participant_cancelled', 'Egy jelentkezést lemondtak', $entity['name'] . ' – ' . $registration['participant_count'] . ' fő', 'oktato/resztvevok.php?edzes=' . $entity['id']);
                mail_staff(user_email((int) $entity['instructor_id']), 'Jelentkezés lemondva', $entity['name'] . ' – ' . $registration['participant_count'] . ' hely felszabadult.', 'training_session', (int) $entity['id']);
            }
        },
    ]);
    return $packed;
}

function update_registration(string $kind, int $registrationId, array $input, int $actorId): void
{
    $contact = validate_registration_contact($input);
    db_transaction(function (PDO $pdo) use ($kind, $registrationId, $input, $actorId, $contact): void {
        $tables = registration_tables($kind);
        $statement = $pdo->prepare('SELECT * FROM ' . $tables['reg'] . ' WHERE id = ? FOR UPDATE');
        $statement->execute([$registrationId]);
        $registration = $statement->fetch();
        if (!$registration || $registration['status'] !== 'aktiv') {
            throw new AppException('Csak aktív jelentkezés szerkeszthető.');
        }
        $entityId = (int) $registration[$tables['fk']];
        $entity = $kind === 'training' ? lock_training_row($pdo, $entityId) : lock_program_row($pdo, $entityId);
        $entity = attach_age_groups_single($pdo, $entity, $kind);
        $participants = extract_participants($input, $entity);
        $count = count($participants);
        $used = active_registration_count($pdo, $kind, $entityId) - (int) $registration['participant_count'];
        if ($used + $count > (int) $entity['max_participants']) {
            throw new AppException('Nincs elég szabad hely a módosított létszámhoz.');
        }
        $now = sql_now();
        $pdo->prepare('UPDATE ' . $tables['reg'] . ' SET contact_name=?, email=?, phone=?, participant_count=?, comments=?, updated_at=? WHERE id=?')
            ->execute([$contact['contact_name'], $contact['email'], $contact['phone'], $count, $contact['comments'], $now, $registrationId]);
        $existingParts = $pdo->prepare('SELECT id FROM ' . $tables['parts'] . ' WHERE registration_id = ? ORDER BY id');
        $existingParts->execute([$registrationId]);
        $existingIds = array_map(static fn (array $row): int => (int) $row['id'], $existingParts->fetchAll());
        $updatePart = $pdo->prepare('UPDATE ' . $tables['parts'] . ' SET full_name=?, age_group_id=?, is_child=? WHERE id=?');
        $insertPart = $pdo->prepare('INSERT INTO ' . $tables['parts'] . ' (registration_id, full_name, age_group_id, is_child) VALUES (?, ?, ?, ?)');
        foreach ($participants as $index => $person) {
            if (isset($existingIds[$index])) {
                $updatePart->execute([$person['full_name'], $person['age_group_id'], $person['is_child'], $existingIds[$index]]);
            } else {
                $insertPart->execute([$registrationId, $person['full_name'], $person['age_group_id'], $person['is_child']]);
            }
        }
        if (count($existingIds) > $count) {
            $remove = array_slice($existingIds, $count);
            $deletePart = $pdo->prepare('DELETE FROM ' . $tables['parts'] . ' WHERE id = ?');
            foreach ($remove as $partId) {
                $deletePart->execute([$partId]);
            }
        }
        log_activity('registration_updated', 'Jelentkezés módosítva: ' . $registration['reference_code'], $actorId, 'admin', $kind === 'training' ? 'training_registration' : 'program_registration', $registrationId);
    });
}

function anonymize_registration(string $kind, int $registrationId, int $actorId): void
{
    db_transaction(function (PDO $pdo) use ($kind, $registrationId, $actorId): void {
        $tables = registration_tables($kind);
        $statement = $pdo->prepare('SELECT * FROM ' . $tables['reg'] . ' WHERE id = ? FOR UPDATE');
        $statement->execute([$registrationId]);
        $registration = $statement->fetch();
        if (!$registration) {
            throw new AppException('A jelentkezés nem található.');
        }
        $now = sql_now();
        $pdo->prepare('UPDATE ' . $tables['reg'] . ' SET contact_name=?, email=?, phone=?, comments=NULL, cancel_token_hash=NULL, anonymized_at=?, updated_at=? WHERE id=?')
            ->execute(['Törölt személy', 'torolt-' . $registrationId . '@anonimizalt.invalid', '', $now, $now, $registrationId]);
        $pdo->prepare('UPDATE ' . $tables['parts'] . ' SET full_name = ? WHERE registration_id = ?')->execute(['Törölt résztvevő', $registrationId]);
        log_activity('data_anonymized', 'Jelentkezés anonimizálva: ' . $registration['reference_code'], $actorId, 'admin', $kind === 'training' ? 'training_registration' : 'program_registration', $registrationId);
    });
}

function search_registrations(string $kind, array $filters, int $limit, int $offset): array
{
    $tables = registration_tables($kind);
    $entityTable = $kind === 'training' ? 'training_sessions' : 'promotional_programs';
    $where = [];
    $params = [];
    if (!empty($filters['q'])) {
        $where[] = '(r.contact_name LIKE ? ESCAPE \'\\\\\' OR r.email LIKE ? ESCAPE \'\\\\\' OR r.reference_code LIKE ? ESCAPE \'\\\\\')';
        $pattern = like_pattern($filters['q']);
        $params[] = $pattern;
        $params[] = $pattern;
        $params[] = $pattern;
    }
    if (!empty($filters['status']) && isset(registration_statuses()[$filters['status']])) {
        $where[] = 'r.status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['entity_id'])) {
        $where[] = 'r.' . $tables['fk'] . ' = ?';
        $params[] = (int) $filters['entity_id'];
    }
    if ($kind === 'training' && !empty($filters['date_from']) && valid_date($filters['date_from'])) {
        $where[] = 'e.session_date >= ?';
        $params[] = $filters['date_from'];
    }
    if ($kind === 'training' && !empty($filters['date_to']) && valid_date($filters['date_to'])) {
        $where[] = 'e.session_date <= ?';
        $params[] = $filters['date_to'];
    }
    $sql = 'FROM ' . $tables['reg'] . ' r JOIN ' . $entityTable . ' e ON e.id = r.' . $tables['fk'];
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $count = db()->prepare('SELECT COUNT(*) ' . $sql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $list = db()->prepare('SELECT r.*, e.name AS entity_name ' . ($kind === 'training' ? ', e.session_date, e.start_time' : ', e.starts_at') . ' ' . $sql . ' ORDER BY r.created_at DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset);
    $list->execute($params);
    return ['total' => $total, 'rows' => $list->fetchAll()];
}

function save_attendance(int $sessionId, array $statuses, int $actorId, ?int $instructorId = null): void
{
    db_transaction(function (PDO $pdo) use ($sessionId, $statuses, $actorId, $instructorId): void {
        $session = lock_training_row($pdo, $sessionId);
        if ($instructorId !== null && (int) ($session['instructor_id'] ?? 0) !== $instructorId) {
            throw new AppException('Ehhez az edzéshez nincs jogosultsága.');
        }
        $allowed = $pdo->prepare(
            'SELECT p.id FROM training_registration_participants p
             JOIN training_registrations r ON r.id = p.registration_id
             WHERE r.training_session_id = ? AND r.status = \'aktiv\''
        );
        $allowed->execute([$sessionId]);
        $valid = [];
        foreach ($allowed as $row) {
            $valid[(int) $row['id']] = true;
        }
        $write = $pdo->prepare(
            'INSERT INTO attendance_records (registration_participant_id, training_session_id, status, recorded_by, recorded_at)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), recorded_by = VALUES(recorded_by), recorded_at = VALUES(recorded_at)'
        );
        $now = sql_now();
        foreach ($statuses as $participantId => $status) {
            $participantId = (int) $participantId;
            if (!isset($valid[$participantId]) || !isset(attendance_statuses()[$status])) {
                continue;
            }
            $write->execute([$participantId, $sessionId, $status, $actorId, $now]);
        }
        log_activity('attendance_saved', 'Jelenlét rögzítve: ' . $session['name'], $actorId, $instructorId ? 'instructor' : 'admin', 'training_session', $sessionId);
    });
}

function session_participant_rows(int $sessionId, bool $includeEmail): array
{
    $sql = 'SELECT r.id AS registration_id, r.reference_code, r.contact_name, r.phone, r.comments, r.status AS registration_status, r.participant_count,
            p.id AS participant_id, p.full_name, p.is_child, a.name AS age_group_name, att.status AS attendance_status'
        . ($includeEmail ? ', r.email' : '')
        . ' FROM training_registrations r
            JOIN training_registration_participants p ON p.registration_id = r.id
            LEFT JOIN age_groups a ON a.id = p.age_group_id
            LEFT JOIN attendance_records att ON att.registration_participant_id = p.id
            WHERE r.training_session_id = ? AND r.status = \'aktiv\'
            ORDER BY r.id, p.id';
    $statement = db()->prepare($sql);
    $statement->execute([$sessionId]);
    return $statement->fetchAll();
}

function export_registration_rows(string $kind, array $filters): array
{
    $tables = registration_tables($kind);
    $entityTable = $kind === 'training' ? 'training_sessions' : 'promotional_programs';
    $where = [];
    $params = [];
    if (!empty($filters['entity_id'])) {
        $where[] = 'r.' . $tables['fk'] . ' = ?';
        $params[] = (int) $filters['entity_id'];
    }
    if (!empty($filters['status']) && isset(registration_statuses()[$filters['status']])) {
        $where[] = 'r.status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(r.contact_name LIKE ? ESCAPE \'\\\\\' OR r.email LIKE ? ESCAPE \'\\\\\' OR r.reference_code LIKE ? ESCAPE \'\\\\\')';
        $pattern = like_pattern($filters['q']);
        array_push($params, $pattern, $pattern, $pattern);
    }
    $attendance = $kind === 'training'
        ? "(SELECT GROUP_CONCAT(CONCAT(p.full_name, ': ', IF(att.status = 'jelen', 'Jelen volt', IF(att.status = 'hianyzott', 'Nem jelent meg', ''))) SEPARATOR ' | ')
            FROM training_registration_participants p
            LEFT JOIN attendance_records att ON att.registration_participant_id = p.id
            WHERE p.registration_id = r.id)"
        : "''";
    $names = '(SELECT GROUP_CONCAT(p.full_name SEPARATOR \' | \') FROM ' . $tables['parts'] . ' p WHERE p.registration_id = r.id)';
    $ages = '(SELECT GROUP_CONCAT(IFNULL(a.name, \'\') SEPARATOR \' | \') FROM ' . $tables['parts'] . ' p LEFT JOIN age_groups a ON a.id = p.age_group_id WHERE p.registration_id = r.id)';
    $when = $kind === 'training' ? "CONCAT(e.session_date, ' ', e.start_time)" : 'e.starts_at';
    $sql = 'SELECT r.reference_code, r.contact_name, r.email, r.phone, r.participant_count, ' . $names . ' AS participant_names, ' . $ages . ' AS age_groups, e.name AS entity_name, ' . $when . ' AS event_when, r.status, ' . $attendance . ' AS attendance_status, r.created_at
            FROM ' . $tables['reg'] . ' r JOIN ' . $entityTable . ' e ON e.id = r.' . $tables['fk'];
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY r.created_at ASC';
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function anonymize_expired_personal_data(int $actorId): int
{
    $months = max(1, (int) setting('data_retention_months', '24'));
    $cutoff = (clone now_local())->modify('-' . $months . ' months')->format('Y-m-d H:i:s');
    $count = 0;
    $trainings = db()->prepare(
        "SELECT r.id FROM training_registrations r
         JOIN training_sessions t ON t.id = r.training_session_id
         WHERE r.anonymized_at IS NULL AND t.session_date < ? AND r.created_at < ?"
    );
    $pastDate = (clone now_local())->modify('-' . $months . ' months')->format('Y-m-d');
    $trainings->execute([$pastDate, $cutoff]);
    foreach ($trainings as $row) {
        anonymize_registration('training', (int) $row['id'], $actorId);
        $count++;
    }
    $programs = db()->prepare(
        "SELECT r.id FROM program_registrations r
         JOIN promotional_programs p ON p.id = r.program_id
         WHERE r.anonymized_at IS NULL AND r.created_at < ? AND (p.starts_at IS NULL OR p.starts_at < ?)"
    );
    $programs->execute([$cutoff, $cutoff]);
    foreach ($programs as $row) {
        anonymize_registration('program', (int) $row['id'], $actorId);
        $count++;
    }
    db()->prepare("UPDATE email_logs SET recipient = 'anonimizalt' WHERE created_at < ? AND recipient <> 'anonimizalt'")->execute([$cutoff]);
    db()->prepare('DELETE FROM contact_messages WHERE created_at < ?')->execute([$cutoff]);
    log_activity('data_anonymized', 'Lejárt személyes adatok anonimizálása lefutott. Érintett jelentkezések: ' . $count, $actorId, 'admin', 'settings', null);
    return $count;
}
