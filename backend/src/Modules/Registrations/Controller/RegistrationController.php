<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations\Controller;

use EduEvent\Modules\Events\Auth\AuthGuardInterface;
use EduEvent\Modules\Events\Auth\AuthUser;
use EduEvent\Modules\Events\Http\Request;
use EduEvent\Modules\Registrations\Model\Registration;
use EduEvent\Modules\Registrations\Service\RegistrationQuery;
use EduEvent\Modules\Registrations\Service\RegistrationService;
use EduEvent\Modules\Registrations\Service\WaitingListService;

/**
 * HTTP layer: checks login + role (M1 / AuthGuardInterface), reads the request,
 * calls the services and returns [status code, JSON data]. No business rules here.
 */
final class RegistrationController
{
    public function __construct(
        private readonly RegistrationService $service,
        private readonly WaitingListService $waitingList,
        private readonly RegistrationQuery $query,
        private readonly AuthGuardInterface $authGuard,
    ) {
    }

    /** POST /api/events/{id}/registrations – participants only (FR1) */
    public function register(array $params): array
    {
        $user = $this->authGuard->requireRole([AuthUser::PARTICIPANT]);
        $registration = $this->service->register($user->id, Request::id($params, 'event id'));
        return [201, $this->json($registration)];
    }

    /** DELETE /api/registrations/{id} – the owner cancels (NFR2: own registrations only) */
    public function cancel(array $params): array
    {
        $user = $this->authGuard->requireRole([AuthUser::PARTICIPANT, AuthUser::ORGANIZER, AuthUser::ADMIN]);
        $registration = $this->service->cancel($user->id, Request::id($params, 'registration id'));
        return [200, $this->json($registration)];
    }

    /** GET /api/events/{id}/seats – public: capacity, confirmed, free_seats, waitlist_size */
    public function seats(array $params): array
    {
        return [200, $this->query->getSeatInfo(Request::id($params, 'event id'))->toArray()];
    }

    /** GET /api/events/{id}/registrations/me – my status and my position in the queue (FR5) */
    public function mine(array $params): array
    {
        $user = $this->authGuard->requireRole([AuthUser::PARTICIPANT]);
        return [200, $this->json($this->service->myRegistration($user->id, Request::id($params, 'event id')))];
    }

    /** GET /api/users/me/registrations – my confirmed and waitlisted registrations */
    public function myRegistrations(): array
    {
        $user = $this->authGuard->requireRole([AuthUser::PARTICIPANT]);
        return [200, array_map(fn (Registration $r): array => $this->json($r), $this->service->listMine($user->id))];
    }

    /** GET /api/events/{id}/waiting-list – the queue for the organizer of the event or an admin (FR5) */
    public function waitingList(array $params): array
    {
        $user = $this->authGuard->requireRole([AuthUser::ORGANIZER, AuthUser::ADMIN]);
        $queue = $this->service->waitingListFor($user, Request::id($params, 'event id'));
        $out = [];
        foreach ($queue as $index => $registration) {
            $out[] = $registration->toArray($index + 1);
        }
        return [200, $out];
    }

    /** @return array<string, mixed> registration JSON, with the queue position when waitlisted */
    private function json(Registration $registration): array
    {
        $position = $registration->status()->value === 'waitlisted'
            ? $this->waitingList->positionOf($registration->userId(), $registration->eventId())
            : null;
        return $registration->toArray($position);
    }
}
