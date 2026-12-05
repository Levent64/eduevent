<?php
declare(strict_types=1);

/*
 * Module 4 – Participant registration and waiting list: unit tests (no framework, no database, no HTTP).
 *
 * The services are tested with in-memory fake repositories, a fixed clock and a recording notifier,
 * which is possible because they only depend on interfaces (NFR4).
 * The transaction + event lock (NFR1) needs MySQL: see docs/module-4-registrations.md, "Concurrency".
 *
 * Run:  docker exec eduevent-backend php /var/www/html/tests/RegistrationTest.php
 *  or:  php backend/tests/RegistrationTest.php
 * Exit code 0 = all tests passed.
 */

require_once __DIR__ . '/../src/Modules/Registrations/bootstrap.php';

use EduEvent\Modules\Events\Auth\AuthGuardInterface;
use EduEvent\Modules\Events\Auth\AuthUser;
use EduEvent\Modules\Events\Exception\ConflictException;
use EduEvent\Modules\Events\Exception\ForbiddenException;
use EduEvent\Modules\Events\Exception\HttpException;
use EduEvent\Modules\Events\Exception\NotFoundException;
use EduEvent\Modules\Events\Exception\UnauthorizedException;
use EduEvent\Modules\Events\Model\EventStatus;
use EduEvent\Modules\Registrations\Controller\RegistrationController;
use EduEvent\Modules\Registrations\Model\EventInfo;
use EduEvent\Modules\Registrations\Model\Registration;
use EduEvent\Modules\Registrations\Model\RegistrationStatus;
use EduEvent\Modules\Registrations\Notification\NotificationPublisherInterface;
use EduEvent\Modules\Registrations\Repository\EventProviderInterface;
use EduEvent\Modules\Registrations\Repository\RegistrationRepositoryInterface;
use EduEvent\Modules\Registrations\Service\CapacityService;
use EduEvent\Modules\Registrations\Service\RegistrationQuery;
use EduEvent\Modules\Registrations\Service\RegistrationService;
use EduEvent\Modules\Registrations\Service\WaitingListService;

// ---------------------------------------------------------------- test doubles

final class FakeEventProvider implements EventProviderInterface
{
    /** @var array<int, EventInfo> */
    private array $events = [];

    public function put(
        int $id,
        EventStatus $status = EventStatus::Published,
        int $capacity = 2,
        string $startsAt = '2027-03-01 10:00:00',
        int $organizerId = 10,
    ): void {
        $this->events[$id] = new EventInfo($id, $organizerId, $status, new DateTimeImmutable($startsAt), $capacity);
    }

    /** What Module 2 does when an organizer edits the capacity. */
    public function setCapacity(int $id, int $capacity): void
    {
        $e = $this->events[$id];
        $this->events[$id] = new EventInfo($e->id, $e->organizerId, $e->status, $e->startsAt, $capacity);
    }

    public function find(int $eventId): ?EventInfo
    {
        return $this->events[$eventId] ?? null;
    }

    public function findForUpdate(int $eventId): ?EventInfo
    {
        return $this->find($eventId);
    }
}

final class FakeRegistrationRepository implements RegistrationRepositoryInterface
{
    /** @var array<int, Registration> */
    public array $rows = [];
    private int $nextId = 1;

    public function transaction(callable $work): mixed
    {
        return $work();
    }

    public function insert(int $userId, int $eventId, RegistrationStatus $status): Registration
    {
        $id = $this->nextId++;
        $this->rows[$id] = Registration::fromRow([
            'id' => $id, 'user_id' => $userId, 'event_id' => $eventId, 'status' => $status->value,
            'created_at' => sprintf('2026-12-05 10:00:00.%06d', $id),
        ]);
        return clone $this->rows[$id];
    }

    public function update(Registration $registration): void
    {
        $this->rows[$registration->id()] = clone $registration;
    }

    public function findById(int $id): ?Registration
    {
        return isset($this->rows[$id]) ? clone $this->rows[$id] : null;
    }

    public function findActiveByUserAndEvent(int $userId, int $eventId): ?Registration
    {
        foreach ($this->rows as $r) {
            if ($r->userId() === $userId && $r->eventId() === $eventId && $r->isActive()) {
                return clone $r;
            }
        }
        return null;
    }

    public function countByStatus(int $eventId, RegistrationStatus $status): int
    {
        return count($this->listByEvent($eventId, $status));
    }

    public function listByEvent(int $eventId, RegistrationStatus $status): array
    {
        $out = [];
        foreach ($this->rows as $r) { // rows are stored in insertion (= id = created_at) order
            if ($r->eventId() === $eventId && $r->status() === $status) {
                $out[] = clone $r;
            }
        }
        return $out;
    }

    public function listByUser(int $userId, ?RegistrationStatus $status = null): array
    {
        $out = [];
        foreach ($this->rows as $r) {
            $match = $status === null ? $r->isActive() : $r->status() === $status;
            if ($r->userId() === $userId && $match) {
                $out[] = clone $r;
            }
        }
        return $out;
    }
}

final class RecordingNotifier implements NotificationPublisherInterface
{
    /** @var list<array{string, int, int}> */
    public array $sent = [];

    public function publish(string $type, int $userId, int $eventId): void
    {
        $this->sent[] = [$type, $userId, $eventId];
    }
}

final class FakeAuthGuard implements AuthGuardInterface
{
    public function __construct(private readonly ?AuthUser $user)
    {
    }

    public function currentUser(): ?AuthUser
    {
        return $this->user;
    }

    public function requireRole(array $roles): AuthUser
    {
        if ($this->user === null) {
            throw new UnauthorizedException('You must be logged in.');
        }
        if (!$this->user->hasAnyRole($roles)) {
            throw new ForbiddenException('Your role is not allowed to do this.');
        }
        return $this->user;
    }
}

final class Ctx
{
    public FakeEventProvider $events;
    public FakeRegistrationRepository $repo;
    public RecordingNotifier $notifier;
    public CapacityService $capacity;
    public WaitingListService $waiting;
    public RegistrationService $service;
    public RegistrationQuery $query;
}

// ---------------------------------------------------------------- mini test runner

$results = ['passed' => 0, 'failed' => 0];

function test(string $name, callable $body): void
{
    global $results;
    try {
        $body();
        $results['passed']++;
        echo "  \u{2713} $name\n";
    } catch (Throwable $e) {
        $results['failed']++;
        echo "  \u{2717} $name\n      " . get_class($e) . ': ' . $e->getMessage() . "\n";
    }
}

function assertTrue(bool $condition, string $message = 'Expected true'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assertSame(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(trim($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)));
    }
}

/**
 * @param class-string<HttpException> $class
 * @return HttpException the caught exception, for further checks
 */
function assertThrows(string $class, callable $body): HttpException
{
    try {
        $body();
    } catch (HttpException $e) {
        if (!$e instanceof $class) {
            throw new RuntimeException("Expected $class, got " . get_class($e) . ' (' . $e->getMessage() . ')');
        }
        return $e;
    }
    throw new RuntimeException("Expected $class, nothing was thrown");
}

// ---------------------------------------------------------------- fixtures

const NOW = '2026-12-05 12:00:00';
const EVENT = 1;

/** One published event (id 1, organizer 10, starts 2027-03-01) with the given capacity. */
function ctx(int $capacity = 2): Ctx
{
    $c = new Ctx();
    $c->events = new FakeEventProvider();
    $c->events->put(EVENT, EventStatus::Published, $capacity);
    $c->repo = new FakeRegistrationRepository();
    $c->notifier = new RecordingNotifier();
    $c->capacity = new CapacityService($c->repo, $c->events);
    $c->waiting = new WaitingListService($c->repo, $c->events, $c->capacity, $c->notifier);
    $c->service = new RegistrationService(
        $c->repo, $c->events, $c->capacity, $c->waiting, $c->notifier,
        static fn (): DateTimeImmutable => new DateTimeImmutable(NOW)
    );
    $c->query = new RegistrationQuery($c->repo, $c->capacity);
    return $c;
}

function statusOf(Ctx $c, int $userId, int $eventId = EVENT): ?string
{
    $r = $c->repo->findActiveByUserAndEvent($userId, $eventId);
    return $r === null ? null : $r->status()->value;
}

$organizer = new AuthUser(10, AuthUser::ORGANIZER);
$otherOrganizer = new AuthUser(11, AuthUser::ORGANIZER);
$admin = new AuthUser(1, AuthUser::ADMIN);

// ---------------------------------------------------------------- register (FR1, FR2, FR3)

echo "Register\n";

test('seats are given in order, then users are waitlisted with positions (FR2, FR5)', function (): void {
    $c = ctx(2);
    $a = $c->service->register(1, EVENT);
    $b = $c->service->register(2, EVENT);
    $d = $c->service->register(3, EVENT);
    $e = $c->service->register(4, EVENT);
    assertSame('confirmed', $a->status()->value);
    assertSame('confirmed', $b->status()->value);
    assertSame('waitlisted', $d->status()->value);
    assertSame('waitlisted', $e->status()->value);
    assertSame(1, $c->waiting->positionOf(3, EVENT));
    assertSame(2, $c->waiting->positionOf(4, EVENT));
    assertSame(null, $c->waiting->positionOf(1, EVENT), 'a confirmed user has no position.');
});

test('a second active registration for the same event is rejected with 409 (FR3)', function (): void {
    $c = ctx(2);
    $c->service->register(1, EVENT);
    assertThrows(ConflictException::class, fn () => $c->service->register(1, EVENT));
    $c->service->register(2, EVENT);
    $c->service->register(3, EVENT); // waitlisted
    assertThrows(ConflictException::class, fn () => $c->service->register(3, EVENT), 'also while waitlisted.');
    assertSame(3, count($c->repo->rows), 'no extra row was saved.');
});

test('the same user may register for different events', function (): void {
    $c = ctx(1);
    $c->events->put(2, EventStatus::Published, 1);
    assertSame('confirmed', $c->service->register(1, EVENT)->status()->value);
    assertSame('confirmed', $c->service->register(1, 2)->status()->value);
});

test('unknown and draft events are 404; cancelled, archived and started events are 409 (FR1)', function (): void {
    $c = ctx(2);
    $c->events->put(2, EventStatus::Draft);
    $c->events->put(3, EventStatus::Cancelled);
    $c->events->put(4, EventStatus::Archived);
    $c->events->put(5, EventStatus::Published, 5, '2026-12-05 11:59:00'); // started a minute ago
    assertThrows(NotFoundException::class, fn () => $c->service->register(1, 99));
    assertThrows(NotFoundException::class, fn () => $c->service->register(1, 2));
    assertThrows(ConflictException::class, fn () => $c->service->register(1, 3));
    assertThrows(ConflictException::class, fn () => $c->service->register(1, 4));
    assertThrows(ConflictException::class, fn () => $c->service->register(1, 5));
    assertSame(0, count($c->repo->rows), 'nothing was saved.');
});

test('a free seat does not let a newcomer jump the queue (FIFO)', function (): void {
    $c = ctx(1);
    $c->service->register(1, EVENT);
    $c->service->register(2, EVENT);          // waitlisted
    $c->events->setCapacity(EVENT, 2);        // organizer raised the capacity, callback not called yet
    $new = $c->service->register(3, EVENT);
    assertSame('confirmed', statusOf($c, 2), 'the first in the queue gets the seat.');
    assertSame('waitlisted', $new->status()->value, 'the newcomer waits behind.');
    assertSame(1, $c->waiting->positionOf(3, EVENT));
});

test('capacity 0 sends everybody to the waiting list', function (): void {
    $c = ctx(0);
    assertSame('waitlisted', $c->service->register(1, EVENT)->status()->value);
});

// ---------------------------------------------------------------- cancel and promote (FR4, FR6)

echo "Cancel and promote\n";

test('cancelling a confirmed registration promotes the first waitlisted user (FR6)', function (): void {
    $c = ctx(1);
    $first = $c->service->register(1, EVENT);
    $c->service->register(2, EVENT);
    $c->service->register(3, EVENT);
    $cancelled = $c->service->cancel(1, $first->id());
    assertSame('cancelled', $cancelled->status()->value);
    assertSame('confirmed', statusOf($c, 2));
    assertSame('waitlisted', statusOf($c, 3));
    assertSame(1, $c->waiting->positionOf(3, EVENT), 'the queue moved up.');
});

test('cancelling a waitlisted registration frees no seat and promotes nobody', function (): void {
    $c = ctx(1);
    $c->service->register(1, EVENT);
    $b = $c->service->register(2, EVENT);
    $c->service->register(3, EVENT);
    $c->service->cancel(2, $b->id());
    assertSame('confirmed', statusOf($c, 1));
    assertSame(1, $c->waiting->positionOf(3, EVENT));
    assertSame(1, $c->capacity->getSeatInfo(EVENT)->confirmed);
});

test('only the owner can cancel (403); unknown id is 404; cancelling twice is 409 (NFR2)', function (): void {
    $c = ctx(1);
    $a = $c->service->register(1, EVENT);
    assertThrows(ForbiddenException::class, fn () => $c->service->cancel(2, $a->id()));
    assertSame('confirmed', statusOf($c, 1), 'the foreign cancel changed nothing.');
    assertThrows(NotFoundException::class, fn () => $c->service->cancel(1, 999));
    $c->service->cancel(1, $a->id());
    assertThrows(ConflictException::class, fn () => $c->service->cancel(1, $a->id()));
});

test('registering again after a cancel creates a new registration at the end of the queue', function (): void {
    $c = ctx(1);
    $c->service->register(1, EVENT);
    $b = $c->service->register(2, EVENT);
    $c->service->register(3, EVENT);
    $c->service->cancel(2, $b->id());
    $again = $c->service->register(2, EVENT);
    assertTrue($again->id() !== $b->id(), 'a new row, not the old one.');
    assertSame(2, $c->waiting->positionOf(2, EVENT), 'behind user 3.');
});

test('a cancel after the event started is still allowed and frees the seat (FR4)', function (): void {
    $c = ctx(1);
    $c->events->put(7, EventStatus::Published, 1, '2026-12-05 12:30:00'); // starts in 30 minutes
    $a = $c->service->register(1, 7);
    $c->service->register(2, 7);
    $c->service = new RegistrationService(
        $c->repo, $c->events, $c->capacity, $c->waiting, $c->notifier,
        static fn (): DateTimeImmutable => new DateTimeImmutable('2026-12-05 13:00:00') // now: event running
    );
    $c->service->cancel(1, $a->id());
    assertSame('confirmed', statusOf($c, 2, 7));
});

// ---------------------------------------------------------------- Module 2 callbacks (FR6)

echo "Module 2 callbacks\n";

test('a higher capacity promotes as many users as the new seats allow, in order', function (): void {
    $c = ctx(1);
    foreach ([1, 2, 3, 4] as $u) {
        $c->service->register($u, EVENT);
    }
    $c->events->setCapacity(EVENT, 3);
    $promoted = $c->waiting->onCapacityChanged(EVENT);
    assertSame([2, 3], array_map(static fn (Registration $r): int => $r->userId(), $promoted));
    assertSame('waitlisted', statusOf($c, 4));
    assertSame(1, $c->waiting->positionOf(4, EVENT));
});

test('a lower capacity never removes confirmed users and promotes nobody', function (): void {
    $c = ctx(3);
    foreach ([1, 2, 3, 4] as $u) {
        $c->service->register($u, EVENT);
    }
    $c->events->setCapacity(EVENT, 1);
    assertSame([], $c->waiting->onCapacityChanged(EVENT));
    assertSame(3, $c->capacity->getSeatInfo(EVENT)->confirmed);
    assertSame(0, $c->capacity->getSeatInfo(EVENT)->freeSeats());
});

test('a cancelled event ends every active registration', function (): void {
    $c = ctx(1);
    $c->service->register(1, EVENT);
    $c->service->register(2, EVENT);
    $c->waiting->onEventCancelled(EVENT);
    assertSame(null, statusOf($c, 1));
    assertSame(null, statusOf($c, 2));
    assertSame(0, $c->capacity->getSeatInfo(EVENT)->waitlistSize);
});

test('no seat is promoted on a cancelled event', function (): void {
    $c = ctx(1);
    $a = $c->service->register(1, EVENT);
    $c->service->register(2, EVENT);
    $c->events->put(EVENT, EventStatus::Cancelled, 1);
    $c->service->cancel(1, $a->id());
    assertSame('waitlisted', statusOf($c, 2));
});

// ---------------------------------------------------------------- invariants (FR7)

echo "Invariants\n";

test('confirmed never exceeds the capacity, whatever the sequence of registers and cancels (FR7)', function (): void {
    $c = ctx(3);
    $ids = [];
    for ($step = 0; $step < 60; $step++) {
        $user = ($step * 7) % 11 + 1;
        try {
            if ($step % 3 === 2 && isset($ids[$user])) {
                $c->service->cancel($user, $ids[$user]);
                unset($ids[$user]);
            } else {
                $ids[$user] = $c->service->register($user, EVENT)->id();
            }
        } catch (ConflictException) {
            // duplicate or already cancelled: expected, ignored
        }
        $seats = $c->capacity->getSeatInfo(EVENT);
        assertTrue($seats->confirmed <= 3, "step $step: confirmed {$seats->confirmed} > capacity 3.");
        assertTrue($seats->waitlistSize === 0 || $seats->freeSeats() === 0, "step $step: free seat but people waiting.");
    }
});

// ---------------------------------------------------------------- notifications (FR8)

echo "Notifications\n";

test('every status change publishes one notification', function (): void {
    $c = ctx(1);
    $a = $c->service->register(1, EVENT);                 // registered
    $c->service->register(2, EVENT);                      // waitlisted
    $c->service->cancel(1, $a->id());                     // cancelled (1) + promoted (2)
    assertSame(
        [['registered', 1, EVENT], ['waitlisted', 2, EVENT], ['cancelled', 1, EVENT], ['promoted', 2, EVENT]],
        $c->notifier->sent
    );
});

test('a rejected request sends no notification', function (): void {
    $c = ctx(1);
    $c->service->register(1, EVENT);
    $before = count($c->notifier->sent);
    assertThrows(ConflictException::class, fn () => $c->service->register(1, EVENT));
    assertSame($before, count($c->notifier->sent));
});

// ---------------------------------------------------------------- read side (Modules 3, 5, 6, 8)

echo "Read-only interface and waiting list for organizers\n";

test('RegistrationQuery: seat info, confirmed registrations of a user and of an event', function (): void {
    $c = ctx(1);
    $c->events->put(2, EventStatus::Published, 5);
    $c->service->register(1, EVENT);
    $c->service->register(2, EVENT);   // waitlisted
    $c->service->register(1, 2);
    $seats = $c->query->getSeatInfo(EVENT);
    assertSame([1, 1, 0, 1], [$seats->capacity, $seats->confirmed, $seats->freeSeats(), $seats->waitlistSize]);
    assertSame([EVENT, 2], array_map(static fn (Registration $r): int => $r->eventId(), $c->query->getByUser(1)));
    assertSame([], $c->query->getByUser(2), 'waitlisted is not confirmed.');
    assertSame([1], array_map(static fn (Registration $r): int => $r->userId(), $c->query->getByEvent(EVENT)));
    assertThrows(NotFoundException::class, fn () => $c->query->getSeatInfo(99));
});

test('the waiting list is visible to the organizer of the event and to an admin only (FR5)', function () use ($organizer, $otherOrganizer, $admin): void {
    $c = ctx(1);
    foreach ([1, 2, 3] as $u) {
        $c->service->register($u, EVENT);
    }
    assertSame([2, 3], array_map(static fn (Registration $r): int => $r->userId(), $c->service->waitingListFor($organizer, EVENT)));
    assertSame(2, count($c->service->waitingListFor($admin, EVENT)));
    assertThrows(ForbiddenException::class, fn () => $c->service->waitingListFor($otherOrganizer, EVENT));
    assertThrows(NotFoundException::class, fn () => $c->service->waitingListFor($organizer, 99));
});

test('a participant sees own status and position; no registration is 404', function (): void {
    $c = ctx(1);
    $c->service->register(1, EVENT);
    $c->service->register(2, EVENT);
    assertSame('waitlisted', $c->service->myRegistration(2, EVENT)->status()->value);
    assertSame(1, count($c->service->listMine(1)));
    assertSame(1, count($c->service->listMine(2)), 'waitlisted registrations are listed too.');
    assertThrows(NotFoundException::class, fn () => $c->service->myRegistration(3, EVENT));
});

// ---------------------------------------------------------------- controller (roles, JSON)

echo "Controller\n";

function controller(Ctx $c, ?AuthUser $user): RegistrationController
{
    return new RegistrationController($c->service, $c->waiting, $c->query, new FakeAuthGuard($user));
}

test('register: 201 with status and position; JSON has no e-mail', function (): void {
    $c = ctx(1);
    $c->service->register(1, EVENT);
    [$status, $json] = controller($c, new AuthUser(2, AuthUser::PARTICIPANT))->register(['id' => '1']);
    assertSame(201, $status);
    assertSame(['id', 'user_id', 'event_id', 'status', 'position', 'created_at'], array_keys($json));
    assertSame('waitlisted', $json['status']);
    assertSame(1, $json['position']);
    assertTrue(!str_contains(json_encode($json), 'email'));
});

test('roles: only participants register (403); nobody logged in is 401; a bad id is 400', function () use ($organizer): void {
    $c = ctx(1);
    assertThrows(ForbiddenException::class, fn () => controller($c, $organizer)->register(['id' => '1']));
    assertThrows(UnauthorizedException::class, fn () => controller($c, null)->register(['id' => '1']));
    assertThrows(
        EduEvent\Modules\Events\Exception\BadRequestException::class,
        fn () => controller($c, new AuthUser(2, AuthUser::PARTICIPANT))->register(['id' => 'abc'])
    );
    assertSame(0, count($c->repo->rows));
});

test('cancel through the controller: 200 and cancelled; the seat goes to the next user', function (): void {
    $c = ctx(1);
    $a = $c->service->register(1, EVENT);
    $c->service->register(2, EVENT);
    [$status, $json] = controller($c, new AuthUser(1, AuthUser::PARTICIPANT))->cancel(['id' => (string) $a->id()]);
    assertSame(200, $status);
    assertSame('cancelled', $json['status']);
    assertSame('confirmed', statusOf($c, 2));
});

test('seats are public; the waiting list needs an organizer or admin', function () use ($organizer): void {
    $c = ctx(1);
    $c->service->register(1, EVENT);
    $c->service->register(2, EVENT);
    [$status, $json] = controller($c, null)->seats(['id' => '1']);
    assertSame(200, $status);
    assertSame(['capacity' => 1, 'confirmed' => 1, 'free_seats' => 0, 'waitlist_size' => 1], $json);
    assertThrows(ForbiddenException::class, fn () => controller($c, new AuthUser(2, AuthUser::PARTICIPANT))->waitingList(['id' => '1']));
    [, $queue] = controller($c, $organizer)->waitingList(['id' => '1']);
    assertSame(1, $queue[0]['position']);
    assertSame(2, $queue[0]['user_id']);
});

// ---------------------------------------------------------------- summary

echo "\n{$results['passed']} passed, {$results['failed']} failed\n";
exit($results['failed'] === 0 ? 0 : 1);
