<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Repository;

use EduEvent\Modules\Registrations\Model\EventInfo;

/** IEventProvider (Module 2): read-only access to events. Tests use a fake. */
interface EventProviderInterface
{
    public function find(int $eventId): ?EventInfo;

    /**
     * Like find(), but locks the event row until the end of the current transaction.
     * Every register / cancel / promotion of one event goes through this lock, so
     * two requests can never take the last seat at the same time (NFR1).
     */
    public function findForUpdate(int $eventId): ?EventInfo;
}
