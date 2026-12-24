<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Status
{
    private int $statusId;
    private string $statusName;

    public function __construct(int $statusId = 0, string $statusName = '')
    {
        $this->statusId = $statusId;
        $this->statusName = $statusName;
    }

    public function getId(): int
    {
        return $this->statusId;
    }

    public function getName(): string
    {
        return $this->statusName;
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT status_id, status_name FROM status ORDER BY status_id ASC');
        return $stmt->fetchAll();
    }

    public static function findById(int $statusId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT status_id, status_name FROM status WHERE status_id = :id');
        $stmt->bindValue(':id', $statusId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function exists(int $statusId): bool
    {
        return self::findById($statusId) !== null;
    }
}
