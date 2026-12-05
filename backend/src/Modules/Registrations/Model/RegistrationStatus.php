<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Model;

/**
 * Life cycle of a registration, same values as the registrations.status column:
 *
 *   (new) ──seat free──> Confirmed ──cancel──> Cancelled
 *     └────no seat────> Waitlisted ──promote──> Confirmed
 *                            └──────cancel────> Cancelled
 *
 * Only Confirmed holds a seat. Cancelled is final: registering again creates a NEW registration.
 */
enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case Cancelled = 'cancelled';

    public function isActive(): bool
    {
        return $this !== self::Cancelled;
    }
}
