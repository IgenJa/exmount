<?php

require dirname(__DIR__) . '/includes/bootstrap.php';

try {
    create_registration('training', (int) $argv[1], [
        'contact_name' => 'Verseny ' . $argv[2],
        'email' => 'verseny' . $argv[2] . '@example.com',
        'phone' => '+363011122' . $argv[2],
        'participant_count' => 1,
        'privacy' => 1,
        'participants' => [
            ['full_name' => 'Versenyzo ' . $argv[2], 'is_child' => 0],
        ],
    ], 'online', null);
    echo "BOOKED\n";
} catch (Throwable $exception) {
    echo 'FAIL ' . $exception->getMessage() . "\n";
}
