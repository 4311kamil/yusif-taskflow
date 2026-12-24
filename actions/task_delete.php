<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Task.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('../pages/tasks.php');
}

$view = ($_POST['view'] ?? 'tasks') === 'archive' ? 'archive' : 'tasks';
$fallback = $view === 'archive' ? '../pages/archive.php' : '../pages/tasks.php';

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
    Task::delete($taskId);
    set_flash('ok', 'Task deleted.');
} catch (Throwable $e) {
    error_log('Task delete error: ' . $e->getMessage());
    set_flash('error', 'Could not delete the task. Try again.');
}

redirect_to($fallback);
