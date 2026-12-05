<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Model;

use DateTimeImmutable;
use EduEvent\Modules\Events\Model\EventStatus;

/** What Module 4 needs to know about an event (IEventProvider -> EventInfo in the design). */
final class EventInfo
{
    public function __construct(
        public readonly int $id,
        public readonly int $organizerId,
        public readonly EventStatus $status,
        public readonly DateTimeImmutable $startsAt,
        public readonly int $capacity,
    ) {
    }
}
