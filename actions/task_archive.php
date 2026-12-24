<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Task.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('../pages/tasks.php');
}

$mode = ($_POST['mode'] ?? 'archive') === 'restore' ? 'restore' : 'archive';
$fallback = $mode === 'restore' ? '../pages/archive.php' : '../pages/tasks.php';

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Session expired. Reload the page and try again.');
    redirect_to($fallback);
}

$taskId = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT) ?: 0;
if ($taskId <= 0 || Task::findById($taskId) === null) {
    set_flash('error', 'Task not found.');
    redirect_to($fallback);
}

try {
    $archived = $mode === 'archive';
    Task::setArchived($taskId, $archived);
    set_flash('ok', $archived ? 'Task archived.' : 'Task restored.');
} catch (Throwable $e) {
    error_log('Task archive error: ' . $e->getMessage());
    set_flash('error', 'Could not update archive status. Try again.');
}

redirect_to($fallback);
