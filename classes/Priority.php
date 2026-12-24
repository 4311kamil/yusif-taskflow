<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Priority
{
    private int $priorityId;
    private string $priorityLevel;

    public function __construct(int $priorityId = 0, string $priorityLevel = '')
    {
        $this->priorityId = $priorityId;
        $this->priorityLevel = $priorityLevel;
    }

    public function getId(): int
    {
        return $this->priorityId;
    }

    public function getLevel(): string
    {
        return $this->priorityLevel;
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT priority_id, priority_level FROM priority ORDER BY priority_id ASC');
        return $stmt->fetchAll();
    }

    public static function findById(int $priorityId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT priority_id, priority_level FROM priority WHERE priority_id = :id');
        $stmt->bindValue(':id', $priorityId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function exists(int $priorityId): bool
    {
        return self::findById($priorityId) !== null;
    }
}
