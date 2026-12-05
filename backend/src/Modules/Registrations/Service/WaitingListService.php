<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Service;

use EduEvent\Modules\Events\Model\EventStatus;
use EduEvent\Modules\Registrations\Model\EventInfo;
use EduEvent\Modules\Registrations\Model\Registration;
use EduEvent\Modules\Registrations\Model\RegistrationStatus;
use EduEvent\Modules\Registrations\Notification\NotificationPublisherInterface;
use EduEvent\Modules\Registrations\Repository\EventProviderInterface;
use EduEvent\Modules\Registrations\Repository\RegistrationRepositoryInterface;

/**
 * The FIFO waiting list (FR5, FR6). Order = created_at of the WAITLISTED registrations (ties: id).
 *
 * promoteNext() must run inside a transaction that already holds the event lock;
 * onCapacityChanged() / onEventCancelled() are the entry points for Module 2 and open their own.
 */
final class WaitingListService
{
    public function __construct(
        private readonly RegistrationRepositoryInterface $registrations,
        private readonly EventProviderInterface $events,
        private readonly CapacityService $capacity,
        private readonly NotificationPublisherInterface $notifier,
    ) {
    }

    /** @return list<Registration> first in the list = next to get a seat */
    public function queue(int $eventId): array
    {
        return $this->registrations->listByEvent($eventId, RegistrationStatus::Waitlisted);
    }

    /** 1-based position of the user in the waiting list of the event, null when not waitlisted. */
    public function positionOf(int $userId, int $eventId): ?int
    {
        foreach ($this->queue($eventId) as $index => $registration) {
            if ($registration->userId() === $userId) {
                return $index + 1;
            }
        }
        return null;
    }

    /**
     * Moves the first waitlisted users to CONFIRMED while there are free seats (FR6).
     * Does not notify: the caller publishes "promoted" after the commit.
     *
     * @return list<Registration> the promoted registrations, in promotion order
     */
    public function promoteNext(EventInfo $event): array
    {
        if ($event->status !== EventStatus::Published) {
            return []; // cancelled / archived events give no seats
        }
        $free = $this->capacity->seatInfoFor($event)->freeSeats();
        $promoted = [];
        foreach ($this->queue($event->id) as $registration) {
            if ($free <= 0) {
                break;
            }
            $registration->confirm();
            $this->registrations->update($registration);
            $promoted[] = $registration;
            $free--;
        }
        return $promoted;
    }

    /**
     * Callback for Module 2: call it AFTER the event's capacity was saved.
     * Promotes as many users as the new capacity allows (FR6, "higher capacity").
     *
     * @return list<Registration> promoted registrations
     */
    public function onCapacityChanged(int $eventId): array
    {
        $promoted = $this->registrations->transaction(function () use ($eventId): array {
            $event = $this->events->findForUpdate($eventId);
            return $event === null ? [] : $this->promoteNext($event);
        });
        foreach ($promoted as $registration) {
            $this->notifier->publish(NotificationPublisherInterface::PROMOTED, $registration->userId(), $eventId);
        }
        return $promoted;
    }

    /** Callback for Module 2: the event was cancelled, so every active registration ends. */
    public function onEventCancelled(int $eventId): void
    {
        $cancelled = $this->registrations->transaction(function () use ($eventId): array {
            $this->events->findForUpdate($eventId); // same lock as register / cancel
            $cancelled = [];
            foreach ([RegistrationStatus::Confirmed, RegistrationStatus::Waitlisted] as $status) {
                foreach ($this->registrations->listByEvent($eventId, $status) as $registration) {
                    $registration->cancel();
                    $this->registrations->update($registration);
                    $cancelled[] = $registration;
                }
            }
            return $cancelled;
        });
        foreach ($cancelled as $registration) {
            $this->notifier->publish(NotificationPublisherInterface::CANCELLED, $registration->userId(), $eventId);
        }
    }
}
