<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Repository;

use EduEvent\Modules\Events\Model\Event;
use EduEvent\Modules\Events\Model\EventStatus;
use PDO;

/** MySQL implementation. The only class of Module 2 that contains SQL for events. */
final class EventRepository implements EventRepositoryInterface
{
    private const SELECT = "SELECT e.id, e.organizer_id, e.category_id, e.title, e.description, e.presenter,
                                   e.venue, e.starts_at, e.ends_at, e.capacity, e.status, e.created_at, e.updated_at,
                                   c.name AS category,
                                   CONCAT(u.first_name, ' ', u.last_name) AS organizer
                            FROM events e
                            JOIN categories c ON c.id = e.category_id
                            JOIN users u ON u.id = e.organizer_id";

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(int $id): ?Event
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE e.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Event::fromRow($row) : null;
    }

    public function findByOrganizer(int $organizerId, ?EventStatus $status = null): array
    {
        $sql = self::SELECT . ' WHERE e.organizer_id = :organizer_id';
        $params = ['organizer_id' => $organizerId];
        if ($status !== null) {
            $sql .= ' AND e.status = :status';
            $params['status'] = $status->value;
        }
        return $this->fetchEvents($sql . ' ORDER BY e.starts_at ASC, e.id ASC', $params);
    }

    public function findAll(?EventStatus $status = null): array
    {
        $sql = self::SELECT;
        $params = [];
        if ($status !== null) {
            $sql .= ' WHERE e.status = :status';
            $params['status'] = $status->value;
        }
        return $this->fetchEvents($sql . ' ORDER BY e.starts_at ASC, e.id ASC', $params);
    }

    public function insert(Event $event): Event
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO events (organizer_id, category_id, title, description, presenter, venue,
                                 starts_at, ends_at, capacity, status)
             VALUES (:organizer_id, :category_id, :title, :description, :presenter, :venue,
                     :starts_at, :ends_at, :capacity, :status)'
        );
        $stmt->execute($this->columns($event) + ['organizer_id' => $event->organizerId()]);
        $id = (int) $this->pdo->lastInsertId();

        // Re-read so the response contains the joined names and the timestamps set by MySQL.
        return $this->findById($id) ?? $event->withId($id);
    }

    public function update(Event $event): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE events
             SET category_id = :category_id, title = :title, description = :description,
                 presenter = :presenter, venue = :venue, starts_at = :starts_at, ends_at = :ends_at,
                 capacity = :capacity, status = :status
             WHERE id = :id'
        );
        $stmt->execute($this->columns($event) + ['id' => $event->id()]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM events WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** @return array<string, mixed> */
    private function columns(Event $event): array
    {
        return [
            'category_id' => $event->categoryId(),
            'title' => $event->title(),
            'description' => $event->description(),
            'presenter' => $event->presenter(),
            'venue' => $event->venue(),
            'starts_at' => $event->startsAt()->format(Event::DATETIME_FORMAT),
            'ends_at' => $event->endsAt()->format(Event::DATETIME_FORMAT),
            'capacity' => $event->capacity(),
            'status' => $event->status()->value,
        ];
    }

    /**
     * @param array<string, mixed> $params
     * @return list<Event>
     */
    private function fetchEvents(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return array_map(
            static fn (array $row): Event => Event::fromRow($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }
}
