<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Task.php';

$search = trim((string)($_GET['search'] ?? ''));
$sort = (string)($_GET['sort'] ?? 'newest');
$allowedSort = ['newest', 'oldest', 'due_asc', 'due_desc', 'priority_high', 'title_asc'];
if (!in_array($sort, $allowedSort, true)) {
    $sort = 'newest';
}

$navCounts = Task::getSummaryCounts();
$tasks = Task::getFiltered(['search' => $search, 'sort' => $sort], true);
$token = csrf_token();

$exportParams = ['view' => 'archive'];
if ($search !== '') {
    $exportParams['search'] = $search;
}
if ($sort !== 'newest') {
    $exportParams['sort'] = $sort;
}
$exportUrl = '../actions/export_csv.php?' . http_build_query($exportParams);

$pageTitle = 'Archive';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div>
        <h1 class="page-title">Archive</h1>
        <p class="page-sub">Restore tasks to the active list or delete them permanently.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e($exportUrl) ?>">Export CSV</a>
        <a class="btn btn-secondary" href="tasks.php">Back to tasks</a>
    </div>
</section>

<form class="filter-bar" method="GET" action="archive.php">
    <div class="filter-grid" style="grid-template-columns: 2fr 1fr;">
        <div class="filter-field">
            <label for="a-search">Search archive</label>
            <input
                type="search"
                id="a-search"
                name="search"
                value="<?= e($search) ?>"
                placeholder="Title or description"
            >
        </div>
        <div class="filter-field">
            <label for="a-sort">Sort by</label>
            <select id="a-sort" name="sort">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
                <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
                <option value="due_asc" <?= $sort === 'due_asc' ? 'selected' : '' ?>>Due date, soonest</option>
                <option value="due_desc" <?= $sort === 'due_desc' ? 'selected' : '' ?>>Due date, latest</option>
                <option value="priority_high" <?= $sort === 'priority_high' ? 'selected' : '' ?>>Priority, highest</option>
                <option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>>Title A to Z</option>
            </select>
        </div>
    </div>
    <div class="filter-actions">
        <span class="result-count">
            <?= count($tasks) ?> archived <?= count($tasks) === 1 ? 'task' : 'tasks' ?>
        </span>
        <div class="filter-buttons">
            <?php if ($search !== '' || $sort !== 'newest'): ?>
                <a class="btn btn-ghost btn-sm" href="archive.php">Clear filters</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-secondary btn-sm">Apply filters</button>
        </div>
    </div>
</form>

<?php if (empty($tasks)): ?>
    <div class="empty-state">
        <?php if ($search !== ''): ?>
            <p>No archived tasks match your search. Clear filters to view the full archive.</p>
            <a class="btn btn-secondary" href="archive.php">Clear filters</a>
        <?php else: ?>
            <p>No archived tasks. Archive finished tasks from the main list to keep them here.</p>
            <a class="btn btn-secondary" href="tasks.php">View active tasks</a>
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
                    $prioritySlug = strtolower((string)$task['priority_level']);
                    $tagNames = $task['tag_list'] !== null && $task['tag_list'] !== ''
                        ? explode(',', (string)$task['tag_list'])
                        : [];
                    ?>
                    <tr>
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
                            <?= e($task['status_name']) ?>
                        </td>

                        <td data-label="Due date">
                            <?php if (empty($task['due_date'])): ?>
                                <span class="due-none">No date</span>
                            <?php else: ?>
                                <span class="date-muted"><?= e((string)$task['due_date']) ?></span>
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
                                <form method="POST" action="../actions/task_archive.php">
                                    <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                                    <input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>">
                                    <input type="hidden" name="mode" value="restore">
                                    <button type="submit" class="btn btn-secondary btn-sm">Restore</button>
                                </form>
                                <form method="POST" action="../actions/task_delete.php" data-confirm="Delete this task permanently?">
                                    <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                                    <input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>">
                                    <input type="hidden" name="view" value="archive">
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
