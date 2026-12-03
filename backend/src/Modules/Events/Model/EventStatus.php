<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Model;

/**
 * Event life cycle (FR-E2), same values as the events.status column:
 *
 *   Draft ──publish──> Published ──archive──> Archived
 *                          └──────cancel────> Cancelled
 *
 * Cancelled and Archived are terminal (read-only). Only Draft can be deleted (FR-E4).
 */
enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Cancelled = 'cancelled';
    case Archived = 'archived';

    /** @return list<EventStatus> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Published],
            self::Published => [self::Cancelled, self::Archived],
            self::Cancelled, self::Archived => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** Draft and Published events can be edited; Cancelled and Archived are read-only. */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Published;
    }

    public function isDeletable(): bool
    {
        return $this === self::Draft;
    }
}
