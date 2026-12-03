<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Service;

use EduEvent\Modules\Events\Auth\AuthUser;
use EduEvent\Modules\Events\Exception\ConflictException;
use EduEvent\Modules\Events\Exception\ForbiddenException;
use EduEvent\Modules\Events\Exception\NotFoundException;
use EduEvent\Modules\Events\Exception\ValidationException;
use EduEvent\Modules\Events\Model\Event;
use EduEvent\Modules\Events\Model\EventStatus;
use EduEvent\Modules\Events\Repository\CategoryRepositoryInterface;
use EduEvent\Modules\Events\Repository\EventRepositoryInterface;
use EduEvent\Modules\Events\Validation\EventValidator;

/**
 * Business rules of Module 2. Knows nothing about HTTP or SQL.
 *
 * Every action that touches an existing event checks, in this order:
 *   404 the event exists → 403 owner or admin (FR-E3) → 409 status allows it (FR-E2, FR-E4) → 422 data valid (FR-E7)
 * so a user without rights learns nothing about the event's state.
 */
final class EventService
{
    public function __construct(
        private readonly EventRepositoryInterface $events,
        private readonly CategoryRepositoryInterface $categories,
        private readonly EventValidator $validator,
    ) {
    }

    /**
     * "My events" (FR-E5). An administrator may ask for all events with $allEvents.
     *
     * @return list<Event>
     */
    public function listForUser(AuthUser $user, ?EventStatus $status = null, bool $allEvents = false): array
    {
        if ($allEvents) {
            if (!$user->isAdmin()) {
                throw new ForbiddenException('Only an administrator can list all events.');
            }
            return $this->events->findAll($status);
        }
        return $this->events->findByOrganizer($user->id, $status);
    }

    /** One event for the edit form – any status, but only for its owner or an administrator. */
    public function getForUser(AuthUser $user, int $id): Event
    {
        $event = $this->findOrFail($id);
        $this->assertCanModify($user, $event);
        return $event;
    }

    /** @param array<string, mixed> $input */
    public function create(AuthUser $user, array $input): Event
    {
        $result = $this->validator->validate($input, requireFutureStart: true);
        $errors = $result['errors'] + $this->categoryErrors($input, $result['errors']);
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $this->events->insert(Event::createDraft($result['data'], $user->id));
    }

    /** @param array<string, mixed> $input */
    public function update(AuthUser $user, int $id, array $input): Event
    {
        $event = $this->findOrFail($id);
        $this->assertCanModify($user, $event);
        if (!$event->isEditable()) {
            throw new ConflictException('A ' . $event->status()->value . ' event cannot be edited.');
        }

        // "Not in the past" applies only when the start date is changed, so an organizer
        // can still fix a typo in the description of a running event.
        $newStart = is_string($input['starts_at'] ?? null)
            ? EventValidator::parseDateTime(trim($input['starts_at']))
            : null;
        $startChanged = $newStart === null || $newStart != $event->startsAt();

        $result = $this->validator->validate($input, requireFutureStart: $startChanged);
        $errors = $result['errors'] + $this->categoryErrors($input, $result['errors']);
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $event->applyData($result['data']);
        $this->events->update($event);
        return $this->events->findById($id) ?? $event;
    }

    public function delete(AuthUser $user, int $id): void
    {
        $event = $this->findOrFail($id);
        $this->assertCanModify($user, $event);
        if (!$event->status()->isDeletable()) {
            throw new ConflictException(
                'Only draft events can be deleted; cancel or archive a ' . $event->status()->value . ' event instead.'
            );
        }
        $this->events->delete($id);
    }

    public function publish(AuthUser $user, int $id): Event
    {
        return $this->changeStatus($user, $id, EventStatus::Published, validate: true);
    }

    public function cancel(AuthUser $user, int $id): Event
    {
        return $this->changeStatus($user, $id, EventStatus::Cancelled, validate: false);
    }

    public function archive(AuthUser $user, int $id): Event
    {
        return $this->changeStatus($user, $id, EventStatus::Archived, validate: false);
    }

    private function changeStatus(AuthUser $user, int $id, EventStatus $target, bool $validate): Event
    {
        $event = $this->findOrFail($id);
        $this->assertCanModify($user, $event);
        if (!$event->canTransitionTo($target)) {
            throw new ConflictException(sprintf(
                'A %s event cannot be changed to %s.',
                $event->status()->value,
                $target->value
            ));
        }
        if ($validate) {
            $errors = $this->validator->validateForPublish($event);
            if ($errors !== []) {
                throw new ValidationException($errors, 'The event cannot be published.');
            }
        }

        $event->transitionTo($target);
        $this->events->update($event);
        return $this->events->findById($id) ?? $event;
    }

    private function findOrFail(int $id): Event
    {
        $event = $this->events->findById($id);
        if ($event === null) {
            throw new NotFoundException('Event not found.');
        }
        return $event;
    }

    /** FR-E3: an organizer changes only his own events; an administrator can change any event. */
    private function assertCanModify(AuthUser $user, Event $event): void
    {
        if (!$user->isAdmin() && !$event->isOwnedBy($user->id)) {
            throw new ForbiddenException('You can only manage your own events.');
        }
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $errors errors found so far (skip the lookup if category_id is already invalid)
     * @return array<string, string>
     */
    private function categoryErrors(array $input, array $errors): array
    {
        if (isset($errors['category_id'])) {
            return [];
        }
        $id = (int) ($input['category_id'] ?? 0);
        return $this->categories->findById($id) === null
            ? ['category_id' => 'Unknown category.']
            : [];
    }
}
