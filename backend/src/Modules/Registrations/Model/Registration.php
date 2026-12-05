<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Model;

use LogicException;

/** One registration of one user for one event, and its own status rules. */
final class Registration
{
    private function __construct(
        private readonly int $id,
        private readonly int $userId,
        private readonly int $eventId,
        private RegistrationStatus $status,
        private readonly ?string $createdAt,
    ) {
    }

    /** @param array<string, mixed> $row a row of the registrations table */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['user_id'],
            (int) $row['event_id'],
            RegistrationStatus::from((string) $row['status']),
            isset($row['created_at']) ? (string) $row['created_at'] : null,
        );
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->userId === $userId;
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    /** Waitlisted -> Confirmed (promotion from the waiting list). */
    public function confirm(): void
    {
        if ($this->status !== RegistrationStatus::Waitlisted) {
            throw new LogicException('Only a waitlisted registration can be confirmed.');
        }
        $this->status = RegistrationStatus::Confirmed;
    }

    /** Confirmed or Waitlisted -> Cancelled. */
    public function cancel(): void
    {
        if (!$this->isActive()) {
            throw new LogicException('The registration is already cancelled.');
        }
        $this->status = RegistrationStatus::Cancelled;
    }

    public function id(): int { return $this->id; }
    public function userId(): int { return $this->userId; }
    public function eventId(): int { return $this->eventId; }
    public function status(): RegistrationStatus { return $this->status; }
    public function createdAt(): ?string { return $this->createdAt; }

    /**
     * @param int|null $position place in the waiting list (1 = next to be promoted), only for waitlisted
     * @return array<string, mixed>
     */
    public function toArray(?int $position = null): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'event_id' => $this->eventId,
            'status' => $this->status->value,
            'position' => $this->status === RegistrationStatus::Waitlisted ? $position : null,
            'created_at' => $this->createdAt,
        ];
    }
}
