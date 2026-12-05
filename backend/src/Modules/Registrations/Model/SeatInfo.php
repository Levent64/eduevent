<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Model;

/** Seats of one event: free seats = capacity - confirmed registrations (FR2, FR7). */
final class SeatInfo
{
    public function __construct(
        public readonly int $capacity,
        public readonly int $confirmed,
        public readonly int $waitlistSize,
    ) {
    }

    public function freeSeats(): int
    {
        return max(0, $this->capacity - $this->confirmed);
    }

    /** @return array<string, int> */
    public function toArray(): array
    {
        return [
            'capacity' => $this->capacity,
            'confirmed' => $this->confirmed,
            'free_seats' => $this->freeSeats(),
            'waitlist_size' => $this->waitlistSize,
        ];
    }
}
