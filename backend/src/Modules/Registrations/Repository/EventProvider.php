<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Repository;

use DateTimeImmutable;
use EduEvent\Modules\Events\Model\EventStatus;
use EduEvent\Modules\Registrations\Model\EventInfo;
use PDO;

/** MySQL implementation: reads the events table owned by Module 2 (never writes to it). */
final class EventProvider implements EventProviderInterface
{
    private const SELECT = 'SELECT id, organizer_id, status, starts_at, capacity FROM events WHERE id = :id';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(int $eventId): ?EventInfo
    {
        return $this->fetch(self::SELECT, $eventId);
    }

    public function findForUpdate(int $eventId): ?EventInfo
    {
        return $this->fetch(self::SELECT . ' FOR UPDATE', $eventId);
    }

    private function fetch(string $sql, int $eventId): ?EventInfo
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $eventId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        return new EventInfo(
            (int) $row['id'],
            (int) $row['organizer_id'],
            EventStatus::from((string) $row['status']),
            new DateTimeImmutable((string) $row['starts_at']),
            (int) $row['capacity'],
        );
    }
}
