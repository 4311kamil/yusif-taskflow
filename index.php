<?php
declare(strict_types=1);

$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($scriptDir === '.') {
    $scriptDir = '';
}

header('Location: ' . $scriptDir . '/pages/tasks.php');
exit;
