<?php

require dirname(__DIR__) . '/includes/bootstrap.php';

try {
    claim_training((int) $argv[1], (int) $argv[2]);
    echo "CLAIMED\n";
} catch (Throwable $exception) {
    echo 'FAIL ' . $exception->getMessage() . "\n";
}
