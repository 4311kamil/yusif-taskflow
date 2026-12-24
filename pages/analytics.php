<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Task.php';
require_once __DIR__ . '/../classes/Priority.php';
require_once __DIR__ . '/../classes/Status.php';
require_once __DIR__ . '/../classes/Tag.php';

$filters = [
    'date_from' => trim((string)($_GET['date_from'] ?? '')),
    'date_to' => trim((string)($_GET['date_to'] ?? '')),
    'status' => (int)($_GET['status'] ?? 0),
    'priority' => (int)($_GET['priority'] ?? 0),
    'tag' => (int)($_GET['tag'] ?? 0),
];

if ($filters['date_from'] !== '' && !is_valid_date($filters['date_from'])) {
    $filters['date_from'] = '';
}
if ($filters['date_to'] !== '' && !is_valid_date($filters['date_to'])) {
    $filters['date_to'] = '';
}

$hasActiveFilter = (
    $filters['date_from'] !== ''
    || $filters['date_to'] !== ''
    || $filters['status'] > 0
    || $filters['priority'] > 0
    || $filters['tag'] > 0
);

$navCounts = Task::getSummaryCounts();
$stats = Task::getFilteredStats($filters);
$summary = $stats['summary'];
$priorities = Priority::getAll();
$statuses = Status::getAll();
$tags = Tag::getAll();
$token = csrf_token();

$pageTitle = 'Analytics';
$loadCharts = true;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div>
        <h1 class="page-title">Analytics</h1>
        <p class="page-sub">Aggregated SQL counts across active tasks. Filter by created date, status, priority, or tag.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-secondary" onclick="window.print()">Print report</button>
        <a class="btn btn-primary" href="create_task.php">Add task</a>
    </div>
</section>

<form class="filter-bar" method="GET" action="analytics.php">
    <div class="filter-grid filter-grid-analytics">
        <div class="filter-field">
            <label for="an-from">Created from</label>
            <input type="date" id="an-from" name="date_from" value="<?= e($filters['date_from']) ?>">
        </div>

        <div class="filter-field">
            <label for="an-to">Created to</label>
            <input type="date" id="an-to" name="date_to" value="<?= e($filters['date_to']) ?>">
        </div>

        <div class="filter-field">
            <label for="an-status">Status</label>
            <select id="an-status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $s): ?>
                    <option value="<?= (int)$s['status_id'] ?>" <?= $filters['status'] === (int)$s['status_id'] ? 'selected' : '' ?>>
                        <?= e($s['status_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="an-priority">Priority</label>
            <select id="an-priority" name="priority">
                <option value="">All priorities</option>
                <?php foreach ($priorities as $p): ?>
                    <option value="<?= (int)$p['priority_id'] ?>" <?= $filters['priority'] === (int)$p['priority_id'] ? 'selected' : '' ?>>
                        <?= e($p['priority_level']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="an-tag">Tag</label>
            <select id="an-tag" name="tag">
                <option value="">All tags</option>
                <?php foreach ($tags as $tg): ?>
                    <option value="<?= (int)$tg['tag_id'] ?>" <?= $filters['tag'] === (int)$tg['tag_id'] ? 'selected' : '' ?>>
                        <?= e($tg['tag_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="filter-actions">
        <span class="result-count">
            <?= $summary['total'] ?> matching <?= $summary['total'] === 1 ? 'task' : 'tasks' ?>
        </span>
        <div class="filter-buttons">
            <?php if ($hasActiveFilter): ?>
                <a class="btn btn-ghost btn-sm" href="analytics.php">Clear filters</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-secondary btn-sm">Apply filters</button>
        </div>
    </div>
</form>

<section class="summary-panel" aria-label="Analytics summary">
    <div class="summary-strip">
        <div class="summary-cell">
            <span class="summary-value"><?= $summary['total'] ?></span>
            <span class="summary-label">Matching tasks</span>
        </div>
        <div class="summary-cell">
            <span class="summary-value"><?= $summary['open_tasks'] ?></span>
            <span class="summary-label">Open</span>
        </div>
        <div class="summary-cell">
            <span class="summary-value is-accent"><?= $summary['completed'] ?></span>
            <span class="summary-label">Completed</span>
        </div>
        <div class="summary-cell">
            <span class="summary-value <?= $summary['overdue'] > 0 ? 'is-danger' : '' ?>"><?= $summary['overdue'] ?></span>
            <span class="summary-label">Overdue</span>
        </div>
        <div class="summary-cell">
            <span class="summary-value is-accent"><?= e(number_format((float)$summary['completion_rate'], 1)) ?>%</span>
            <span class="summary-label">Completion rate</span>
        </div>
    </div>
    <div
        class="progress-track"
        role="progressbar"
        aria-valuenow="<?= (int)round((float)$summary['completion_rate']) ?>"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-label="Filtered completion rate"
    >
        <div class="progress-fill" style="width: <?= (float)$summary['completion_rate'] ?>%;"></div>
    </div>
</section>

<section class="chart-grid" aria-label="Charts">
    <article class="chart-panel">
        <div class="chart-head">
            <h2 class="chart-title">Tasks by status</h2>
            <p class="chart-sub">Count grouped by lifecycle status.</p>
        </div>
        <div class="chart-box">
            <canvas id="chart-status" aria-label="Tasks by status chart"></canvas>
        </div>
    </article>

    <article class="chart-panel">
        <div class="chart-head">
            <h2 class="chart-title">Tasks by priority</h2>
            <p class="chart-sub">Distribution from Critical to Optional.</p>
        </div>
        <div class="chart-box">
            <canvas id="chart-priority" aria-label="Tasks by priority chart"></canvas>
        </div>
    </article>

    <article class="chart-panel">
        <div class="chart-head">
            <h2 class="chart-title">Tasks by tag</h2>
            <p class="chart-sub">Many-to-many join counts per tag.</p>
        </div>
        <div class="chart-box">
            <canvas id="chart-tags" aria-label="Tasks by tag chart"></canvas>
        </div>
    </article>

    <article class="chart-panel">
        <div class="chart-head">
            <h2 class="chart-title">Monthly activity</h2>
            <p class="chart-sub">Created tasks compared with completed tasks.</p>
        </div>
        <div class="chart-box">
            <canvas id="chart-monthly" aria-label="Monthly activity chart"></canvas>
        </div>
    </article>
</section>

<section class="report-grid" aria-label="Summary tables">
    <div class="ledger-wrap">
        <table class="ledger">
            <thead>
                <tr>
                    <th scope="col">Status</th>
                    <th scope="col">Tasks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stats['by_status'] as $row): ?>
                    <tr>
                        <td data-label="Status"><?= e($row['label']) ?></td>
                        <td data-label="Tasks"><?= (int)$row['total'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="ledger-wrap">
        <table class="ledger">
            <thead>
                <tr>
                    <th scope="col">Priority</th>
                    <th scope="col">Tasks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stats['by_priority'] as $row): ?>
                    <tr>
                        <td data-label="Priority"><?= e($row['label']) ?></td>
                        <td data-label="Tasks"><?= (int)$row['total'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="tag-manage-section" aria-label="Manage tags">
    <h2>Tags</h2>
    <p>Deleting a tag removes it from every task linked to it. Tasks themselves stay intact.</p>
    <?php if (empty($tags)): ?>
        <p class="due-none">No tags yet. Add one when creating or editing a task.</p>
    <?php else: ?>
        <div class="tag-manage-list">
            <?php foreach ($tags as $tg): ?>
                <div class="tag-manage-item">
                    <span><?= e($tg['tag_name']) ?> (<?= (int)$tg['active_count'] ?>)</span>
                    <form method="POST" action="../actions/tag_delete.php" data-confirm="Delete tag &quot;<?= e($tg['tag_name']) ?>&quot; from all tasks?">
                        <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                        <input type="hidden" name="tag_id" value="<?= (int)$tg['tag_id'] ?>">
                        <button type="submit" class="tag-del-btn">Delete</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script type="application/json" id="analytics-data"><?= json_encode($stats, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
