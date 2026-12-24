<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Task.php';
require_once __DIR__ . '/../classes/Status.php';

function safe_return_url(string $view, string $rawQuery): string
{
    $target = $view === 'archive' ? '../pages/archive.php' : '../pages/tasks.php';
    if ($rawQuery === '') {
        return $target;
    }

    parse_str($rawQuery, $parsed);
    $allowedKeys = ['search', 'status', 'priority', 'tag', 'due', 'sort'];
    $clean = [];
    foreach ($allowedKeys as $key) {
        if (isset($parsed[$key]) && is_string($parsed[$key]) && $parsed[$key] !== '') {
            $clean[$key] = $parsed[$key];
        }
    }

    return empty($clean) ? $target : $target . '?' . http_build_query($clean);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('../pages/tasks.php');
}

$view = ($_POST['view'] ?? 'tasks') === 'archive' ? 'archive' : 'tasks';
$redirectUrl = safe_return_url($view, (string)($_POST['return_query'] ?? ''));

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Session expired. Reload the page and try again.');
    redirect_to($redirectUrl);
}

$taskId = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT) ?: 0;
$statusId = filter_input(INPUT_POST, 'status_id', FILTER_VALIDATE_INT) ?: 0;

if ($taskId <= 0 || Task::findById($taskId) === null) {
    set_flash('error', 'Task not found.');
    redirect_to($redirectUrl);
}

if (!Status::exists($statusId)) {
    set_flash('error', 'Select a valid status.');
    redirect_to($redirectUrl);
}

try {
    Task::updateStatus($taskId, $statusId);
    set_flash('ok', 'Status updated.');
} catch (Throwable $e) {
    error_log('Status update error: ' . $e->getMessage());
    set_flash('error', 'Could not update the status. Try again.');
}

redirect_to($redirectUrl);
