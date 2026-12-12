<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

Users::logout();
header('Location: /', true, 303);
exit;