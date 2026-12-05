<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Service;

use Closure;
use DateTimeImmutable;
use EduEvent\Modules\Events\Auth\AuthUser;
use EduEvent\Modules\Events\Exception\ConflictException;
use EduEvent\Modules\Events\Exception\ForbiddenException;
use EduEvent\Modules\Events\Exception\NotFoundException;
use EduEvent\Modules\Events\Model\EventStatus;
use EduEvent\Modules\Registrations\Model\Registration;
use EduEvent\Modules\Registrations\Model\RegistrationStatus;
use EduEvent\Modules\Registrations\Notification\NotificationPublisherInterface as Notify;
use EduEvent\Modules\Registrations\Repository\EventProviderInterface;
use EduEvent\Modules\Registrations\Repository\RegistrationRepositoryInterface;

/**
 * Business rules of Module 4. Knows nothing about HTTP or SQL.
 *
 * register() and cancel() run in ONE transaction that first locks the event row
 * (check seats -> save -> promote), so confirmed registrations never exceed the
 * capacity, even for concurrent requests (FR7, NFR1). Notifications (FR8) are sent
 * after the commit, so a rolled-back change never notifies anybody.
 */
final class RegistrationService
{
    /** @var Closure(): DateTimeImmutable */
    private readonly Closure $clock;

    /** @param (Closure(): DateTimeImmutable)|null $clock fixed clock in tests */
    public function __construct(
        private readonly RegistrationRepositoryInterface $registrations,
        private readonly EventProviderInterface $events,
        private readonly CapacityService $capacity,
        private readonly WaitingListService $waitingList,
        private readonly Notify $notifier,
        ?Closure $clock = null,
    ) {
        $this->clock = $clock ?? static fn (): DateTimeImmutable => new DateTimeImmutable();
    }

    /**
     * FR1-FR3: registers the user for the event: CONFIRMED when a seat is free, otherwise WAITLISTED.
     * Checks, in this order: 404 event exists -> 409 open for registration -> 409 no duplicate.
     */
    public function register(int $userId, int $eventId): Registration
    {
        [$registration, $promoted] = $this->registrations->transaction(
            function () use ($userId, $eventId): array {
                $event = $this->events->findForUpdate($eventId);
                if ($event === null || $event->status === EventStatus::Draft) {
                    throw new NotFoundException('Event not found.');
                }
                if ($event->status !== EventStatus::Published || $event->startsAt <= ($this->clock)()) {
                    throw new ConflictException('Registration is closed: the event is not open or has already started.');
                }
                if ($this->registrations->findActiveByUserAndEvent($userId, $eventId) !== null) {
                    throw new ConflictException('You already have an active registration for this event.');
                }

                $seats = $this->capacity->seatInfoFor($event);
                if ($seats->freeSeats() > 0 && $seats->waitlistSize === 0) {
                    return [$this->registrations->insert($userId, $eventId, RegistrationStatus::Confirmed), []];
                }

                // No free seat, or people are already waiting: join the end of the queue (FIFO).
                $registration = $this->registrations->insert($userId, $eventId, RegistrationStatus::Waitlisted);
                // A seat may be free while the queue is not empty (capacity was just raised):
                // serve the queue in order, which may include the new registration.
                $promoted = $seats->freeSeats() > 0 ? $this->waitingList->promoteNext($event) : [];
                return [$this->registrations->findById($registration->id()) ?? $registration, $promoted];
            }
        );

        $this->notifier->publish(
            $registration->status() === RegistrationStatus::Confirmed ? Notify::REGISTERED : Notify::WAITLISTED,
            $userId,
            $eventId
        );
        $this->publishPromoted($promoted, $registration->id(), $eventId);
        return $registration;
    }

    /**
     * FR4, FR6: the owner cancels a confirmed or waitlisted registration.
     * A freed seat goes to the first waitlisted user in the same transaction.
     * Checks, in this order: 404 exists -> 403 owner -> 409 still active.
     */
    public function cancel(int $userId, int $registrationId): Registration
    {
        $found = $this->registrations->findById($registrationId);
        if ($found === null) {
            throw new NotFoundException('Registration not found.');
        }
        if (!$found->isOwnedBy($userId)) {
            throw new ForbiddenException('You can only cancel your own registration.');
        }

        [$registration, $promoted] = $this->registrations->transaction(
            function () use ($found, $registrationId): array {
                $event = $this->events->findForUpdate($found->eventId());
                // Read again AFTER the lock: another request may have changed it meanwhile.
                $registration = $this->registrations->findById($registrationId);
                if ($registration === null || !$registration->isActive()) {
                    throw new ConflictException('The registration is already cancelled.');
                }
                $heldSeat = $registration->status() === RegistrationStatus::Confirmed;
                $registration->cancel();
                $this->registrations->update($registration);

                $promoted = ($heldSeat && $event !== null) ? $this->waitingList->promoteNext($event) : [];
                return [$registration, $promoted];
            }
        );

        $this->notifier->publish(Notify::CANCELLED, $userId, $registration->eventId());
        $this->publishPromoted($promoted, $registration->id(), $registration->eventId());
        return $registration;
    }

    /** The user's confirmed or waitlisted registration for the event (to show status and position). */
    public function myRegistration(int $userId, int $eventId): Registration
    {
        $registration = $this->registrations->findActiveByUserAndEvent($userId, $eventId);
        if ($registration === null) {
            throw new NotFoundException('You have no active registration for this event.');
        }
        return $registration;
    }

    /** @return list<Registration> the user's confirmed and waitlisted registrations */
    public function listMine(int $userId): array
    {
        return $this->registrations->listByUser($userId);
    }

    /**
     * FR5: the waiting list of an event for its organizer (or an admin), in promotion order.
     *
     * @return list<Registration>
     */
    public function waitingListFor(AuthUser $user, int $eventId): array
    {
        $event = $this->events->find($eventId);
        if ($event === null) {
            throw new NotFoundException('Event not found.');
        }
        if (!$user->isAdmin() && $event->organizerId !== $user->id) {
            throw new ForbiddenException('Only the organizer of the event can see its waiting list.');
        }
        return $this->waitingList->queue($eventId);
    }

    /** @param list<Registration> $promoted */
    private function publishPromoted(array $promoted, int $exceptRegistrationId, int $eventId): void
    {
        foreach ($promoted as $registration) {
            if ($registration->id() !== $exceptRegistrationId) {
                $this->notifier->publish(Notify::PROMOTED, $registration->userId(), $eventId);
            }
        }
    }
}
