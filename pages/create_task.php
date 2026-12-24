<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Task.php';
require_once __DIR__ . '/../classes/Priority.php';
require_once __DIR__ . '/../classes/Status.php';
require_once __DIR__ . '/../classes/Tag.php';

$navCounts = Task::getSummaryCounts();
$priorities = Priority::getAll();
$statuses = Status::getAll();
$tags = Tag::getAll();

$errors = $_SESSION['form_errors'] ?? [];
$old = $_SESSION['form_old'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['form_old']);

$titleVal = (string)($old['task_title'] ?? '');
$descVal = (string)($old['description'] ?? '');
$dueVal = (string)($old['due_date'] ?? '');
$prioVal = (int)($old['priority_id'] ?? 3);
$statusVal = (int)($old['status_id'] ?? 1);
$selectedTags = isset($old['tag_ids']) && is_array($old['tag_ids']) ? array_map('intval', $old['tag_ids']) : [];
$newTagsVal = (string)($old['new_tags'] ?? '');

$pageTitle = 'Add task';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="form-shell">
    <section class="page-head">
        <div>
            <h1 class="page-title">Add task</h1>
            <p class="page-sub">Enter the task details, choose a priority and status, and attach tags if needed.</p>
        </div>
    </section>

    <form class="form-card" method="POST" action="../actions/task_store.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="field">
            <label for="task_title">Task title</label>
            <input
                type="text"
                id="task_title"
                name="task_title"
                value="<?= e($titleVal) ?>"
                maxlength="100"
                required
                autofocus
            >
            <?php if (!empty($errors['task_title'])): ?>
                <p class="field-error"><?= e($errors['task_title']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                maxlength="255"
                placeholder="Optional details or notes"
            ><?= e($descVal) ?></textarea>
            <?php if (!empty($errors['description'])): ?>
                <p class="field-error"><?= e($errors['description']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field-grid field-grid-spaced">
            <div class="field">
                <label for="priority_id">Priority</label>
                <select id="priority_id" name="priority_id" required>
                    <?php foreach ($priorities as $p): ?>
                        <option value="<?= (int)$p['priority_id'] ?>" <?= $prioVal === (int)$p['priority_id'] ? 'selected' : '' ?>>
                            <?= e($p['priority_level']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['priority_id'])): ?>
                    <p class="field-error"><?= e($errors['priority_id']) ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="status_id">Status</label>
                <select id="status_id" name="status_id" required>
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= (int)$s['status_id'] ?>" <?= $statusVal === (int)$s['status_id'] ? 'selected' : '' ?>>
                            <?= e($s['status_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['status_id'])): ?>
                    <p class="field-error"><?= e($errors['status_id']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="due_date">Due date</label>
            <input
                type="date"
                id="due_date"
                name="due_date"
                value="<?= e($dueVal) ?>"
            >
            <p class="field-hint">Leave blank if the task has no deadline.</p>
            <?php if (!empty($errors['due_date'])): ?>
                <p class="field-error"><?= e($errors['due_date']) ?></p>
            <?php endif; ?>
        </div>

        <?php if (!empty($tags)): ?>
            <div class="field">
                <span class="field-legend">Tags</span>
                <div class="tag-picker">
                    <?php foreach ($tags as $tg): ?>
                        <?php $tid = (int)$tg['tag_id']; ?>
                        <label class="tag-option">
                            <input
                                type="checkbox"
                                name="tag_ids[]"
                                value="<?= $tid ?>"
                                <?= in_array($tid, $selectedTags, true) ? 'checked' : '' ?>
                            >
                            <span><?= e($tg['tag_name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="field">
            <label for="new_tags">New tags</label>
            <input
                type="text"
                id="new_tags"
                name="new_tags"
                value="<?= e($newTagsVal) ?>"
                placeholder="Comma-separated, e.g. exam, finance"
            >
            <p class="field-hint">New tags are saved in lowercase and linked to this task.</p>
            <?php if (!empty($errors['new_tags'])): ?>
                <p class="field-error"><?= e($errors['new_tags']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-footer">
            <button type="submit" class="btn btn-primary">Add task</button>
            <a class="btn btn-secondary" href="tasks.php">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
