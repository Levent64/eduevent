<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Notification;

/**
 * INotificationPublisher (Module 7). Module 4 calls it after every status change,
 * always AFTER the database transaction was committed.
 */
interface NotificationPublisherInterface
{
    public const REGISTERED = 'registered';
    public const WAITLISTED = 'waitlisted';
    public const PROMOTED = 'promoted';
    public const CANCELLED = 'cancelled';

    /** @param string $type one of the constants above */
    public function publish(string $type, int $userId, int $eventId): void;
}
