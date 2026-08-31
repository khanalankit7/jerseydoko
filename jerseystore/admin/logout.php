<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

unset($_SESSION['jersey_admin']);
header('Location: login.php');
exit;
