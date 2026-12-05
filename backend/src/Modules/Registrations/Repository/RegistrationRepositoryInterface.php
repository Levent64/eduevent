<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Repository;

use EduEvent\Modules\Registrations\Model\Registration;
use EduEvent\Modules\Registrations\Model\RegistrationStatus;

/** Data access for registrations. The services only know this interface, so tests can use a fake. */
interface RegistrationRepositoryInterface
{
    /**
     * Runs $work in one database transaction (commit on success, rollback on any exception).
     * Nested calls join the running transaction.
     *
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function transaction(callable $work): mixed;

    /**
     * Inserts a new registration (created_at = now) and returns it with its id.
     *
     * @throws \EduEvent\Modules\Events\Exception\ConflictException if the user already has an active one (FR3)
     */
    public function insert(int $userId, int $eventId, RegistrationStatus $status): Registration;

    public function update(Registration $registration): void;

    public function findById(int $id): ?Registration;

    /** The confirmed or waitlisted registration of this user for this event, if any (FR3). */
    public function findActiveByUserAndEvent(int $userId, int $eventId): ?Registration;

    public function countByStatus(int $eventId, RegistrationStatus $status): int;

    /** @return list<Registration> of one event with one status, oldest first (the waiting-list order, FR5) */
    public function listByEvent(int $eventId, RegistrationStatus $status): array;

    /** @return list<Registration> of one user, oldest first; without $status: confirmed and waitlisted */
    public function listByUser(int $userId, ?RegistrationStatus $status = null): array;
}
