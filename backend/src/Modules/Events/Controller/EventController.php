<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Controller;

use EduEvent\Modules\Events\Auth\AuthGuardInterface;
use EduEvent\Modules\Events\Auth\AuthUser;
use EduEvent\Modules\Events\Http\Request;
use EduEvent\Modules\Events\Model\Event;
use EduEvent\Modules\Events\Service\EventService;

/**
 * HTTP layer for events: checks login + role (M1 / IAuthGuard), reads the request,
 * calls EventService and returns [status code, JSON data]. No business rules here.
 */
final class EventController
{
    private const ROLES = [AuthUser::ORGANIZER, AuthUser::ADMIN];

    public function __construct(
        private readonly EventService $service,
        private readonly AuthGuardInterface $authGuard,
    ) {
    }

    /** GET /api/organizer/events?status=&scope=mine|all */
    public function listMine(array $query): array
    {
        $user = $this->authGuard->requireRole(self::ROLES);
        $events = $this->service->listForUser($user, Request::statusFilter($query), Request::scopeIsAll($query));
        return [200, array_map(static fn (Event $e): array => $e->toArray(), $events)];
    }

    /** GET /api/organizer/events/{id} – any status, for the edit form */
    public function show(array $params): array
    {
        $user = $this->authGuard->requireRole(self::ROLES);
        return [200, $this->service->getForUser($user, Request::id($params, 'event id'))->toArray()];
    }

    /** POST /api/events */
    public function create(array $body): array
    {
        $user = $this->authGuard->requireRole(self::ROLES);
        return [201, $this->service->create($user, $body)->toArray()];
    }

    /** PUT /api/events/{id} */
    public function update(array $params, array $body): array
    {
        $user = $this->authGuard->requireRole(self::ROLES);
        return [200, $this->service->update($user, Request::id($params, 'event id'), $body)->toArray()];
    }

    /** DELETE /api/events/{id} */
    public function delete(array $params): array
    {
        $user = $this->authGuard->requireRole(self::ROLES);
        $this->service->delete($user, Request::id($params, 'event id'));
        return [204, null];
    }

    /** POST /api/events/{id}/publish */
    public function publish(array $params): array
    {
        $user = $this->authGuard->requireRole(self::ROLES);
        return [200, $this->service->publish($user, Request::id($params, 'event id'))->toArray()];
    }

    /** POST /api/events/{id}/cancel */
    public function cancel(array $params): array
    {
        $user = $this->authGuard->requireRole(self::ROLES);
        return [200, $this->service->cancel($user, Request::id($params, 'event id'))->toArray()];
    }

    /** POST /api/events/{id}/archive */
    public function archive(array $params): array
    {
        $user = $this->authGuard->requireRole(self::ROLES);
        return [200, $this->service->archive($user, Request::id($params, 'event id'))->toArray()];
    }
}
