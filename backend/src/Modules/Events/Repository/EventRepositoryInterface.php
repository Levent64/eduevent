<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Repository;

use EduEvent\Modules\Events\Model\Event;
use EduEvent\Modules\Events\Model\EventStatus;

/** Data access for events. EventService only knows this interface, so tests can use a fake. */
interface EventRepositoryInterface
{
    public function findById(int $id): ?Event;

    /** @return list<Event> events of one organizer, ordered by start date */
    public function findByOrganizer(int $organizerId, ?EventStatus $status = null): array;

    /** @return list<Event> all events (administrator view), ordered by start date */
    public function findAll(?EventStatus $status = null): array;

    /** Inserts the event and returns it with its new id. */
    public function insert(Event $event): Event;

    public function update(Event $event): void;

    public function delete(int $id): void;
}
