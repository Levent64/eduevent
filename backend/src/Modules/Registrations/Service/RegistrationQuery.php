<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Service;

use EduEvent\Modules\Registrations\Model\Registration;
use EduEvent\Modules\Registrations\Model\RegistrationStatus;
use EduEvent\Modules\Registrations\Model\SeatInfo;
use EduEvent\Modules\Registrations\Repository\RegistrationRepositoryInterface;

/**
 * IRegistrationQuery: the READ-ONLY interface other modules use.
 *   Module 3 (catalogue): getSeatInfo   · Module 5 (calendar): getByUser
 *   Module 6 (attendance): getByEvent   · Module 8 (reports):  getSeatInfo
 * Module 4 alone writes registration data.
 */
final class RegistrationQuery
{
    public function __construct(
        private readonly RegistrationRepositoryInterface $registrations,
        private readonly CapacityService $capacity,
    ) {
    }

    /** Free seats and waiting-list size of an event. */
    public function getSeatInfo(int $eventId): SeatInfo
    {
        return $this->capacity->getSeatInfo($eventId);
    }

    /** @return list<Registration> confirmed registrations of a user ("my events") */
    public function getByUser(int $userId): array
    {
        return $this->registrations->listByUser($userId, RegistrationStatus::Confirmed);
    }

    /** @return list<Registration> confirmed participants of an event */
    public function getByEvent(int $eventId): array
    {
        return $this->registrations->listByEvent($eventId, RegistrationStatus::Confirmed);
    }
}
