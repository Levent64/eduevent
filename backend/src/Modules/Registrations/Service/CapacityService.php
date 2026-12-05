<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Service;

use EduEvent\Modules\Events\Exception\NotFoundException;
use EduEvent\Modules\Registrations\Model\EventInfo;
use EduEvent\Modules\Registrations\Model\RegistrationStatus;
use EduEvent\Modules\Registrations\Model\SeatInfo;
use EduEvent\Modules\Registrations\Repository\EventProviderInterface;
use EduEvent\Modules\Registrations\Repository\RegistrationRepositoryInterface;

/** Seat arithmetic: free seats = capacity - confirmed registrations (FR2, FR7). */
final class CapacityService
{
    public function __construct(
        private readonly RegistrationRepositoryInterface $registrations,
        private readonly EventProviderInterface $events,
    ) {
    }

    /** @throws NotFoundException */
    public function getSeatInfo(int $eventId): SeatInfo
    {
        $event = $this->events->find($eventId);
        if ($event === null) {
            throw new NotFoundException('Event not found.');
        }
        return $this->seatInfoFor($event);
    }

    /** For callers that already hold the (locked) event, so the capacity they check is the one they locked. */
    public function seatInfoFor(EventInfo $event): SeatInfo
    {
        return new SeatInfo(
            $event->capacity,
            $this->registrations->countByStatus($event->id, RegistrationStatus::Confirmed),
            $this->registrations->countByStatus($event->id, RegistrationStatus::Waitlisted),
        );
    }
}
