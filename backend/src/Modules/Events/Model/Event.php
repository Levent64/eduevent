<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Model;

use DateTimeImmutable;
use LogicException;

/**
 * An event and its own rules: who owns it and which status changes are allowed.
 * The JSON shape (toArray) uses the same field names as the Module 3 catalogue API,
 * so the frontend can share one Event type. The organizer's e-mail is never exposed.
 */
final class Event
{
    public const DATETIME_FORMAT = 'Y-m-d H:i:s';

    private function __construct(
        private ?int $id,
        private int $organizerId,
        private int $categoryId,
        private string $title,
        private ?string $description,
        private ?string $presenter,
        private string $venue,
        private DateTimeImmutable $startsAt,
        private DateTimeImmutable $endsAt,
        private int $capacity,
        private EventStatus $status,
        private ?string $categoryName = null,
        private ?string $organizerName = null,
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
    ) {
    }

    /** A new event always starts as a Draft (FR-E2). */
    public static function createDraft(EventData $data, int $organizerId): self
    {
        return new self(
            null,
            $organizerId,
            $data->categoryId,
            $data->title,
            $data->description,
            $data->presenter,
            $data->venue,
            $data->startsAt,
            $data->endsAt,
            $data->capacity,
            EventStatus::Draft,
        );
    }

    /** @param array<string, mixed> $row a row of the events table (+ optional joined columns) */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['organizer_id'],
            (int) $row['category_id'],
            (string) $row['title'],
            $row['description'] ?? null,
            $row['presenter'] ?? null,
            (string) $row['venue'],
            new DateTimeImmutable((string) $row['starts_at']),
            new DateTimeImmutable((string) $row['ends_at']),
            (int) $row['capacity'],
            EventStatus::from((string) $row['status']),
            $row['category'] ?? null,
            $row['organizer'] ?? null,
            $row['created_at'] ?? null,
            $row['updated_at'] ?? null,
        );
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->organizerId === $userId;
    }

    public function canTransitionTo(EventStatus $target): bool
    {
        return $this->status->canTransitionTo($target);
    }

    public function transitionTo(EventStatus $target): void
    {
        if (!$this->canTransitionTo($target)) {
            throw new LogicException(sprintf(
                'Transition %s -> %s is not allowed.',
                $this->status->value,
                $target->value
            ));
        }
        $this->status = $target;
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function applyData(EventData $data): void
    {
        if (!$this->isEditable()) {
            throw new LogicException('A ' . $this->status->value . ' event cannot be edited.');
        }
        $this->title = $data->title;
        $this->description = $data->description;
        $this->presenter = $data->presenter;
        $this->venue = $data->venue;
        $this->startsAt = $data->startsAt;
        $this->endsAt = $data->endsAt;
        $this->capacity = $data->capacity;
        $this->categoryId = $data->categoryId;
    }

    public function withId(int $id): self
    {
        $copy = clone $this;
        $copy->id = $id;
        return $copy;
    }

    public function id(): ?int { return $this->id; }
    public function organizerId(): int { return $this->organizerId; }
    public function categoryId(): int { return $this->categoryId; }
    public function title(): string { return $this->title; }
    public function description(): ?string { return $this->description; }
    public function presenter(): ?string { return $this->presenter; }
    public function venue(): string { return $this->venue; }
    public function startsAt(): DateTimeImmutable { return $this->startsAt; }
    public function endsAt(): DateTimeImmutable { return $this->endsAt; }
    public function capacity(): int { return $this->capacity; }
    public function status(): EventStatus { return $this->status; }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'presenter' => $this->presenter,
            'venue' => $this->venue,
            'starts_at' => $this->startsAt->format(self::DATETIME_FORMAT),
            'ends_at' => $this->endsAt->format(self::DATETIME_FORMAT),
            'capacity' => $this->capacity,
            'status' => $this->status->value,
            'category_id' => $this->categoryId,
            'category' => $this->categoryName,
            'organizer_id' => $this->organizerId,
            'organizer' => $this->organizerName,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'allowed_transitions' => array_map(
                static fn (EventStatus $s): string => $s->value,
                $this->status->allowedTransitions()
            ),
            'editable' => $this->isEditable(),
            'deletable' => $this->status->isDeletable(),
        ];
    }
}
