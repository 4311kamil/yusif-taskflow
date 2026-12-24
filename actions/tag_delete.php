<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('../pages/analytics.php');
}

$returnTo = (string)($_POST['return_to'] ?? 'analytics');
$taskId = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT) ?: 0;

if ($returnTo === 'create_task') {
    $redirectUrl = '../pages/create_task.php';
} elseif ($returnTo === 'edit_task' && $taskId > 0) {
    $redirectUrl = '../pages/edit_task.php?id=' . $taskId;
} else {
    $redirectUrl = '../pages/analytics.php';
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Session expired. Reload the page and try again.');
    redirect_to($redirectUrl);
}

$tagId = filter_input(INPUT_POST, 'tag_id', FILTER_VALIDATE_INT) ?: 0;
if ($tagId <= 0) {
    set_flash('error', 'Invalid tag ID.');
    redirect_to($redirectUrl);
}

try {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('DELETE FROM tag WHERE tag_id = :tag_id');
    $stmt->bindValue(':tag_id', $tagId, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        set_flash('ok', 'Tag deleted.');
    } else {
        set_flash('error', 'Tag not found.');
    }
} catch (Throwable $e) {
    error_log('Tag delete error: ' . $e->getMessage());
    set_flash('error', 'Could not delete the tag. Try again.');
}

redirect_to($redirectUrl);
