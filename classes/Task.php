<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Priority.php';
require_once __DIR__ . '/Status.php';
require_once __DIR__ . '/Tag.php';

class Task
{
    public const STATUS_PENDING = 1;
    public const STATUS_IN_PROGRESS = 2;
    public const STATUS_COMPLETED = 3;
    public const STATUS_CANCELLED = 4;

    private int $taskId;
    private string $taskTitle;
    private ?string $description;
    private ?string $dueDate;
    private string $createdAt;
    private int $priorityId;
    private int $statusId;
    private bool $isArchived;

    public function __construct(
        int $taskId = 0,
        string $taskTitle = '',
        ?string $description = null,
        ?string $dueDate = null,
        string $createdAt = '',
        int $priorityId = 3,
        int $statusId = self::STATUS_PENDING,
        bool $isArchived = false
    ) {
        $this->taskId = $taskId;
        $this->taskTitle = $taskTitle;
        $this->description = $description;
        $this->dueDate = $dueDate;
        $this->createdAt = $createdAt !== '' ? $createdAt : date('Y-m-d');
        $this->priorityId = $priorityId;
        $this->statusId = $statusId;
        $this->isArchived = $isArchived;
    }

    public function getId(): int { return $this->taskId; }
    public function getTitle(): string { return $this->taskTitle; }
    public function getDescription(): ?string { return $this->description; }
    public function getDueDate(): ?string { return $this->dueDate; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getPriorityId(): int { return $this->priorityId; }
    public function getStatusId(): int { return $this->statusId; }
    public function isArchived(): bool { return $this->isArchived; }

    public static function getFiltered(array $filters = [], bool $archived = false): array
    {
        $pdo = Database::getConnection();
        $params = [];
        $where = ' WHERE t.is_archived = :is_archived';
        $params[':is_archived'] = [$archived ? 1 : 0, PDO::PARAM_INT];

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where .= ' AND (t.task_title LIKE :search_title OR COALESCE(t.description, "") LIKE :search_desc)';
            $params[':search_title'] = [$like, PDO::PARAM_STR];
            $params[':search_desc'] = [$like, PDO::PARAM_STR];
        }

        if (!empty($filters['status'])) {
            $where .= ' AND t.status_id = :status_id';
            $params[':status_id'] = [(int)$filters['status'], PDO::PARAM_INT];
        }

        if (!empty($filters['priority'])) {
            $where .= ' AND t.priority_id = :priority_id';
            $params[':priority_id'] = [(int)$filters['priority'], PDO::PARAM_INT];
        }

        if (!empty($filters['tag'])) {
            $where .= ' AND EXISTS (SELECT 1 FROM task_tag tf WHERE tf.task_id = t.task_id AND tf.tag_id = :tag_id)';
            $params[':tag_id'] = [(int)$filters['tag'], PDO::PARAM_INT];
        }

        $dueState = (string)($filters['due'] ?? '');
        if ($dueState === 'overdue') {
            $where .= ' AND t.due_date IS NOT NULL AND t.due_date < CURDATE() AND t.status_id NOT IN (3, 4)';
        } elseif ($dueState === 'upcoming') {
            $where .= ' AND t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY) AND t.status_id NOT IN (3, 4)';
        } elseif ($dueState === 'none') {
            $where .= ' AND t.due_date IS NULL';
        }

        $sortMap = [
            'due_asc' => 't.due_date IS NULL ASC, t.due_date ASC, t.priority_id ASC, t.task_id DESC',
            'due_desc' => 't.due_date IS NULL ASC, t.due_date DESC, t.priority_id ASC',
            'priority_high' => 't.priority_id ASC, t.due_date IS NULL ASC, t.due_date ASC',
            'priority_low' => 't.priority_id DESC, t.task_id DESC',
            'newest' => 't.task_id DESC',
            'oldest' => 't.task_id ASC',
            'title_asc' => 't.task_title ASC',
        ];
        $sortKey = (string)($filters['sort'] ?? 'due_asc');
        $orderBy = $sortMap[$sortKey] ?? $sortMap['due_asc'];

        $sql = "
            SELECT
                t.task_id,
                t.task_title,
                t.description,
                t.due_date,
                t.created_at,
                t.updated_at,
                t.is_archived,
                t.priority_id,
                t.status_id,
                p.priority_level,
                s.status_name,
                GROUP_CONCAT(DISTINCT tg.tag_name ORDER BY tg.tag_name ASC SEPARATOR ',') AS tag_list
            FROM task t
            INNER JOIN priority p ON t.priority_id = p.priority_id
            INNER JOIN status s ON t.status_id = s.status_id
            LEFT JOIN task_tag tt ON t.task_id = tt.task_id
            LEFT JOIN tag tg ON tt.tag_id = tg.tag_id
            {$where}
            GROUP BY
                t.task_id, t.task_title, t.description, t.due_date,
                t.created_at, t.updated_at, t.is_archived,
                t.priority_id, t.status_id, p.priority_level, s.status_name
            ORDER BY {$orderBy}
        ";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => [$value, $type]) {
            $stmt->bindValue($key, $value, $type);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function findById(int $taskId): ?array
    {
        $pdo = Database::getConnection();
        $sql = '
            SELECT
                t.task_id, t.task_title, t.description, t.due_date,
                t.created_at, t.updated_at, t.is_archived,
                t.priority_id, t.status_id,
                p.priority_level, s.status_name
            FROM task t
            INNER JOIN priority p ON t.priority_id = p.priority_id
            INNER JOIN status s ON t.status_id = s.status_id
            WHERE t.task_id = :task_id
            LIMIT 1
        ';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':task_id', $taskId, PDO::PARAM_INT);
        $stmt->execute();
        $task = $stmt->fetch();

        if (!$task) {
            return null;
        }

        $task['tag_ids'] = Tag::getTagIdsByTask($taskId);
        return $task;
    }

    public static function create(array $data, array $tagIds): int
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $sql = '
                INSERT INTO task (task_title, description, due_date, created_at, priority_id, status_id)
                VALUES (:task_title, :description, :due_date, :created_at, :priority_id, :status_id)
            ';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':task_title', $data['task_title'], PDO::PARAM_STR);
            $stmt->bindValue(
                ':description',
                $data['description'],
                $data['description'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(
                ':due_date',
                $data['due_date'],
                $data['due_date'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(':created_at', $data['created_at'], PDO::PARAM_STR);
            $stmt->bindValue(':priority_id', (int)$data['priority_id'], PDO::PARAM_INT);
            $stmt->bindValue(':status_id', (int)$data['status_id'], PDO::PARAM_INT);
            $stmt->execute();

            $taskId = (int)$pdo->lastInsertId();
            Tag::syncTaskTags($pdo, $taskId, $tagIds);
            $pdo->commit();
            return $taskId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function update(int $taskId, array $data, array $tagIds): bool
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $sql = '
                UPDATE task
                SET task_title = :task_title,
                    description = :description,
                    due_date = :due_date,
                    priority_id = :priority_id,
                    status_id = :status_id
                WHERE task_id = :task_id
            ';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':task_title', $data['task_title'], PDO::PARAM_STR);
            $stmt->bindValue(
                ':description',
                $data['description'],
                $data['description'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(
                ':due_date',
                $data['due_date'],
                $data['due_date'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(':priority_id', (int)$data['priority_id'], PDO::PARAM_INT);
            $stmt->bindValue(':status_id', (int)$data['status_id'], PDO::PARAM_INT);
            $stmt->bindValue(':task_id', $taskId, PDO::PARAM_INT);
            $stmt->execute();

            Tag::syncTaskTags($pdo, $taskId, $tagIds);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function updateStatus(int $taskId, int $statusId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE task SET status_id = :status_id WHERE task_id = :task_id');
        $stmt->bindValue(':status_id', $statusId, PDO::PARAM_INT);
        $stmt->bindValue(':task_id', $taskId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public static function setArchived(int $taskId, bool $archived): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE task SET is_archived = :is_archived WHERE task_id = :task_id');
        $stmt->bindValue(':is_archived', $archived ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':task_id', $taskId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public static function delete(int $taskId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM task WHERE task_id = :task_id');
        $stmt->bindValue(':task_id', $taskId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public static function getSummaryCounts(): array
    {
        $pdo = Database::getConnection();
        $sql = '
            SELECT
                SUM(CASE WHEN is_archived = 0 THEN 1 ELSE 0 END) AS total_active,
                SUM(CASE WHEN is_archived = 0 AND status_id = 1 THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN is_archived = 0 AND status_id = 2 THEN 1 ELSE 0 END) AS in_progress,
                SUM(CASE WHEN is_archived = 0 AND status_id = 3 THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN is_archived = 0 AND status_id = 4 THEN 1 ELSE 0 END) AS cancelled,
                SUM(CASE WHEN is_archived = 0 AND due_date IS NOT NULL AND due_date < CURDATE() AND status_id NOT IN (3, 4) THEN 1 ELSE 0 END) AS overdue,
                SUM(CASE WHEN is_archived = 0 AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY) AND status_id NOT IN (3, 4) THEN 1 ELSE 0 END) AS upcoming,
                SUM(CASE WHEN is_archived = 1 THEN 1 ELSE 0 END) AS archived
            FROM task
        ';
        $row = $pdo->query($sql)->fetch() ?: [];

        $counts = [
            'total_active' => (int)($row['total_active'] ?? 0),
            'pending' => (int)($row['pending'] ?? 0),
            'in_progress' => (int)($row['in_progress'] ?? 0),
            'completed' => (int)($row['completed'] ?? 0),
            'cancelled' => (int)($row['cancelled'] ?? 0),
            'overdue' => (int)($row['overdue'] ?? 0),
            'upcoming' => (int)($row['upcoming'] ?? 0),
            'archived' => (int)($row['archived'] ?? 0),
        ];

        $counts['completion_rate'] = $counts['total_active'] > 0
            ? (int)round(($counts['completed'] / $counts['total_active']) * 100)
            : 0;

        return $counts;
    }

    private static function buildStatsWhere(array $filters, array &$params): string
    {
        $where = ' WHERE t.is_archived = 0';

        $dateFrom = trim((string)($filters['date_from'] ?? ''));
        if ($dateFrom !== '' && is_valid_date($dateFrom)) {
            $where .= ' AND t.created_at >= :date_from';
            $params[':date_from'] = [$dateFrom, PDO::PARAM_STR];
        }

        $dateTo = trim((string)($filters['date_to'] ?? ''));
        if ($dateTo !== '' && is_valid_date($dateTo)) {
            $where .= ' AND t.created_at <= :date_to';
            $params[':date_to'] = [$dateTo, PDO::PARAM_STR];
        }

        if (!empty($filters['status'])) {
            $where .= ' AND t.status_id = :status_id';
            $params[':status_id'] = [(int)$filters['status'], PDO::PARAM_INT];
        }

        if (!empty($filters['priority'])) {
            $where .= ' AND t.priority_id = :priority_id';
            $params[':priority_id'] = [(int)$filters['priority'], PDO::PARAM_INT];
        }

        if (!empty($filters['tag'])) {
            $where .= ' AND EXISTS (SELECT 1 FROM task_tag tf WHERE tf.task_id = t.task_id AND tf.tag_id = :tag_id)';
            $params[':tag_id'] = [(int)$filters['tag'], PDO::PARAM_INT];
        }

        return $where;
    }

    private static function bindParams(PDOStatement $stmt, array $params): void
    {
        foreach ($params as $key => [$value, $type]) {
            $stmt->bindValue($key, $value, $type);
        }
    }

    public static function getFilteredStats(array $filters = []): array
    {
        $pdo = Database::getConnection();
        $params = [];
        $where = self::buildStatsWhere($filters, $params);

        // Summary KPIs
        $summarySql = "
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN t.status_id = 3 THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN t.due_date IS NOT NULL AND t.due_date < CURDATE() AND t.status_id NOT IN (3, 4) THEN 1 ELSE 0 END) AS overdue,
                SUM(CASE WHEN t.status_id IN (1, 2) THEN 1 ELSE 0 END) AS open_tasks
            FROM task t {$where}
        ";
        $stmt = $pdo->prepare($summarySql);
        self::bindParams($stmt, $params);
        $stmt->execute();
        $raw = $stmt->fetch() ?: [];

        $total = (int)($raw['total'] ?? 0);
        $completed = (int)($raw['completed'] ?? 0);
        $summary = [
            'total' => $total,
            'completed' => $completed,
            'overdue' => (int)($raw['overdue'] ?? 0),
            'open_tasks' => (int)($raw['open_tasks'] ?? 0),
            'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0.0,
        ];

        // By status (keep all statuses ordered even when 0)
        $statusSql = "SELECT t.status_id, COUNT(*) AS total FROM task t {$where} GROUP BY t.status_id";
        $stmt = $pdo->prepare($statusSql);
        self::bindParams($stmt, $params);
        $stmt->execute();
        $statusCounts = [];
        foreach ($stmt->fetchAll() as $row) {
            $statusCounts[(int)$row['status_id']] = (int)$row['total'];
        }
        $byStatus = [];
        foreach (Status::getAll() as $s) {
            $byStatus[] = [
                'label' => $s['status_name'],
                'total' => $statusCounts[(int)$s['status_id']] ?? 0,
            ];
        }

        // By priority (keep Critical -> Optional order even when 0)
        $prioSql = "SELECT t.priority_id, COUNT(*) AS total FROM task t {$where} GROUP BY t.priority_id";
        $stmt = $pdo->prepare($prioSql);
        self::bindParams($stmt, $params);
        $stmt->execute();
        $prioCounts = [];
        foreach ($stmt->fetchAll() as $row) {
            $prioCounts[(int)$row['priority_id']] = (int)$row['total'];
        }
        $byPriority = [];
        foreach (Priority::getAll() as $p) {
            $byPriority[] = [
                'label' => $p['priority_level'],
                'total' => $prioCounts[(int)$p['priority_id']] ?? 0,
            ];
        }

        // By tag (many-to-many JOIN + GROUP BY)
        $tagSql = "
            SELECT tg.tag_name AS label, COUNT(DISTINCT t.task_id) AS total
            FROM task t
            INNER JOIN task_tag tt ON t.task_id = tt.task_id
            INNER JOIN tag tg ON tt.tag_id = tg.tag_id
            {$where}
            GROUP BY tg.tag_id, tg.tag_name
            ORDER BY total DESC, tg.tag_name ASC
        ";
        $stmt = $pdo->prepare($tagSql);
        self::bindParams($stmt, $params);
        $stmt->execute();
        $byTag = array_map(
            fn(array $r): array => ['label' => $r['label'], 'total' => (int)$r['total']],
            $stmt->fetchAll()
        );

        // Monthly productivity (created vs completed)
        $monthSql = "
            SELECT
                DATE_FORMAT(t.created_at, '%Y-%m') AS label,
                COUNT(*) AS created_count,
                SUM(CASE WHEN t.status_id = 3 THEN 1 ELSE 0 END) AS completed_count
            FROM task t
            {$where}
            GROUP BY DATE_FORMAT(t.created_at, '%Y-%m')
            ORDER BY label ASC
        ";
        $stmt = $pdo->prepare($monthSql);
        self::bindParams($stmt, $params);
        $stmt->execute();
        $byMonth = array_map(
            fn(array $r): array => [
                'label' => $r['label'],
                'created' => (int)$r['created_count'],
                'completed' => (int)$r['completed_count'],
            ],
            $stmt->fetchAll()
        );

        return [
            'summary' => $summary,
            'by_status' => $byStatus,
            'by_priority' => $byPriority,
            'by_tag' => $byTag,
            'by_month' => $byMonth,
        ];
    }
}
