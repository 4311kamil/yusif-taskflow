<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Task.php';

function csv_safe(string $value): string
{
    if ($value !== '' && strpbrk($value[0], "=+-@\t\r") !== false) {
        return "'" . $value;
    }
    return $value;
}

$isArchived = ($_GET['view'] ?? '') === 'archive';
$filters = [
    'search' => trim((string)($_GET['search'] ?? '')),
    'status' => (int)($_GET['status'] ?? 0),
    'priority' => (int)($_GET['priority'] ?? 0),
    'tag' => (int)($_GET['tag'] ?? 0),
    'due' => (string)($_GET['due'] ?? ''),
    'sort' => (string)($_GET['sort'] ?? 'due_asc'),
];

$tasks = Task::getFiltered($filters, $isArchived);

$filename = $isArchived ? 'taskflow-archive.csv' : 'taskflow-tasks.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
if ($out === false) {
    exit('Could not open output stream.');
}

// UTF-8 BOM for Excel compatibility
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, ['ID', 'Title', 'Description', 'Priority', 'Status', 'Due date', 'Created', 'Tags'], ',', '"', '');

foreach ($tasks as $task) {
    fputcsv($out, [
        (int)$task['task_id'],
        csv_safe((string)$task['task_title']),
        csv_safe((string)($task['description'] ?? '')),
        csv_safe((string)$task['priority_level']),
        csv_safe((string)$task['status_name']),
        (string)($task['due_date'] ?? ''),
        (string)$task['created_at'],
        csv_safe((string)($task['tag_list'] ?? '')),
    ], ',', '"', '');
}

fclose($out);
exit;
