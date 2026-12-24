<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Tag
{
    private int $tagId;
    private string $tagName;

    public function __construct(int $tagId = 0, string $tagName = '')
    {
        $this->tagId = $tagId;
        $this->tagName = $tagName;
    }

    public function getId(): int
    {
        return $this->tagId;
    }

    public function getName(): string
    {
        return $this->tagName;
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $sql = '
            SELECT tg.tag_id, tg.tag_name, COUNT(t.task_id) AS active_count
            FROM tag tg
            LEFT JOIN task_tag tt ON tg.tag_id = tt.tag_id
            LEFT JOIN task t ON tt.task_id = t.task_id AND t.is_archived = 0
            GROUP BY tg.tag_id, tg.tag_name
            ORDER BY tg.tag_name ASC
        ';
        return $pdo->query($sql)->fetchAll();
    }

    public static function getTagIdsByTask(int $taskId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT tag_id FROM task_tag WHERE task_id = :task_id ORDER BY tag_id ASC');
        $stmt->bindValue(':task_id', $taskId, PDO::PARAM_INT);
        $stmt->execute();
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function createIfNotExists(string $rawName): int
    {
        $name = mb_strtolower(trim($rawName));
        if ($name === '' || mb_strlen($name) > 50) {
            return 0;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT tag_id FROM tag WHERE LOWER(tag_name) = :name LIMIT 1');
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->execute();
        $existing = $stmt->fetchColumn();

        if ($existing !== false) {
            return (int)$existing;
        }

        $insert = $pdo->prepare('INSERT INTO tag (tag_name) VALUES (:name)');
        $insert->bindValue(':name', $name, PDO::PARAM_STR);
        $insert->execute();
        return (int)$pdo->lastInsertId();
    }

    public static function syncTaskTags(PDO $pdo, int $taskId, array $tagIds): void
    {
        $del = $pdo->prepare('DELETE FROM task_tag WHERE task_id = :task_id');
        $del->bindValue(':task_id', $taskId, PDO::PARAM_INT);
        $del->execute();

        $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $tagIds), fn(int $id): bool => $id > 0)));
        if (empty($uniqueIds)) {
            return;
        }

        $ins = $pdo->prepare('INSERT IGNORE INTO task_tag (task_id, tag_id) VALUES (:task_id, :tag_id)');
        foreach ($uniqueIds as $tagId) {
            $ins->bindValue(':task_id', $taskId, PDO::PARAM_INT);
            $ins->bindValue(':tag_id', $tagId, PDO::PARAM_INT);
            $ins->execute();
        }
    }
}
