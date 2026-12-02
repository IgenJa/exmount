<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function lock_program_row(PDO $pdo, int $id): array
{
    $statement = $pdo->prepare('SELECT * FROM promotional_programs WHERE id = ? FOR UPDATE');
    $statement->execute([$id]);
    $row = $statement->fetch();
    if (!$row) {
        throw new AppException('A program nem található.');
    }
    return $row;
}

function program_select_sql(): string
{
    return 'SELECT p.*,
            (SELECT COALESCE(SUM(r.participant_count), 0) FROM program_registrations r WHERE r.program_id = p.id AND r.status = \'aktiv\') AS registered_count
            FROM promotional_programs p';
}

function fetch_program(int $id, bool $internal = false): ?array
{
    $statement = db()->prepare(program_select_sql() . ' WHERE p.id = ?');
    $statement->execute([$id]);
    $row = $statement->fetch();
    if (!$row) {
        return null;
    }
    $rows = attach_age_groups([$row], 'program');
    $row = $rows[0];
    if (!$internal) {
        unset($row['cancellation_reason']);
    }
    return $row;
}

function query_programs(array $filters, string $scope): array
{
    $where = [];
    $params = [];
    if ($scope === 'public') {
        $where[] = 'p.is_public = 1';
        $where[] = "p.status IN ('publikalt', 'lemondva')";
    }
    if (!empty($filters['type']) && in_array($filters['type'], ['program', 'esemeny'], true)) {
        $where[] = 'p.program_type = ?';
        $params[] = $filters['type'];
    }
    if (!empty($filters['status']) && isset(program_statuses()[$filters['status']])) {
        $where[] = 'p.status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['homepage'])) {
        $where[] = 'p.show_on_homepage = 1';
        $where[] = 'p.is_public = 1';
        $where[] = "p.status = 'publikalt'";
    }
    if (!empty($filters['upcoming'])) {
        $where[] = '(p.starts_at IS NULL OR p.starts_at >= ?)';
        $params[] = sql_now();
    }
    if (!empty($filters['q'])) {
        $where[] = 'p.name LIKE ? ESCAPE \'\\\\\'';
        $params[] = like_pattern($filters['q']);
    }
    $sql = program_select_sql();
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY COALESCE(p.starts_at, p.created_at) ASC, p.id ASC';
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return attach_age_groups($statement->fetchAll(), 'program');
}

function validate_program_input(array $input): array
{
    $errors = [];
    $name = trim((string) ($input['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 200) {
        $errors[] = 'A program neve kötelező, és legfeljebb 200 karakter lehet.';
    }
    $type = (string) ($input['program_type'] ?? 'program');
    if (!in_array($type, ['program', 'esemeny'], true)) {
        $errors[] = 'A program típusa érvénytelen.';
    }
    $audience = (string) ($input['target_audience'] ?? 'vegyes');
    if (!isset(audiences()[$audience])) {
        $errors[] = 'A korosztály érvénytelen.';
    }
    $status = (string) ($input['status'] ?? 'piszkozat');
    if (!isset(program_statuses()[$status])) {
        $errors[] = 'Az állapot érvénytelen.';
    }
    $short = trim((string) ($input['short_description'] ?? ''));
    if ($short === '' || mb_strlen($short) > 600) {
        $errors[] = 'A rövid leírás kötelező, és legfeljebb 600 karakter lehet.';
    }
    $max = (int) ($input['max_participants'] ?? 0);
    if ($max < 1 || $max > 500) {
        $errors[] = 'A maximális létszám 1 és 500 között lehet.';
    }
    $starts = parse_local_datetime((string) ($input['starts_at'] ?? ''));
    $ends = parse_local_datetime((string) ($input['ends_at'] ?? ''));
    if (trim((string) ($input['starts_at'] ?? '')) !== '' && $starts === null) {
        $errors[] = 'A kezdés időpontja érvénytelen.';
    }
    if (trim((string) ($input['ends_at'] ?? '')) !== '' && $ends === null) {
        $errors[] = 'A befejezés időpontja érvénytelen.';
    }
    if ($starts && $ends && $ends <= $starts) {
        $errors[] = 'A befejezésnek későbbinek kell lennie, mint a kezdés.';
    }
    $registrationDeadline = parse_local_datetime((string) ($input['registration_deadline'] ?? ''));
    $cancellationDeadline = parse_local_datetime((string) ($input['cancellation_deadline'] ?? ''));
    if (trim((string) ($input['registration_deadline'] ?? '')) !== '' && $registrationDeadline === null) {
        $errors[] = 'A jelentkezési határidő érvénytelen.';
    }
    if (trim((string) ($input['cancellation_deadline'] ?? '')) !== '' && $cancellationDeadline === null) {
        $errors[] = 'A lemondási határidő érvénytelen.';
    }
    if ($starts && $registrationDeadline && $registrationDeadline > $starts) {
        $errors[] = 'A jelentkezési határidő nem lehet későbbi, mint a program kezdete.';
    }
    if ($starts && $cancellationDeadline && $cancellationDeadline > $starts) {
        $errors[] = 'A lemondási határidő nem lehet későbbi, mint a program kezdete.';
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
    $ageIds = $input['age_group_ids'] ?? [];
    if (!is_array($ageIds)) {
        $ageIds = [];
    }
    $known = age_group_map();
    $ageIds = array_values(array_filter(array_map('intval', $ageIds), static fn (int $ageId): bool => isset($known[$ageId])));
    if ($audience === 'gyerek' && $ageIds === []) {
        $errors[] = 'Gyerekprogramnál legalább egy életkori csoportot ki kell választani.';
    }
    if ($audience === 'felnott') {
        $ageIds = [];
    }
    if ($errors !== []) {
        throw new AppException(implode(' ', $errors));
    }
    if ($status === 'lemondva') {
        $input['registration_enabled'] = 0;
    }
    return [
        'name' => $name,
        'program_type' => $type,
        'short_description' => $short,
        'full_description' => trim((string) ($input['full_description'] ?? '')),
        'starts_at' => $starts,
        'ends_at' => $ends,
        'location' => trim((string) ($input['location'] ?? '')),
        'fee_amount' => $fee,
        'max_participants' => $max,
        'registration_deadline' => $registrationDeadline,
        'cancellation_deadline' => $cancellationDeadline,
        'registration_enabled' => !empty($input['registration_enabled']) ? 1 : 0,
        'is_public' => !empty($input['is_public']) ? 1 : 0,
        'show_on_homepage' => !empty($input['show_on_homepage']) ? 1 : 0,
        'target_audience' => $audience,
        'status' => $status,
        'age_group_ids' => $ageIds,
        'cover_image' => $input['cover_image'] ?? null,
    ];
}

function save_program(?int $id, array $input): int
{
    $data = validate_program_input($input);
    return db_transaction(function (PDO $pdo) use ($id, $data): int {
        if ($id) {
            $existing = lock_program_row($pdo, $id);
            $used = active_registration_count($pdo, 'program', $id);
            if ($data['max_participants'] < $used) {
                throw new AppException('A maximális létszám nem lehet kisebb az aktív jelentkezők számánál (' . $used . ').');
            }
            if ($data['cover_image'] === null) {
                $data['cover_image'] = $existing['cover_image'];
            }
        }
        if ($data['status'] === 'lemondva') {
            $data['registration_enabled'] = 0;
        }
        $now = sql_now();
        $params = [
            $data['name'], $data['program_type'], $data['cover_image'], $data['short_description'], $data['full_description'],
            $data['starts_at'], $data['ends_at'], $data['location'] !== '' ? $data['location'] : null, $data['fee_amount'],
            $data['max_participants'], $data['registration_deadline'], $data['cancellation_deadline'],
            $data['registration_enabled'], $data['is_public'], $data['show_on_homepage'], $data['target_audience'], $data['status'], $now,
        ];
        if ($id) {
            $params[] = $id;
            $pdo->prepare('UPDATE promotional_programs SET name=?, program_type=?, cover_image=?, short_description=?, full_description=?, starts_at=?, ends_at=?, location=?, fee_amount=?, max_participants=?, registration_deadline=?, cancellation_deadline=?, registration_enabled=?, is_public=?, show_on_homepage=?, target_audience=?, status=?, updated_at=? WHERE id=?')->execute($params);
            $savedId = $id;
        } else {
            array_splice($params, count($params) - 1, 0, [$now]);
            $pdo->prepare('INSERT INTO promotional_programs (name, program_type, cover_image, short_description, full_description, starts_at, ends_at, location, fee_amount, max_participants, registration_deadline, cancellation_deadline, registration_enabled, is_public, show_on_homepage, target_audience, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($params);
            $savedId = (int) $pdo->lastInsertId();
        }
        $pdo->prepare('DELETE FROM program_age_groups WHERE program_id = ?')->execute([$savedId]);
        $link = $pdo->prepare('INSERT INTO program_age_groups (program_id, age_group_id) VALUES (?, ?)');
        foreach ($data['age_group_ids'] as $ageId) {
            $link->execute([$savedId, $ageId]);
        }
        log_activity('program_saved', 'Program mentve: ' . $data['name'], null, null, 'program', $savedId);
        return $savedId;
    });
}

function cancel_program(int $id, string $reason): void
{
    $packed = db_transaction(function (PDO $pdo) use ($id, $reason): array {
        $program = lock_program_row($pdo, $id);
        $pdo->prepare("UPDATE promotional_programs SET status = 'lemondva', registration_enabled = 0, cancellation_reason = ?, updated_at = ? WHERE id = ?")
            ->execute([trim($reason) !== '' ? trim($reason) : null, sql_now(), $id]);
        log_activity('program_cancelled', 'Program lemondva: ' . $program['name'], null, null, 'program', $id);
        $regs = $pdo->prepare("SELECT * FROM program_registrations WHERE program_id = ? AND status = 'aktiv' AND anonymized_at IS NULL");
        $regs->execute([$id]);
        return ['program' => $program, 'registrations' => $regs->fetchAll(), 'reason' => trim($reason)];
    });
    dispatch_after_commit([
        static function () use ($packed): void {
            $program = $packed['program'];
            $when = format_datetime($program['starts_at'] ?? null);
            foreach ($packed['registrations'] as $registration) {
                $lines = "Kedves " . $registration['contact_name'] . "!\n\nAz alábbi program elmarad:\n" . $program['name'] . "\n" . $when . "\nHivatkozási szám: " . $registration['reference_code'];
                if ($packed['reason'] !== '') {
                    $lines .= "\n\nIndoklás: " . $packed['reason'];
                }
                send_email($registration['email'], 'Program elmarad – ' . $program['name'], $lines . "\n\n" . contact_signature(), 'program_registration', (int) $registration['id']);
            }
            notify_admins('program_cancelled', 'Program lemondva', $program['name'], 'admin/program.php?id=' . $program['id']);
        },
    ]);
}
