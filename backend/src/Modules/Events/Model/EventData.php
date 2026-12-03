<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Model;

use DateTimeImmutable;

/**
 * The editable fields of an event, already validated and converted by EventValidator.
 * Used to create a new event and to update an existing one.
 */
final class EventData
{
    public function __construct(
        public readonly string $title,
        public readonly ?string $description,
        public readonly ?string $presenter,
        public readonly string $venue,
        public readonly DateTimeImmutable $startsAt,
        public readonly DateTimeImmutable $endsAt,
        public readonly int $capacity,
        public readonly int $categoryId,
    ) {
    }
}
