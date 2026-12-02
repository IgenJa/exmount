<?php

$root = dirname(__DIR__);
$php = 'C:\\xampp\\php\\php.exe';
$failures = 0;

function check(string $name, bool $condition, string $detail = ''): void
{
    global $failures;
    if ($condition) {
        echo "PASS $name\n";
        return;
    }
    $failures++;
    echo "FAIL $name" . ($detail !== '' ? " :: $detail" : '') . "\n";
}

function run_process(string $command): string
{
    $descriptor = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open($command, $descriptor, $pipes);
    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);
    return $output;
}

$server = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$server->exec('DROP DATABASE IF EXISTS exmount_test');
$server->exec('CREATE DATABASE exmount_test CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci');

$config = [
    'db_host' => 'localhost',
    'db_name' => 'exmount_test',
    'db_user' => 'root',
    'db_pass' => '',
    'base_path' => '',
    'app_url' => 'http://localhost',
    'app_key' => bin2hex(random_bytes(16)),
];
file_put_contents($root . '/config/config.php', "<?php\n\nreturn " . var_export($config, true) . ";\n");
if (!is_dir($root . '/storage')) {
    mkdir($root . '/storage', 0755, true);
}
file_put_contents($root . '/storage/installed.lock', 'test');

require $root . '/includes/bootstrap.php';

try {
    $pdo = new PDO('mysql:host=localhost;dbname=exmount_test;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    import_sql_file($pdo, $root . '/database/install.sql');
    check('schema age groups', (int) db()->query('SELECT COUNT(*) FROM age_groups')->fetchColumn() === 3);
    check('pricing placeholders have no amount', (int) db()->query('SELECT COUNT(*) FROM pricing_items WHERE price_amount IS NOT NULL')->fetchColumn() === 0);

    $admin = create_staff_user('admin', 'Admin Teszt', 'admin@example.com', 'Adminjelszo1', null, 1);
    $instructorA = create_staff_user('instructor', 'Oktato Anna', 'anna@example.com', 'Oktatojelszo1', '+36301111111', 1);
    $instructorB = create_staff_user('instructor', 'Oktato Bela', 'bela@example.com', 'Oktatojelszo1', '+36302222222', 1);
    check('password verify', password_verify('Adminjelszo1', (string) db()->query('SELECT password_hash FROM users WHERE id = ' . $admin)->fetchColumn()));

    $base = [
        'name' => 'Teszt edzes',
        'description' => 'Leiras',
        'session_date' => '2027-06-15',
        'start_time' => '15:00',
        'end_time' => '16:30',
        'instructor_id' => $instructorA,
        'skill_level' => 'kezdo',
        'target_audience' => 'gyerek',
        'age_group_ids' => [1],
        'max_participants' => 4,
        'fee_amount' => '',
        'location' => 'Teszt palya',
        'registration_deadline' => '2027-06-15 14:00',
        'cancellation_deadline' => '2027-06-15 12:00',
        'registration_enabled' => 1,
        'is_public' => 1,
        'show_on_homepage' => 1,
        'show_instructor_publicly' => 1,
        'internal_notes' => 'TITKOS MEGJEGYZES',
        'status' => 'meghirdetve',
    ];
    $sessionId = save_training(null, $base, $admin);
    $session = fetch_training($sessionId, true);
    check('assigned status', $session['status'] === 'oktatohoz_rendelve');
    check('internal note stored', $session['internal_notes'] === 'TITKOS MEGJEGYZES');
    $public = fetch_training($sessionId, false);
    check('internal note hidden', !array_key_exists('internal_notes', $public));

    $overlap = false;
    try {
        $other = $base;
        $other['name'] = 'Utkozo';
        $other['start_time'] = '16:00';
        $other['end_time'] = '17:00';
        save_training(null, $other, $admin);
    } catch (AppException $exception) {
        $overlap = str_contains($exception->getMessage(), 'már van másik edzése');
    }
    check('overlap rejected', $overlap);

    $adjacent = $base;
    $adjacent['name'] = 'Csatlakozo';
    $adjacent['start_time'] = '16:30';
    $adjacent['end_time'] = '17:30';
    $adjacentId = save_training(null, $adjacent, $admin);
    check('adjacent allowed', $adjacentId > 0);

    $open = $base;
    $open['name'] = 'Szabad';
    $open['session_date'] = '2027-06-16';
    $open['instructor_id'] = '';
    $open['status'] = 'meghirdetve';
    $openId = save_training(null, $open, $admin);
    $blocked = false;
    try {
        create_registration('training', $openId, [
            'contact_name' => 'Valaki',
            'email' => 'valaki@example.com',
            'phone' => '+36303334444',
            'participant_count' => 1,
            'privacy' => 1,
            'participants' => [['full_name' => 'Valaki']],
        ], 'online', null);
    } catch (AppException $exception) {
        $blocked = str_contains($exception->getMessage(), 'oktató kijelölése');
    }
    check('registration waits for instructor', $blocked);

    $created = create_registration('training', $sessionId, [
        'contact_name' => 'Szulo Teszt',
        'email' => 'szulo@example.com',
        'phone' => '+36301234567',
        'participant_count' => 3,
        'privacy' => 1,
        'comments' => 'Megjegyzes',
        'participants' => [
            ['full_name' => 'Gyerek Egy', 'age_group_id' => 1],
            ['full_name' => 'Gyerek Ketto', 'age_group_id' => 1],
            ['full_name' => 'Gyerek Harom', 'age_group_id' => 1],
        ],
    ], 'online', null);
    $after = fetch_training($sessionId, true);
    check('three places reserved', (int) $after['registered_count'] === 3 && (int) $after['remaining_places'] === 1);
    $childEmailColumn = db()->query("SHOW COLUMNS FROM training_registration_participants LIKE 'email'")->fetch();
    check('child has no email column', $childEmailColumn === false);

    $full = false;
    try {
        create_registration('training', $sessionId, [
            'contact_name' => 'Meg Egy',
            'email' => 'meg@example.com',
            'phone' => '+36305556666',
            'participant_count' => 2,
            'privacy' => 1,
            'participants' => [
                ['full_name' => 'Gyerek Negy', 'age_group_id' => 1],
                ['full_name' => 'Gyerek Ot', 'age_group_id' => 1],
            ],
        ], 'online', null);
    } catch (AppException $exception) {
        $full = str_contains($exception->getMessage(), 'Nincs elég szabad hely');
    }
    check('over capacity rejected', $full);

    $reduced = false;
    try {
        $edit = $base;
        $edit['max_participants'] = 2;
        save_training($sessionId, $edit, $admin);
    } catch (AppException $exception) {
        $reduced = str_contains($exception->getMessage(), 'nem lehet kisebb');
    }
    check('capacity floor enforced', $reduced);

    $reg = load_registration('training', (int) $created['id']);
    cancel_registration('training', (int) $created['id'], 'participant', null, $created['token']);
    $afterCancel = fetch_training($sessionId, true);
    check('cancel releases three places', (int) $afterCancel['registered_count'] === 0 && $reg['participant_count'] == 3);

    $again = create_registration('training', $sessionId, [
        'contact_name' => 'Szulo Ketto',
        'email' => 'szulo2@example.com',
        'phone' => '+36307654321',
        'participant_count' => 1,
        'privacy' => 1,
        'participants' => [['full_name' => 'Gyerek Uj', 'age_group_id' => 1]],
    ], 'online', null);
    db()->prepare('UPDATE training_sessions SET cancellation_deadline = ? WHERE id = ?')->execute(['2020-01-01 00:00:00', $sessionId]);
    $late = false;
    try {
        cancel_registration('training', (int) $again['id'], 'participant', null, $again['token']);
    } catch (AppException $exception) {
        $late = str_contains($exception->getMessage(), 'határidő lejárt');
    }
    check('late participant cancel blocked', $late);
    cancel_registration('training', (int) $again['id'], 'admin', $admin);
    check('admin can cancel after deadline', fetch_training($sessionId, true)['registered_count'] == 0);

    $soon = $base;
    $soon['name'] = 'Kozeli';
    $soon['session_date'] = now_local()->modify('+2 hours')->format('Y-m-d');
    $soon['start_time'] = now_local()->modify('+2 hours')->format('H:i');
    $soon['end_time'] = now_local()->modify('+3 hours')->format('H:i');
    $soon['registration_deadline'] = '';
    $soon['cancellation_deadline'] = '';
    $soonId = save_training(null, $soon, $admin);
    $releaseBlocked = false;
    try {
        release_training($soonId, $instructorA, false);
    } catch (AppException $exception) {
        $releaseBlocked = str_contains($exception->getMessage(), 'leadási határideje lejárt');
    }
    check('release deadline blocks instructor', $releaseBlocked);
    release_training($soonId, $instructorA, true);
    check('admin override release', fetch_training($soonId, true)['instructor_id'] === null);

    $later = $base;
    $later['name'] = 'Tavoli';
    $later['session_date'] = '2027-07-01';
    $later['instructor_id'] = $instructorA;
    $laterId = save_training(null, $later, $admin);
    release_training($laterId, $instructorA, false);
    check('release inside window', fetch_training($laterId, true)['status'] === 'meghirdetve');

    $claimA = $base;
    $claimA['name'] = 'Felveheto';
    $claimA['session_date'] = '2027-08-01';
    $claimA['instructor_id'] = '';
    $claimId = save_training(null, $claimA, $admin);
    $phpCmd = escapeshellarg($php);
    $worker = escapeshellarg($root . '/tests/claim_worker.php');
    $commandA = $phpCmd . ' ' . $worker . ' ' . $claimId . ' ' . $instructorA;
    $commandB = $phpCmd . ' ' . $worker . ' ' . $claimId . ' ' . $instructorB;
    $descriptor = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $processA = proc_open($commandA, $descriptor, $pipesA);
    $processB = proc_open($commandB, $descriptor, $pipesB);
    $outA = stream_get_contents($pipesA[1]);
    $outB = stream_get_contents($pipesB[1]);
    fclose($pipesA[1]);
    fclose($pipesB[1]);
    fclose($pipesA[2]);
    fclose($pipesB[2]);
    proc_close($processA);
    proc_close($processB);
    $claimed = substr_count($outA . $outB, 'CLAIMED');
    check('single claim wins', $claimed === 1, trim($outA . ' | ' . $outB));
    check('claim assigned once', (int) db()->query('SELECT COUNT(*) FROM training_sessions WHERE id = ' . (int) $claimId . ' AND instructor_id IS NOT NULL')->fetchColumn() === 1);

    $seat = $base;
    $seat['name'] = 'Egy hely';
    $seat['session_date'] = '2027-08-02';
    $seat['instructor_id'] = $instructorB;
    $seat['target_audience'] = 'felnott';
    $seat['age_group_ids'] = [];
    $seat['max_participants'] = 1;
    $seatId = save_training(null, $seat, $admin);
    $registerWorker = escapeshellarg($root . '/tests/register_worker.php');
    $regCommandA = $phpCmd . ' ' . $registerWorker . ' ' . $seatId . ' 1';
    $regCommandB = $phpCmd . ' ' . $registerWorker . ' ' . $seatId . ' 2';
    $processA = proc_open($regCommandA, $descriptor, $pipesA);
    $processB = proc_open($regCommandB, $descriptor, $pipesB);
    $regOut = stream_get_contents($pipesA[1]) . stream_get_contents($pipesB[1]);
    fclose($pipesA[1]);
    fclose($pipesB[1]);
    fclose($pipesA[2]);
    fclose($pipesB[2]);
    proc_close($processA);
    proc_close($processB);
    check('one booking wins the last place', substr_count($regOut, 'BOOKED') === 1, trim($regOut));
    check('registered count stays at one', (int) fetch_training($seatId, true)['registered_count'] === 1);

    $copy = duplicate_training($sessionId, [
        'session_date' => '2027-09-01',
        'start_time' => '10:00',
        'end_time' => '11:00',
        'instructor_id' => '',
    ], $admin);
    $copyRegs = (int) db()->query('SELECT COUNT(*) FROM training_registrations WHERE training_session_id = ' . (int) $copy)->fetchColumn();
    check('duplicate has no registrations', $copyRegs === 0);

    create_registration('training', $sessionId, [
        'contact_name' => 'Marad',
        'email' => 'marad@example.com',
        'phone' => '+36309998877',
        'participant_count' => 1,
        'privacy' => 1,
        'participants' => [['full_name' => 'Gyerek Marad', 'age_group_id' => 1]],
    ], 'manual', $admin);
    cancel_training($sessionId, 'Idojaras', $admin);
    $cancelled = fetch_training($sessionId, true);
    $kept = (int) db()->query("SELECT COUNT(*) FROM training_registrations WHERE training_session_id = $sessionId")->fetchColumn();
    check('cancelled session keeps registrations', $cancelled['status'] === 'lemondva' && (int) $cancelled['registration_enabled'] === 0 && $kept > 0);
    check('public label is cancelled', availability_state($cancelled, 'training') === 'cancelled');

    $draft = $base;
    $draft['name'] = 'Piszkozat';
    $draft['session_date'] = '2027-10-01';
    $draft['instructor_id'] = '';
    $draft['is_public'] = 0;
    $draft['registration_enabled'] = 0;
    $draft['status'] = 'piszkozat';
    $draftId = save_training(null, $draft, $admin);
    $publicList = query_trainings(['date_from' => '2027-10-01', 'date_to' => '2027-10-01'], 'public');
    check('draft stays private', $publicList === []);

    $foreign = false;
    try {
        save_attendance($seatId, [], $instructorA, $instructorA);
    } catch (AppException $exception) {
        $foreign = str_contains($exception->getMessage(), 'nincs jogosultsága');
    }
    check('instructor cannot mark foreign attendance', $foreign);

    check('csv formula guarded', csv_safe('=parancs') === "'=parancs");
    $sample = create_registration('training', $adjacentId, [
        'contact_name' => 'Anon',
        'email' => 'anon@example.com',
        'phone' => '+36304445566',
        'participant_count' => 1,
        'privacy' => 1,
        'participants' => [['full_name' => 'Anon Gyerek', 'age_group_id' => 1]],
    ], 'online', null);
    anonymize_registration('training', (int) $sample['id'], $admin);
    $anon = load_registration('training', (int) $sample['id']);
    check('anonymized contact', $anon['email'] === 'torolt-' . $sample['id'] . '@anonimizalt.invalid' && $anon['participants'][0]['full_name'] === 'Törölt résztvevő');

    $rows = export_registration_rows('training', ['entity_id' => $sessionId]);
    check('export finds rows', $rows !== [] && isset($rows[0]['reference_code']));

    $programId = save_program(null, [
        'name' => 'Tabor',
        'program_type' => 'program',
        'short_description' => 'Rovid',
        'full_description' => 'Hosszu',
        'starts_at' => '2027-07-10 09:00',
        'ends_at' => '2027-07-10 16:00',
        'location' => 'Hely',
        'fee_amount' => '',
        'max_participants' => 2,
        'registration_deadline' => '',
        'cancellation_deadline' => '',
        'registration_enabled' => 1,
        'is_public' => 1,
        'show_on_homepage' => 1,
        'target_audience' => 'felnott',
        'status' => 'publikalt',
        'age_group_ids' => [],
    ]);
    create_registration('program', $programId, [
        'contact_name' => 'Programos',
        'email' => 'program@example.com',
        'phone' => '+36301230000',
        'participant_count' => 2,
        'privacy' => 1,
        'participants' => [
            ['full_name' => 'Egy'],
            ['full_name' => 'Ketto'],
        ],
    ], 'online', null);
    check('program full', (int) fetch_program($programId, true)['remaining_places'] === 0);

    save_setting('smtp_host', '127.0.0.1');
    save_setting('smtp_port', '1');
    save_setting('mail_from', 'noreply@example.com');
    $before = (int) db()->query('SELECT COUNT(*) FROM training_registrations')->fetchColumn();
    $mailRegistration = create_registration('training', $adjacentId, [
        'contact_name' => 'Level Hiba',
        'email' => 'level@example.com',
        'phone' => '+36301110000',
        'participant_count' => 1,
        'privacy' => 1,
        'participants' => [['full_name' => 'Level Gyerek', 'age_group_id' => 1]],
    ], 'online', null);
    $afterMail = (int) db()->query('SELECT COUNT(*) FROM training_registrations WHERE id = ' . (int) $mailRegistration['id'])->fetchColumn();
    $failedMail = (int) db()->query("SELECT COUNT(*) FROM email_logs WHERE related_id = " . (int) $mailRegistration['id'] . " AND status = 'failed'")->fetchColumn();
    check('failed email keeps registration', $afterMail === 1 && $failedMail >= 1 && (int) db()->query('SELECT COUNT(*) FROM training_registrations')->fetchColumn() === $before + 1);

    $badLogin = false;
    try {
        attempt_login('admin@example.com', 'rosszjelszo');
    } catch (AppException $exception) {
        $badLogin = $exception->getMessage() === 'Hibás e-mail cím vagy jelszó.';
    }
    check('login error is generic', $badLogin);

    echo $failures === 0 ? "ALL PASSED\n" : "FAILURES $failures\n";
} catch (Throwable $exception) {
    echo 'EXCEPTION ' . $exception::class . ' ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine() . "\n";
    $failures++;
} finally {
    $server->exec('DROP DATABASE IF EXISTS exmount_test');
    @unlink($root . '/config/config.php');
    @unlink($root . '/storage/installed.lock');
}

exit($failures === 0 ? 0 : 1);
