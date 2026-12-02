<?php

require __DIR__ . '/includes/bootstrap.php';
require_post();
csrf_verify();
logout_user();
header('Location: ' . url('belepes.php'));
exit;
