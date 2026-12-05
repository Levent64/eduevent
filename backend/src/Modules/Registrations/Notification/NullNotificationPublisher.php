<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Notification;

/**
 * Used until Module 7 (notifications) exists: does nothing.
 * When Module 7 is merged, an adapter implementing NotificationPublisherInterface
 * replaces this class in RegistrationsModule::notifier() – nothing else changes.
 */
final class NullNotificationPublisher implements NotificationPublisherInterface
{
    public function publish(string $type, int $userId, int $eventId): void
    {
    }
}
