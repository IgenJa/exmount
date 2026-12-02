<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function lock_training_row(PDO $pdo, int $id): array
{
    $statement = $pdo->prepare('SELECT * FROM training_sessions WHERE id = ? FOR UPDATE');
    $statement->execute([$id]);
    $row = $statement->fetch();
    if (!$row) {
        throw new AppException('Az edzés nem található.');
    }
    return $row;
}

function active_registration_count(PDO $pdo, string $kind, int $entityId): int
{
    $tables = registration_tables($kind);
    $sql = 'SELECT COALESCE(SUM(participant_count), 0) FROM ' . $tables['reg'] . ' WHERE ' . $tables['fk'] . ' = ? AND status = ?';
    $statement = $pdo->prepare($sql);
    $statement->execute([$entityId, 'aktiv']);
    return (int) $statement->fetchColumn();
}

function session_bounds(array $session): array
{
    $start = substr($session['session_date'], 0, 10) . ' ' . normalize_time(substr((string) $session['start_time'], 0, 8));
    $end = substr($session['session_date'], 0, 10) . ' ' . normalize_time(substr((string) $session['end_time'], 0, 8));
    return [$start, $end];
}

function session_has_started(array $session): bool
{
    [$start] = session_bounds($session);
    return sql_now() >= $start;
}

function session_has_ended(array $session): bool
{
    [, $end] = session_bounds($session);
    return sql_now() >= $end;
}

function assert_no_schedule_conflict(PDO $pdo, int $instructorId, string $date, string $start, string $end, ?int $excludeId): void
{
    $sql = 'SELECT id, name, start_time, end_time FROM training_sessions
            WHERE instructor_id = ? AND session_date = ? AND status <> ? AND start_time < ? AND end_time > ?';
    $params = [$instructorId, $date, 'lemondva', $end, $start];
    if ($excludeId) {
        $sql .= ' AND id <> ?';
        $params[] = $excludeId;
    }
    $sql .= ' FOR UPDATE';
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $conflict = $statement->fetch();
    if ($conflict) {
        throw new AppException(
            'Az oktatónak ebben az időpontban már van másik edzése: '
            . $conflict['name'] . ' (' . format_time($conflict['start_time']) . '–' . format_time($conflict['end_time']) . ').'
        );
    }
}

function attach_age_groups(array $rows, string $kind = 'training'): array
{
    if ($rows === []) {
        return [];
    }
    $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    if ($kind === 'training') {
        $sql = 'SELECT g.training_session_id AS owner_id, a.id, a.name
                FROM training_session_age_groups g
                JOIN age_groups a ON a.id = g.age_group_id
                WHERE g.training_session_id IN (' . $placeholders . ')
                ORDER BY a.sort_order';
    } else {
        $sql = 'SELECT g.program_id AS owner_id, a.id, a.name
                FROM program_age_groups g
                JOIN age_groups a ON a.id = g.age_group_id
                WHERE g.program_id IN (' . $placeholders . ')
                ORDER BY a.sort_order';
    }
    $statement = db()->prepare($sql);
    $statement->execute($ids);
    $grouped = [];
    foreach ($statement as $row) {
        $grouped[(int) $row['owner_id']][] = ['id' => (int) $row['id'], 'name' => $row['name']];
    }
    foreach ($rows as &$row) {
        $row['age_groups'] = $grouped[(int) $row['id']] ?? [];
        $row['registered_count'] = (int) ($row['registered_count'] ?? 0);
        $row['remaining_places'] = max(0, (int) $row['max_participants'] - $row['registered_count']);
    }
    unset($row);
    return $rows;
}

function training_select_sql(): string
{
    return 'SELECT t.*, u.full_name AS instructor_name,
            (SELECT COALESCE(SUM(r.participant_count), 0) FROM training_registrations r WHERE r.training_session_id = t.id AND r.status = \'aktiv\') AS registered_count
            FROM training_sessions t
            LEFT JOIN users u ON u.id = t.instructor_id';
}

function fetch_training(int $id, bool $internal = false): ?array
{
    $statement = db()->prepare(training_select_sql() . ' WHERE t.id = ?');
    $statement->execute([$id]);
    $row = $statement->fetch();
    if (!$row) {
        return null;
    }
    $rows = attach_age_groups([$row]);
    $row = $rows[0];
    if (!$internal) {
        unset($row['internal_notes']);
        if ((int) $row['show_instructor_publicly'] !== 1) {
            $row['instructor_name'] = null;
        }
    }
    return $row;
}

function query_trainings(array $filters, string $scope): array
{
    $where = [];
    $params = [];
    if ($scope === 'public') {
        $where[] = 't.is_public = 1';
        $where[] = "t.status <> 'piszkozat'";
    } elseif ($scope === 'claimable') {
        $where[] = 't.instructor_id IS NULL';
        $where[] = "t.status = 'meghirdetve'";
        $where[] = '(t.session_date > ? OR (t.session_date = ? AND t.start_time > ?))';
        $today = now_local()->format('Y-m-d');
        $time = now_local()->format('H:i:s');
        $params[] = $today;
        $params[] = $today;
        $params[] = $time;
    } elseif ($scope === 'instructor') {
        $where[] = 't.instructor_id = ?';
        $params[] = (int) ($filters['instructor_id'] ?? 0);
    }
    if (!empty($filters['date_from']) && valid_date($filters['date_from'])) {
        $where[] = 't.session_date >= ?';
        $params[] = $filters['date_from'];
    }
    if (!empty($filters['date_to']) && valid_date($filters['date_to'])) {
        $where[] = 't.session_date <= ?';
        $params[] = $filters['date_to'];
    }
    if ($scope !== 'instructor' && !empty($filters['instructor_id'])) {
        $where[] = 't.instructor_id = ?';
        $params[] = (int) $filters['instructor_id'];
    }
    if (!empty($filters['skill_level']) && isset(skill_levels()[$filters['skill_level']])) {
        $where[] = 't.skill_level = ?';
        $params[] = $filters['skill_level'];
    }
    if (!empty($filters['audience']) && isset(audiences()[$filters['audience']])) {
        $where[] = 't.target_audience = ?';
        $params[] = $filters['audience'];
    }
    if (!empty($filters['status']) && isset(training_statuses()[$filters['status']])) {
        $where[] = 't.status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['q'])) {
        $where[] = 't.name LIKE ? ESCAPE \'\\\\\'';
        $params[] = like_pattern($filters['q']);
    }
    if (!empty($filters['unassigned'])) {
        $where[] = 't.instructor_id IS NULL';
        $where[] = "t.status IN ('meghirdetve', 'oktatohoz_rendelve')";
    }
    if (!empty($filters['homepage'])) {
        $where[] = 't.show_on_homepage = 1';
        $where[] = 't.is_public = 1';
        $where[] = "t.status IN ('meghirdetve', 'oktatohoz_rendelve')";
    }
    $sql = training_select_sql();
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    if (!empty($filters['age_group_id'])) {
        $sql .= ($where === [] ? ' WHERE ' : ' AND ')
            . 'EXISTS (SELECT 1 FROM training_session_age_groups g WHERE g.training_session_id = t.id AND g.age_group_id = ?)';
        $params[] = (int) $filters['age_group_id'];
    }
    $sql .= ' ORDER BY t.session_date ASC, t.start_time ASC, t.id ASC';
    $statement = db()->prepare($sql);
    $statement->execute($params);
    $rows = attach_age_groups($statement->fetchAll());
    if (!empty($filters['available_only'])) {
        $rows = array_values(array_filter($rows, static function (array $row): bool {
            return availability_state($row, 'training') === 'open' || availability_state($row, 'training') === 'few';
        }));
    }
    if ($scope === 'public') {
        foreach ($rows as &$row) {
            unset($row['internal_notes']);
            if ((int) $row['show_instructor_publicly'] !== 1) {
                $row['instructor_name'] = null;
            }
        }
        unset($row);
    }
    return $rows;
}

function homepage_trainings(): array
{
    return query_trainings([
        'homepage' => 1,
        'date_from' => now_local()->format('Y-m-d'),
    ], 'public');
}

function validate_training_input(array $input, ?int $id): array
{
    $errors = [];
    $name = trim((string) ($input['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 200) {
        $errors[] = 'Az edzés neve kötelező, és legfeljebb 200 karakter lehet.';
    }
    $date = (string) ($input['session_date'] ?? '');
    $start = (string) ($input['start_time'] ?? '');
    $end = (string) ($input['end_time'] ?? '');
    if (!valid_date($date)) {
        $errors[] = 'A dátum érvénytelen.';
    }
    if (!valid_time($start) || !valid_time($end)) {
        $errors[] = 'Az időpont érvénytelen.';
    }
    $startSql = valid_time($start) ? normalize_time($start) : '';
    $endSql = valid_time($end) ? normalize_time($end) : '';
    if ($startSql !== '' && $endSql !== '' && $endSql <= $startSql) {
        $errors[] = 'A befejezésnek későbbinek kell lennie, mint a kezdés.';
    }
    $skill = (string) ($input['skill_level'] ?? '');
    $audience = (string) ($input['target_audience'] ?? '');
    $status = (string) ($input['status'] ?? 'piszkozat');
    if (!isset(skill_levels()[$skill])) {
        $errors[] = 'A tudásszint érvénytelen.';
    }
    if (!isset(audiences()[$audience])) {
        $errors[] = 'A korosztály érvénytelen.';
    }
    if (!isset(training_statuses()[$status])) {
        $errors[] = 'Az állapot érvénytelen.';
    }
    $max = (int) ($input['max_participants'] ?? 0);
    if ($max < 1 || $max > 500) {
        $errors[] = 'A maximális létszám 1 és 500 között lehet.';
    }
    $ageIds = $input['age_group_ids'] ?? [];
    if (!is_array($ageIds)) {
        $ageIds = [];
    }
    $ageIds = array_values(array_unique(array_map('intval', $ageIds)));
    $known = age_group_map();
    $ageIds = array_values(array_filter($ageIds, static fn (int $ageId): bool => isset($known[$ageId])));
    if ($audience === 'gyerek' && $ageIds === []) {
        $errors[] = 'Gyerekedzésnél legalább egy életkori csoportot ki kell választani.';
    }
    if ($audience === 'felnott') {
        $ageIds = [];
    }
    $feeRaw = trim((string) ($input['fee_amount'] ?? ''));
    $fee = null;
    if ($feeRaw !== '') {
        $feeNormalized = str_replace([' ', ','], ['', '.'], $feeRaw);
        if (!is_numeric($feeNormalized) || (float) $feeNormalized < 0) {
            $errors[] = 'A részvételi díj érvénytelen.';
        } else {
            $fee = number_format((float) $feeNormalized, 2, '.', '');
        }
    }
    $registrationDeadline = parse_local_datetime((string) ($input['registration_deadline'] ?? ''));
    $cancellationDeadline = parse_local_datetime((string) ($input['cancellation_deadline'] ?? ''));
    if (trim((string) ($input['registration_deadline'] ?? '')) !== '' && $registrationDeadline === null) {
        $errors[] = 'A jelentkezési határidő érvénytelen.';
    }
    if (trim((string) ($input['cancellation_deadline'] ?? '')) !== '' && $cancellationDeadline === null) {
        $errors[] = 'A lemondási határidő érvénytelen.';
    }
    if ($startSql !== '' && valid_date($date)) {
        $startAt = $date . ' ' . $startSql;
        if ($registrationDeadline !== null && $registrationDeadline > $startAt) {
            $errors[] = 'A jelentkezési határidő nem lehet későbbi, mint az edzés kezdete.';
        }
        if ($cancellationDeadline !== null && $cancellationDeadline > $startAt) {
            $errors[] = 'A lemondási határidő nem lehet későbbi, mint az edzés kezdete.';
        }
    }
    $instructorId = (int) ($input['instructor_id'] ?? 0);
    if ($instructorId > 0) {
        $statement = db()->prepare("SELECT id, is_active, role FROM users WHERE id = ? AND role = 'instructor'");
        $statement->execute([$instructorId]);
        $instructor = $statement->fetch();
        if (!$instructor) {
            $errors[] = 'A kiválasztott oktató nem található.';
        } elseif ((int) $instructor['is_active'] !== 1) {
            $currentInstructor = 0;
            if ($id) {
                $current = db()->prepare('SELECT instructor_id FROM training_sessions WHERE id = ?');
                $current->execute([$id]);
                $currentInstructor = (int) $current->fetchColumn();
            }
            if ($currentInstructor !== $instructorId) {
                $errors[] = 'Inaktív oktató nem rendelhető új edzéshez.';
            }
        }
    } else {
        $instructorId = 0;
    }
    if ($errors !== []) {
        throw new AppException(implode(' ', $errors));
    }
    $resolvedStatus = $status;
    if (!in_array($status, ['piszkozat', 'teljesitve', 'lemondva'], true)) {
        $resolvedStatus = $instructorId > 0 ? 'oktatohoz_rendelve' : 'meghirdetve';
    }
    return [
        'name' => $name,
        'description' => trim((string) ($input['description'] ?? '')),
        'session_date' => $date,
        'start_time' => $startSql,
        'end_time' => $endSql,
        'instructor_id' => $instructorId > 0 ? $instructorId : null,
        'skill_level' => $skill,
        'target_audience' => $audience,
        'age_group_ids' => $ageIds,
        'max_participants' => $max,
        'fee_amount' => $fee,
        'location' => trim((string) ($input['location'] ?? '')),
        'registration_deadline' => $registrationDeadline,
        'cancellation_deadline' => $cancellationDeadline,
        'registration_enabled' => !empty($input['registration_enabled']) ? 1 : 0,
        'is_public' => !empty($input['is_public']) ? 1 : 0,
        'show_on_homepage' => !empty($input['show_on_homepage']) ? 1 : 0,
        'show_instructor_publicly' => !empty($input['show_instructor_publicly']) ? 1 : 0,
        'internal_notes' => trim((string) ($input['internal_notes'] ?? '')),
        'status' => $resolvedStatus,
    ];
}

function save_training(?int $id, array $input, int $actorId): int
{
    $data = validate_training_input($input, $id);
    $result = db_transaction(function (PDO $pdo) use ($id, $data, $actorId): array {
        if ($data['instructor_id']) {
            db_lock_user($pdo, (int) $data['instructor_id']);
        }
        $existing = null;
        if ($id) {
            $existing = lock_training_row($pdo, $id);
            $used = active_registration_count($pdo, 'training', $id);
            if ($data['max_participants'] < $used) {
                throw new AppException('A maximális létszám nem lehet kisebb az aktív jelentkezők számánál (' . $used . '). Előbb rendezze a jelentkezéseket.');
            }
        }
        if ($data['instructor_id'] && $data['status'] !== 'lemondva') {
            assert_no_schedule_conflict($pdo, (int) $data['instructor_id'], $data['session_date'], $data['start_time'], $data['end_time'], $id);
        }
        if ($data['status'] === 'lemondva') {
            $data['registration_enabled'] = 0;
        }
        $now = sql_now();
        $params = [
            $data['name'], $data['description'], $data['session_date'], $data['start_time'], $data['end_time'],
            $data['instructor_id'], $data['skill_level'], $data['target_audience'], $data['max_participants'],
            $data['fee_amount'], $data['location'] !== '' ? $data['location'] : null,
            $data['registration_deadline'], $data['cancellation_deadline'], $data['registration_enabled'],
            $data['is_public'], $data['show_on_homepage'], $data['show_instructor_publicly'],
            $data['internal_notes'] !== '' ? $data['internal_notes'] : null, $data['status'], $now,
        ];
        if ($id) {
            $params[] = $id;
            $sql = 'UPDATE training_sessions SET name=?, description=?, session_date=?, start_time=?, end_time=?, instructor_id=?, skill_level=?, target_audience=?, max_participants=?, fee_amount=?, location=?, registration_deadline=?, cancellation_deadline=?, registration_enabled=?, is_public=?, show_on_homepage=?, show_instructor_publicly=?, internal_notes=?, status=?, updated_at=? WHERE id=?';
            $pdo->prepare($sql)->execute($params);
            $pdo->prepare('DELETE FROM training_session_age_groups WHERE training_session_id = ?')->execute([$id]);
            $savedId = $id;
            $action = 'training_updated';
            $description = 'Edzés módosítva: ' . $data['name'];
        } else {
            array_splice($params, count($params) - 1, 0, [$actorId, $now]);
            $sql = 'INSERT INTO training_sessions (name, description, session_date, start_time, end_time, instructor_id, skill_level, target_audience, max_participants, fee_amount, location, registration_deadline, cancellation_deadline, registration_enabled, is_public, show_on_homepage, show_instructor_publicly, internal_notes, status, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
            $pdo->prepare($sql)->execute($params);
            $savedId = (int) $pdo->lastInsertId();
            $action = 'training_created';
            $description = 'Edzés létrehozva: ' . $data['name'];
        }
        $link = $pdo->prepare('INSERT INTO training_session_age_groups (training_session_id, age_group_id) VALUES (?, ?)');
        foreach ($data['age_group_ids'] as $ageId) {
            $link->execute([$savedId, $ageId]);
        }
        log_activity($action, $description, $actorId, 'admin', 'training_session', $savedId);
        $oldInstructor = $existing ? (int) ($existing['instructor_id'] ?? 0) : 0;
        $newInstructor = (int) ($data['instructor_id'] ?? 0);
        if ($oldInstructor !== $newInstructor) {
            if ($newInstructor > 0) {
                log_activity('instructor_assigned', 'Oktató hozzárendelve az edzéshez: ' . $data['name'], $actorId, 'admin', 'training_session', $savedId);
            }
            if ($oldInstructor > 0) {
                log_activity('instructor_unassigned', 'Oktató leválasztva az edzésről: ' . $data['name'], $actorId, 'admin', 'training_session', $savedId);
            }
        }
        return [
            'id' => $savedId,
            'existing' => $existing,
            'data' => $data,
            'old_instructor' => $oldInstructor,
            'new_instructor' => $newInstructor,
        ];
    });
    training_after_save($result);
    return (int) $result['id'];
}

function training_after_save(array $result): void
{
    $id = (int) $result['id'];
    $data = $result['data'];
    $existing = $result['existing'];
    $jobs = [];
    $link = 'admin/edzes.php?id=' . $id;
    $instructorLink = 'oktato/edzes.php?id=' . $id;
    if ((int) $result['new_instructor'] > 0 && (int) $result['new_instructor'] !== (int) $result['old_instructor']) {
        $jobs[] = static function () use ($result, $data, $instructorLink): void {
            notify_user((int) $result['new_instructor'], 'training_assigned', 'Új edzést rendeltek Önhöz', $data['name'] . ' – ' . format_date($data['session_date']) . ' ' . format_time($data['start_time']), $instructorLink);
            $email = user_email((int) $result['new_instructor']);
            mail_staff($email, 'Új edzés hozzárendelése', "Önhöz rendelték ezt az edzést:\n" . $data['name'] . "\n" . format_date($data['session_date']) . ' ' . format_time($data['start_time']), 'training_session', (int) $result['id']);
        };
    }
    if ((int) $result['old_instructor'] > 0 && (int) $result['old_instructor'] !== (int) $result['new_instructor']) {
        $jobs[] = static function () use ($result, $data): void {
            notify_user((int) $result['old_instructor'], 'training_unassigned', 'Leválasztották egy edzésről', $data['name'], 'oktato/edzeseim.php');
            mail_staff(user_email((int) $result['old_instructor']), 'Edzés leválasztása', 'Már nem Ön tartja ezt az edzést: ' . $data['name'], 'training_session', (int) $result['id']);
        };
    } elseif ($existing && (int) $result['new_instructor'] > 0 && training_public_fields_changed($existing, $data)) {
        $jobs[] = static function () use ($result, $data, $instructorLink): void {
            notify_user((int) $result['new_instructor'], 'training_updated', 'Egy edzésének adata megváltozott', $data['name'], $instructorLink);
            mail_staff(user_email((int) $result['new_instructor']), 'Edzés adatainak változása', 'Módosult egy Önhöz rendelt edzés: ' . $data['name'], 'training_session', (int) $result['id']);
        };
    }
    if ($existing && training_public_fields_changed($existing, $data)) {
        $jobs[] = static function () use ($id): void {
            $session = fetch_training($id, true);
            if (!$session) {
                return;
            }
            foreach (active_training_contacts($id) as $registration) {
                mail_session_changed($registration, $session);
            }
        };
    }
    $urgent = $data['instructor_id'] === null && $id;
    if ($urgent) {
        $jobs[] = static function () use ($id, $data, $link): void {
            $count = active_registration_count(db(), 'training', $id);
            if ($count > 0 && $data['status'] !== 'lemondva' && $data['status'] !== 'teljesitve' && $data['status'] !== 'piszkozat') {
                notify_admins('training_unassigned_with_registrations', 'Jelentkezők vannak oktató nélkül', $data['name'] . ' – ' . $count . ' fő', $link);
            }
        };
    }
    dispatch_after_commit($jobs);
}

function training_public_fields_changed(array $existing, array $data): bool
{
    $fields = ['name', 'session_date', 'start_time', 'end_time', 'location', 'fee_amount'];
    foreach ($fields as $field) {
        $left = $existing[$field] ?? null;
        $right = $data[$field] ?? null;
        if ($field === 'start_time' || $field === 'end_time') {
            $left = $left !== null ? normalize_time(substr((string) $left, 0, 8)) : null;
            $right = $right !== null ? normalize_time(substr((string) $right, 0, 8)) : null;
        }
        if ($field === 'fee_amount') {
            $left = $left === null || $left === '' ? null : number_format((float) $left, 2, '.', '');
            $right = $right === null || $right === '' ? null : number_format((float) $right, 2, '.', '');
        }
        if ((string) $left !== (string) $right) {
            return true;
        }
    }
    return false;
}

function active_training_contacts(int $sessionId): array
{
    $statement = db()->prepare("SELECT * FROM training_registrations WHERE training_session_id = ? AND status = 'aktiv' AND anonymized_at IS NULL");
    $statement->execute([$sessionId]);
    return $statement->fetchAll();
}

function user_email(int $userId): string
{
    $statement = db()->prepare('SELECT email FROM users WHERE id = ?');
    $statement->execute([$userId]);
    return (string) $statement->fetchColumn();
}

function duplicate_training(int $id, array $input, int $actorId): int
{
    $source = fetch_training($id, true);
    if (!$source) {
        throw new AppException('A másolandó edzés nem található.');
    }
    $payload = [
        'name' => $source['name'],
        'description' => $source['description'],
        'session_date' => $input['session_date'] ?? '',
        'start_time' => $input['start_time'] ?? '',
        'end_time' => $input['end_time'] ?? '',
        'instructor_id' => $input['instructor_id'] ?? '',
        'skill_level' => $source['skill_level'],
        'target_audience' => $source['target_audience'],
        'age_group_ids' => array_map(static fn (array $group): int => (int) $group['id'], $source['age_groups']),
        'max_participants' => $source['max_participants'],
        'fee_amount' => $source['fee_amount'],
        'location' => $source['location'],
        'registration_deadline' => '',
        'cancellation_deadline' => '',
        'registration_enabled' => (int) $source['registration_enabled'],
        'is_public' => (int) $source['is_public'],
        'show_on_homepage' => 0,
        'show_instructor_publicly' => (int) $source['show_instructor_publicly'],
        'internal_notes' => $source['internal_notes'],
        'status' => 'meghirdetve',
    ];
    $newId = save_training(null, $payload, $actorId);
    log_activity('training_duplicated', 'Edzés másolva: ' . $source['name'], $actorId, 'admin', 'training_session', $newId);
    return $newId;
}

function cancel_training(int $id, string $reason, int $actorId): void
{
    $reason = trim($reason);
    $packed = db_transaction(function (PDO $pdo) use ($id, $reason, $actorId): array {
        $session = lock_training_row($pdo, $id);
        if ($session['status'] === 'lemondva') {
            throw new AppException('Az edzés már le van mondva.');
        }
        $pdo->prepare("UPDATE training_sessions SET status = 'lemondva', registration_enabled = 0, cancellation_reason = ?, updated_at = ? WHERE id = ?")
            ->execute([$reason !== '' ? $reason : null, sql_now(), $id]);
        log_activity('training_cancelled', 'Edzés lemondva: ' . $session['name'], $actorId, 'admin', 'training_session', $id);
        $regs = $pdo->prepare("SELECT * FROM training_registrations WHERE training_session_id = ? AND status = 'aktiv' AND anonymized_at IS NULL");
        $regs->execute([$id]);
        return ['session' => $session, 'registrations' => $regs->fetchAll(), 'reason' => $reason];
    });
    $session = $packed['session'];
    $session['cancellation_reason'] = $packed['reason'];
    $session['status'] = 'lemondva';
    dispatch_after_commit([
        static function () use ($packed, $session, $id): void {
            foreach ($packed['registrations'] as $registration) {
                mail_session_cancelled($registration, $session);
            }
            if (!empty($session['instructor_id'])) {
                notify_user((int) $session['instructor_id'], 'training_cancelled', 'Egy edzését lemondták', $session['name'], 'oktato/edzeseim.php');
                mail_staff(user_email((int) $session['instructor_id']), 'Edzés lemondva', 'Lemondták ezt az edzést: ' . $session['name'], 'training_session', $id);
            }
            notify_admins('training_cancelled', 'Edzés lemondva', $session['name'], 'admin/edzes.php?id=' . $id);
        },
    ]);
}

function complete_training(int $id, int $actorId): void
{
    db_transaction(function (PDO $pdo) use ($id, $actorId): void {
        $session = lock_training_row($pdo, $id);
        if ($session['status'] === 'lemondva') {
            throw new AppException('Lemondott edzés nem jelölhető teljesítettnek.');
        }
        $pdo->prepare("UPDATE training_sessions SET status = 'teljesitve', registration_enabled = 0, updated_at = ? WHERE id = ?")->execute([sql_now(), $id]);
        log_activity('training_completed', 'Edzés teljesítettnek jelölve: ' . $session['name'], $actorId, 'admin', 'training_session', $id);
    });
}

function delete_draft_training(int $id, int $actorId): void
{
    db_transaction(function (PDO $pdo) use ($id, $actorId): void {
        $session = lock_training_row($pdo, $id);
        if ($session['status'] !== 'piszkozat') {
            throw new AppException('Csak piszkozat törölhető.');
        }
        $any = $pdo->prepare('SELECT COUNT(*) FROM training_registrations WHERE training_session_id = ?');
        $any->execute([$id]);
        if ((int) $any->fetchColumn() > 0) {
            throw new AppException('Jelentkezéssel rendelkező edzés nem törölhető.');
        }
        $pdo->prepare('DELETE FROM training_sessions WHERE id = ?')->execute([$id]);
        log_activity('training_updated', 'Piszkozat törölve: ' . $session['name'], $actorId, 'admin', 'training_session', $id);
    });
}

function claim_training(int $sessionId, int $instructorId): void
{
    $session = db_transaction(function (PDO $pdo) use ($sessionId, $instructorId): array {
        db_lock_user($pdo, $instructorId);
        $row = lock_training_row($pdo, $sessionId);
        if ($row['instructor_id'] !== null) {
            throw new AppException('Ezt az edzést már felvette egy másik oktató.');
        }
        if ($row['status'] !== 'meghirdetve') {
            throw new AppException('Ez az edzés nem vehető fel.');
        }
        if (session_has_started($row)) {
            throw new AppException('A már elkezdett edzés nem vehető fel.');
        }
        assert_no_schedule_conflict($pdo, $instructorId, $row['session_date'], $row['start_time'], $row['end_time'], $sessionId);
        $update = $pdo->prepare("UPDATE training_sessions SET instructor_id = ?, status = 'oktatohoz_rendelve', updated_at = ? WHERE id = ? AND instructor_id IS NULL");
        $update->execute([$instructorId, sql_now(), $sessionId]);
        if ($update->rowCount() !== 1) {
            throw new AppException('Ezt az edzést már felvette egy másik oktató.');
        }
        log_activity('training_claimed', 'Oktató felvette az edzést: ' . $row['name'], $instructorId, 'instructor', 'training_session', $sessionId);
        return $row;
    });
    dispatch_after_commit([
        static function () use ($session, $sessionId, $instructorId): void {
            $name = user_name($instructorId);
            notify_admins('training_claimed', 'Oktató edzést vett fel', $name . ' felvette: ' . $session['name'], 'admin/edzes.php?id=' . $sessionId);
            $admin = admin_email_address();
            if ($admin !== '') {
                mail_staff($admin, 'Oktató edzést vett fel', $name . ' felvette ezt az edzést: ' . $session['name'], 'training_session', $sessionId);
            }
        },
    ]);
}

function release_training(int $sessionId, int $instructorId, bool $adminOverride = false): void
{
    $packed = db_transaction(function (PDO $pdo) use ($sessionId, $instructorId, $adminOverride): array {
        $preview = $pdo->prepare('SELECT instructor_id FROM training_sessions WHERE id = ?');
        $preview->execute([$sessionId]);
        $previewRow = $preview->fetch();
        if (!$previewRow) {
            throw new AppException('Az edzés nem található.');
        }
        $assigned = (int) ($previewRow['instructor_id'] ?? 0);
        if ($assigned > 0) {
            db_lock_user($pdo, $assigned);
        }
        $row = lock_training_row($pdo, $sessionId);
        if ((int) ($row['instructor_id'] ?? 0) !== $instructorId) {
            throw new AppException('Ez az edzés nincs Önhöz rendelve.');
        }
        if (in_array($row['status'], ['teljesitve', 'lemondva'], true) || session_has_started($row)) {
            throw new AppException('A lezárt, lemondott vagy már elkezdett edzés nem adható le.');
        }
        if (!$adminOverride) {
            $hours = (int) setting('instructor_release_hours', '24');
            $start = new DateTime(session_bounds($row)[0], app_timezone());
            $limit = (clone $start)->modify('-' . $hours . ' hours');
            if (now_local() > $limit) {
                throw new AppException('Az edzés leadási határideje lejárt. Az edzés kezdete előtt ' . $hours . ' órával már nem adható le. Forduljon az adminisztrátorhoz.');
            }
        }
        $count = active_registration_count($pdo, 'training', $sessionId);
        $pdo->prepare("UPDATE training_sessions SET instructor_id = NULL, status = 'meghirdetve', updated_at = ? WHERE id = ?")
            ->execute([sql_now(), $sessionId]);
        $action = $adminOverride ? 'instructor_unassigned' : 'training_released';
        $role = $adminOverride ? 'admin' : 'instructor';
        $text = $adminOverride ? 'Adminisztrátor leválasztotta az oktatót: ' : 'Oktató leadta az edzést: ';
        log_activity($action, $text . $row['name'], $adminOverride ? null : $instructorId, $role, 'training_session', $sessionId);
        return ['session' => $row, 'count' => $count];
    });
    dispatch_after_commit([
        static function () use ($packed, $sessionId, $instructorId): void {
            $session = $packed['session'];
            notify_admins('training_released', 'Oktató leadott egy edzést', $session['name'], 'admin/edzes.php?id=' . $sessionId);
            if ($packed['count'] > 0) {
                notify_admins('training_unassigned_with_registrations', 'Jelentkezők maradtak oktató nélkül', $session['name'] . ' – ' . $packed['count'] . ' fő', 'admin/edzes.php?id=' . $sessionId);
            }
            $admin = admin_email_address();
            if ($admin !== '') {
                mail_staff($admin, 'Edzés leadása', user_name($instructorId) . ' leadta: ' . $session['name'], 'training_session', $sessionId);
            }
        },
    ]);
}

function user_name(int $userId): string
{
    $statement = db()->prepare('SELECT full_name FROM users WHERE id = ?');
    $statement->execute([$userId]);
    return (string) $statement->fetchColumn();
}

function instructor_choices(?int $includeId = null): array
{
    $sql = "SELECT id, full_name, is_active FROM users WHERE role = 'instructor' AND (is_active = 1";
    $params = [];
    if ($includeId) {
        $sql .= ' OR id = ?';
        $params[] = $includeId;
    }
    $sql .= ') ORDER BY full_name';
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function release_allowed(array $session, bool $admin = false): bool
{
    if (empty($session['instructor_id'])) {
        return false;
    }
    if (in_array($session['status'], ['teljesitve', 'lemondva'], true) || session_has_started($session)) {
        return false;
    }
    if ($admin) {
        return true;
    }
    $hours = (int) setting('instructor_release_hours', '24');
    $start = new DateTime(session_bounds($session)[0], app_timezone());
    $limit = (clone $start)->modify('-' . $hours . ' hours');
    return now_local() <= $limit;
}

function needs_instructor_attention(array $session): bool
{
    return empty($session['instructor_id'])
        && (int) ($session['registered_count'] ?? 0) > 0
        && in_array($session['status'], ['meghirdetve', 'oktatohoz_rendelve'], true);
}
