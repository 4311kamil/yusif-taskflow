<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Task.php';
require_once __DIR__ . '/../classes/Priority.php';
require_once __DIR__ . '/../classes/Status.php';
require_once __DIR__ . '/../classes/Tag.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('../pages/tasks.php');
}

$taskId = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT) ?: 0;
if ($taskId <= 0) {
    set_flash('error', 'Invalid task ID.');
    redirect_to('../pages/tasks.php');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Session expired. Reload the form and try again.');
    redirect_to('../pages/edit_task.php?id=' . $taskId);
}

$existing = Task::findById($taskId);
if ($existing === null) {
    set_flash('error', 'Task not found.');
    redirect_to('../pages/tasks.php');
}

$title = trim((string)($_POST['task_title'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$dueDate = trim((string)($_POST['due_date'] ?? ''));
$priorityId = filter_input(INPUT_POST, 'priority_id', FILTER_VALIDATE_INT) ?: 0;
$statusId = filter_input(INPUT_POST, 'status_id', FILTER_VALIDATE_INT) ?: 0;
$selectedTags = isset($_POST['tag_ids']) && is_array($_POST['tag_ids'])
    ? array_map('intval', $_POST['tag_ids'])
    : [];
$newTagsRaw = trim((string)($_POST['new_tags'] ?? ''));

$errors = [];

if ($title === '') {
    $errors['task_title'] = 'Enter a task title.';
} elseif (mb_strlen($title) > 100) {
    $errors['task_title'] = 'Keep the title under 100 characters.';
}

if (mb_strlen($description) > 255) {
    $errors['description'] = 'Keep the description under 255 characters.';
}

if ($dueDate !== '' && !is_valid_date($dueDate)) {
    $errors['due_date'] = 'Enter a valid date in YYYY-MM-DD format.';
}

if (!Priority::exists($priorityId)) {
    $errors['priority_id'] = 'Select a valid priority.';
}

if (!Status::exists($statusId)) {
    $errors['status_id'] = 'Select a valid status.';
}

if ($newTagsRaw !== '') {
    foreach (explode(',', $newTagsRaw) as $chunk) {
        if (mb_strlen(trim($chunk)) > 50) {
            $errors['new_tags'] = 'Keep each tag under 50 characters.';
            break;
        }
    }
}

if (!empty($errors)) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_old'] = [
        'task_title' => $title,
        'description' => $description,
        'due_date' => $dueDate,
        'priority_id' => $priorityId,
        'status_id' => $statusId,
        'tag_ids' => $selectedTags,
        'new_tags' => $newTagsRaw,
    ];
    set_flash('error', 'Fix the highlighted fields and try again.');
    redirect_to('../pages/edit_task.php?id=' . $taskId);
}

try {
    $existingIds = array_map('intval', array_column(Tag::getAll(), 'tag_id'));
    $validTagIds = array_values(array_intersect($selectedTags, $existingIds));

    if ($newTagsRaw !== '') {
        foreach (explode(',', $newTagsRaw) as $chunk) {
            $createdId = Tag::createIfNotExists($chunk);
            if ($createdId > 0) {
                $validTagIds[] = $createdId;
            }
        }
    }

    Task::update($taskId, [
        'task_title' => $title,
        'description' => $description !== '' ? $description : null,
        'due_date' => $dueDate !== '' ? $dueDate : null,
        'priority_id' => $priorityId,
        'status_id' => $statusId,
    ], $validTagIds);

    set_flash('ok', 'Changes saved.');
    $dest = ((int)$existing['is_archived'] === 1) ? '../pages/archive.php' : '../pages/tasks.php';
    redirect_to($dest);
} catch (Throwable $e) {
    error_log('Task update error: ' . $e->getMessage());
    set_flash('error', 'Could not update the task. Try again.');
    redirect_to('../pages/edit_task.php?id=' . $taskId);
}
