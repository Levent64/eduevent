<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Repository;

use EduEvent\Modules\Events\Exception\ConflictException;
use EduEvent\Modules\Registrations\Model\Registration;
use EduEvent\Modules\Registrations\Model\RegistrationStatus;
use PDO;
use PDOException;
use Throwable;

/** MySQL implementation. The only class of Module 4 that contains SQL for registrations. */
final class RegistrationRepository implements RegistrationRepositoryInterface
{
    private const SELECT = 'SELECT id, user_id, event_id, status, created_at FROM registrations';
    private const ORDER = ' ORDER BY created_at ASC, id ASC';
    private const MYSQL_DUPLICATE_KEY = 1062;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function transaction(callable $work): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $work();
        }
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function insert(int $userId, int $eventId, RegistrationStatus $status): Registration
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO registrations (user_id, event_id, status) VALUES (:user_id, :event_id, :status)'
        );
        try {
            $stmt->execute(['user_id' => $userId, 'event_id' => $eventId, 'status' => $status->value]);
        } catch (PDOException $e) {
            // Safety net: the unique key uq_reg_one_active also blocks duplicates (FR3).
            if ((int) ($e->errorInfo[1] ?? 0) === self::MYSQL_DUPLICATE_KEY) {
                throw new ConflictException('You already have an active registration for this event.');
            }
            throw $e;
        }
        // Re-read so the object contains the timestamp set by MySQL.
        return $this->findById((int) $this->pdo->lastInsertId())
            ?? Registration::fromRow([
                'id' => $this->pdo->lastInsertId(), 'user_id' => $userId,
                'event_id' => $eventId, 'status' => $status->value,
            ]);
    }

    public function update(Registration $registration): void
    {
        $stmt = $this->pdo->prepare('UPDATE registrations SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $registration->status()->value, 'id' => $registration->id()]);
    }

    public function findById(int $id): ?Registration
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Registration::fromRow($row) : null;
    }

    public function findActiveByUserAndEvent(int $userId, int $eventId): ?Registration
    {
        $stmt = $this->pdo->prepare(
            self::SELECT . " WHERE user_id = :user_id AND event_id = :event_id AND status <> 'cancelled' LIMIT 1"
        );
        $stmt->execute(['user_id' => $userId, 'event_id' => $eventId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Registration::fromRow($row) : null;
    }

    public function countByStatus(int $eventId, RegistrationStatus $status): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM registrations WHERE event_id = :event_id AND status = :status'
        );
        $stmt->execute(['event_id' => $eventId, 'status' => $status->value]);
        return (int) $stmt->fetchColumn();
    }

    public function listByEvent(int $eventId, RegistrationStatus $status): array
    {
        return $this->fetchAll(
            self::SELECT . ' WHERE event_id = :event_id AND status = :status' . self::ORDER,
            ['event_id' => $eventId, 'status' => $status->value]
        );
    }

    public function listByUser(int $userId, ?RegistrationStatus $status = null): array
    {
        if ($status === null) {
            return $this->fetchAll(
                self::SELECT . " WHERE user_id = :user_id AND status <> 'cancelled'" . self::ORDER,
                ['user_id' => $userId]
            );
        }
        return $this->fetchAll(
            self::SELECT . ' WHERE user_id = :user_id AND status = :status' . self::ORDER,
            ['user_id' => $userId, 'status' => $status->value]
        );
    }

    /**
     * @param array<string, mixed> $params
     * @return list<Registration>
     */
    private function fetchAll(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return array_map(
            static fn (array $row): Registration => Registration::fromRow($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }
}
