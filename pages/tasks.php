<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Task.php';
require_once __DIR__ . '/../classes/Priority.php';
require_once __DIR__ . '/../classes/Status.php';
require_once __DIR__ . '/../classes/Tag.php';

$filters = [
    'search' => trim((string)($_GET['search'] ?? '')),
    'status' => (int)($_GET['status'] ?? 0),
    'priority' => (int)($_GET['priority'] ?? 0),
    'tag' => (int)($_GET['tag'] ?? 0),
    'due' => (string)($_GET['due'] ?? ''),
    'sort' => (string)($_GET['sort'] ?? 'due_asc'),
];

$allowedDue = ['', 'overdue', 'upcoming', 'none'];
if (!in_array($filters['due'], $allowedDue, true)) {
    $filters['due'] = '';
}

$allowedSort = ['due_asc', 'due_desc', 'priority_high', 'priority_low', 'newest', 'oldest', 'title_asc'];
if (!in_array($filters['sort'], $allowedSort, true)) {
    $filters['sort'] = 'due_asc';
}

$hasActiveFilter = (
    $filters['search'] !== ''
    || $filters['status'] > 0
    || $filters['priority'] > 0
    || $filters['tag'] > 0
    || $filters['due'] !== ''
);

$navCounts = Task::getSummaryCounts();
$tasks = Task::getFiltered($filters, false);
$priorities = Priority::getAll();
$statuses = Status::getAll();
$tags = Tag::getAll();
$token = csrf_token();

$activeQuery = [];
foreach ($filters as $k => $v) {
    if ($v !== '' && $v !== 0 && !($k === 'sort' && $v === 'due_asc')) {
        $activeQuery[$k] = (string)$v;
    }
}
$queryString = http_build_query($activeQuery);
$exportUrl = '../actions/export_csv.php' . ($queryString !== '' ? '?' . $queryString : '');

$today = date('Y-m-d');
$soonLimit = date('Y-m-d', strtotime('+3 days'));

$pageTitle = 'Tasks';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div>
        <h1 class="page-title">Tasks</h1>
        <p class="page-sub">Track deadlines, update progress, and filter tasks by priority, status, or tag.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e($exportUrl) ?>">Export CSV</a>
        <a class="btn btn-primary" href="create_task.php">Add task</a>
    </div>
</section>

<section class="summary-panel" aria-label="Task summary">
    <div class="summary-strip">
        <div class="summary-cell">
            <span class="summary-value"><?= $navCounts['total_active'] ?></span>
            <span class="summary-label">Active</span>
        </div>
        <div class="summary-cell">
            <span class="summary-value"><?= $navCounts['pending'] ?></span>
            <span class="summary-label">Pending</span>
        </div>
        <div class="summary-cell">
            <span class="summary-value"><?= $navCounts['in_progress'] ?></span>
            <span class="summary-label">In progress</span>
        </div>
        <div class="summary-cell">
            <span class="summary-value is-accent"><?= $navCounts['completed'] ?></span>
            <span class="summary-label">Completed</span>
        </div>
        <div class="summary-cell">
            <span class="summary-value <?= $navCounts['overdue'] > 0 ? 'is-danger' : '' ?>"><?= $navCounts['overdue'] ?></span>
            <span class="summary-label">Overdue</span>
        </div>
    </div>
    <div
        class="progress-track"
        role="progressbar"
        aria-valuenow="<?= $navCounts['completion_rate'] ?>"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-label="Completion rate: <?= $navCounts['completion_rate'] ?> percent"
    >
        <div class="progress-fill" style="width: <?= $navCounts['completion_rate'] ?>%;"></div>
    </div>
</section>

<?php if ($navCounts['overdue'] > 0 || $navCounts['upcoming'] > 0): ?>
    <div class="deadline-notes">
        <?php if ($navCounts['overdue'] > 0): ?>
            <a class="deadline-note deadline-note-overdue" href="tasks.php?due=overdue">
                <?= $navCounts['overdue'] ?> overdue <?= $navCounts['overdue'] === 1 ? 'task' : 'tasks' ?>
            </a>
        <?php endif; ?>
        <?php if ($navCounts['upcoming'] > 0): ?>
            <a class="deadline-note deadline-note-upcoming" href="tasks.php?due=upcoming">
                <?= $navCounts['upcoming'] ?> due in the next 3 days
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<form class="filter-bar" method="GET" action="tasks.php">
    <div class="filter-grid">
        <div class="filter-field">
            <label for="f-search">Search</label>
            <input
                type="search"
                id="f-search"
                name="search"
                value="<?= e($filters['search']) ?>"
                placeholder="Title or description"
            >
        </div>

        <div class="filter-field">
            <label for="f-status">Status</label>
            <select id="f-status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $s): ?>
                    <option value="<?= (int)$s['status_id'] ?>" <?= $filters['status'] === (int)$s['status_id'] ? 'selected' : '' ?>>
                        <?= e($s['status_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="f-priority">Priority</label>
            <select id="f-priority" name="priority">
                <option value="">All priorities</option>
                <?php foreach ($priorities as $p): ?>
                    <option value="<?= (int)$p['priority_id'] ?>" <?= $filters['priority'] === (int)$p['priority_id'] ? 'selected' : '' ?>>
                        <?= e($p['priority_level']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="f-tag">Tag</label>
            <select id="f-tag" name="tag">
                <option value="">All tags</option>
                <?php foreach ($tags as $tg): ?>
                    <option value="<?= (int)$tg['tag_id'] ?>" <?= $filters['tag'] === (int)$tg['tag_id'] ? 'selected' : '' ?>>
                        <?= e($tg['tag_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="f-due">Due date</label>
            <select id="f-due" name="due">
                <option value="" <?= $filters['due'] === '' ? 'selected' : '' ?>>Any date</option>
                <option value="overdue" <?= $filters['due'] === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                <option value="upcoming" <?= $filters['due'] === 'upcoming' ? 'selected' : '' ?>>Next 3 days</option>
                <option value="none" <?= $filters['due'] === 'none' ? 'selected' : '' ?>>No due date</option>
            </select>
        </div>

        <div class="filter-field">
            <label for="f-sort">Sort by</label>
            <select id="f-sort" name="sort">
                <option value="due_asc" <?= $filters['sort'] === 'due_asc' ? 'selected' : '' ?>>Due date, soonest</option>
                <option value="due_desc" <?= $filters['sort'] === 'due_desc' ? 'selected' : '' ?>>Due date, latest</option>
                <option value="priority_high" <?= $filters['sort'] === 'priority_high' ? 'selected' : '' ?>>Priority, highest</option>
                <option value="priority_low" <?= $filters['sort'] === 'priority_low' ? 'selected' : '' ?>>Priority, lowest</option>
                <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest first</option>
                <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
                <option value="title_asc" <?= $filters['sort'] === 'title_asc' ? 'selected' : '' ?>>Title A to Z</option>
            </select>
        </div>
    </div>

    <div class="filter-actions">
        <span class="result-count">
            <?= count($tasks) ?> <?= count($tasks) === 1 ? 'task' : 'tasks' ?> shown
        </span>
        <div class="filter-buttons">
            <?php if ($hasActiveFilter || $filters['sort'] !== 'due_asc'): ?>
                <a class="btn btn-ghost btn-sm" href="tasks.php">Clear filters</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-secondary btn-sm">Apply filters</button>
        </div>
    </div>
</form>

<?php if (empty($tasks)): ?>
    <div class="empty-state">
        <?php if ($hasActiveFilter): ?>
            <p>No tasks match these filters. Clear filters to show all active tasks.</p>
            <a class="btn btn-secondary" href="tasks.php">Clear filters</a>
        <?php else: ?>
            <p>No active tasks yet. Add your first task to start tracking deadlines.</p>
            <a class="btn btn-primary" href="create_task.php">Add task</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="ledger-wrap">
        <table class="ledger">
            <thead>
                <tr>
                    <th scope="col">Task</th>
                    <th scope="col">Priority</th>
                    <th scope="col">Status</th>
                    <th scope="col">Due date</th>
                    <th scope="col">Tags</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tasks as $task): ?>
                    <?php
                    $statusId = (int)$task['status_id'];
                    $isDone = $statusId === Task::STATUS_COMPLETED;
                    $isClosed = in_array($statusId, [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED], true);
                    $dueDate = (string)($task['due_date'] ?? '');
                    $isOverdue = !$isClosed && $dueDate !== '' && $dueDate < $today;
                    $isUpcoming = !$isClosed && $dueDate !== '' && $dueDate >= $today && $dueDate <= $soonLimit;

                    $rowClasses = [];
                    if ($isDone) {
                        $rowClasses[] = 'is-completed';
                    }
                    if ($isOverdue) {
                        $rowClasses[] = 'is-overdue';
                    }

                    $prioritySlug = strtolower((string)$task['priority_level']);
                    $tagNames = $task['tag_list'] !== null && $task['tag_list'] !== ''
                        ? explode(',', (string)$task['tag_list'])
                        : [];
                    ?>
                    <tr class="<?= e(implode(' ', $rowClasses)) ?>">
                        <td data-label="Task">
                            <a class="task-title-link" href="edit_task.php?id=<?= (int)$task['task_id'] ?>">
                                <?= e($task['task_title']) ?>
                            </a>
                            <?php if (!empty($task['description'])): ?>
                                <p class="task-desc"><?= e($task['description']) ?></p>
                            <?php endif; ?>
                        </td>

                        <td data-label="Priority">
                            <span class="priority-label">
                                <span class="priority-dot p-<?= e($prioritySlug) ?>" aria-hidden="true"></span>
                                <?= e($task['priority_level']) ?>
                            </span>
                        </td>

                        <td data-label="Status">
                            <form class="inline-status" method="POST" action="../actions/task_status.php">
                                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                                <input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>">
                                <input type="hidden" name="view" value="tasks">
                                <input type="hidden" name="return_query" value="<?= e($queryString) ?>">
                                <select
                                    class="status-select"
                                    name="status_id"
                                    aria-label="Status for <?= e($task['task_title']) ?>"
                                    data-autosubmit
                                >
                                    <?php foreach ($statuses as $s): ?>
                                        <option value="<?= (int)$s['status_id'] ?>" <?= $statusId === (int)$s['status_id'] ? 'selected' : '' ?>>
                                            <?= e($s['status_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>

                        <td data-label="Due date">
                            <?php if ($dueDate === ''): ?>
                                <span class="due-none">No date</span>
                            <?php else: ?>
                                <span class="due-date <?= $isOverdue ? 'due-overdue' : ($isUpcoming ? 'due-upcoming' : '') ?>">
                                    <?= e($dueDate) ?>
                                    <?php if ($isOverdue): ?>
                                        <span class="due-flag">Overdue</span>
                                    <?php elseif ($isUpcoming): ?>
                                        <span class="due-flag">Due soon</span>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </td>

                        <td data-label="Tags">
                            <?php if (empty($tagNames)): ?>
                                <span class="due-none">None</span>
                            <?php else: ?>
                                <div class="tag-row">
                                    <?php foreach ($tagNames as $tagName): ?>
                                        <span class="tag-chip"><?= e($tagName) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>

                        <td data-label="Actions">
                            <div class="row-actions">
                                <a class="btn btn-secondary btn-sm" href="edit_task.php?id=<?= (int)$task['task_id'] ?>">Edit</a>
                                <form method="POST" action="../actions/task_archive.php">
                                    <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                                    <input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>">
                                    <input type="hidden" name="mode" value="archive">
                                    <button type="submit" class="btn btn-ghost btn-sm">Archive</button>
                                </form>
                                <form method="POST" action="../actions/task_delete.php" data-confirm="Delete this task? This cannot be undone.">
                                    <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                                    <input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>">
                                    <input type="hidden" name="view" value="tasks">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
