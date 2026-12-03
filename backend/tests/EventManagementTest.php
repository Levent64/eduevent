<?php
declare(strict_types=1);

/*
 * Module 2 – Event management: unit tests (no framework, no database, no HTTP).
 *
 * EventService and EventValidator are tested with in-memory fake repositories and a
 * fixed clock, which is possible because the service only depends on interfaces.
 *
 * Run:  docker exec eduevent-backend php /var/www/html/tests/EventManagementTest.php
 *  or:  php backend/tests/EventManagementTest.php
 * Exit code 0 = all tests passed.
 */

require_once __DIR__ . '/../src/Modules/Events/bootstrap.php';

use EduEvent\Modules\Events\Auth\AuthUser;
use EduEvent\Modules\Events\Exception\BadRequestException;
use EduEvent\Modules\Events\Exception\ConflictException;
use EduEvent\Modules\Events\Exception\ForbiddenException;
use EduEvent\Modules\Events\Exception\HttpException;
use EduEvent\Modules\Events\Exception\NotFoundException;
use EduEvent\Modules\Events\Exception\ValidationException;
use EduEvent\Modules\Events\Http\Request;
use EduEvent\Modules\Events\Model\Category;
use EduEvent\Modules\Events\Model\Event;
use EduEvent\Modules\Events\Model\EventStatus;
use EduEvent\Modules\Events\Repository\CategoryRepositoryInterface;
use EduEvent\Modules\Events\Repository\EventRepositoryInterface;
use EduEvent\Modules\Events\Service\EventService;
use EduEvent\Modules\Events\Validation\EventValidator;

// ---------------------------------------------------------------- test doubles

final class FakeEventRepository implements EventRepositoryInterface
{
    /** @var array<int, Event> */
    public array $rows = [];
    private int $nextId = 1;

    public function findById(int $id): ?Event
    {
        return isset($this->rows[$id]) ? clone $this->rows[$id] : null;
    }

    public function findByOrganizer(int $organizerId, ?EventStatus $status = null): array
    {
        return array_values(array_filter(
            $this->rows,
            static fn (Event $e): bool => $e->organizerId() === $organizerId && ($status === null || $e->status() === $status)
        ));
    }

    public function findAll(?EventStatus $status = null): array
    {
        return array_values(array_filter(
            $this->rows,
            static fn (Event $e): bool => $status === null || $e->status() === $status
        ));
    }

    public function insert(Event $event): Event
    {
        $saved = $event->withId($this->nextId++);
        $this->rows[$saved->id()] = clone $saved;
        return $saved;
    }

    public function update(Event $event): void
    {
        $this->rows[$event->id()] = clone $event;
    }

    public function delete(int $id): void
    {
        unset($this->rows[$id]);
    }

    /** Puts an event with a given status straight into the "database". */
    public function seed(int $organizerId, EventStatus $status, string $startsAt = '2027-03-10 10:00:00'): int
    {
        $id = $this->nextId++;
        $end = (new DateTimeImmutable($startsAt))->modify('+2 hours')->format('Y-m-d H:i:s');
        $this->rows[$id] = Event::fromRow([
            'id' => $id, 'organizer_id' => $organizerId, 'category_id' => 1, 'title' => 'Seeded',
            'description' => null, 'presenter' => null, 'venue' => 'Room', 'starts_at' => $startsAt,
            'ends_at' => $end, 'capacity' => 10, 'status' => $status->value,
        ]);
        return $id;
    }
}

final class FakeCategoryRepository implements CategoryRepositoryInterface
{
    /** @var array<int, string> */
    public array $rows = [1 => 'Conference', 2 => 'Workshop'];

    public function findAll(): array
    {
        $all = [];
        foreach ($this->rows as $id => $name) {
            $all[] = new Category($id, $name);
        }
        return $all;
    }

    public function findById(int $id): ?Category
    {
        return isset($this->rows[$id]) ? new Category($id, $this->rows[$id]) : null;
    }

    public function findByName(string $name): ?Category
    {
        foreach ($this->rows as $id => $n) {
            if (strcasecmp($n, $name) === 0) {
                return new Category($id, $n);
            }
        }
        return null;
    }

    public function insert(string $name): Category
    {
        $id = max(array_keys($this->rows)) + 1;
        $this->rows[$id] = $name;
        return new Category($id, $name);
    }

    public function rename(int $id, string $name): void
    {
        $this->rows[$id] = $name;
    }

    public function delete(int $id): void
    {
        unset($this->rows[$id]);
    }

    public function isUsed(int $id): bool
    {
        return false;
    }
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

const NOW = '2026-12-03 12:00:00';

function validator(): EventValidator
{
    return new EventValidator(static fn (): DateTimeImmutable => new DateTimeImmutable(NOW));
}

/** @return array{EventService, FakeEventRepository} */
function service(): array
{
    $events = new FakeEventRepository();
    return [new EventService($events, new FakeCategoryRepository(), validator()), $events];
}

function validInput(array $override = []): array
{
    return $override + [
        'title' => 'Git workshop',
        'description' => 'Branches and pull requests',
        'presenter' => 'Dr. Smith',
        'venue' => 'Room A1',
        'starts_at' => '2027-01-20 10:00',
        'ends_at' => '2027-01-20 12:00',
        'capacity' => 30,
        'category_id' => 2,
    ];
}

$organizer = new AuthUser(10, AuthUser::ORGANIZER);
$otherOrganizer = new AuthUser(11, AuthUser::ORGANIZER);
$admin = new AuthUser(1, AuthUser::ADMIN);

// ---------------------------------------------------------------- EventValidator (FR-E7)

echo "EventValidator\n";

test('accepts valid data and converts it', function (): void {
    $r = validator()->validate(validInput(['capacity' => '25', 'title' => '  Git workshop  ']));
    assertSame([], $r['errors']);
    assertSame('Git workshop', $r['data']->title, 'title is trimmed.');
    assertSame(25, $r['data']->capacity, 'numeric string becomes int.');
});

test('accepts the datetime-local format of HTML forms', function (): void {
    $r = validator()->validate(validInput(['starts_at' => '2027-01-20T10:00', 'ends_at' => '2027-01-20T12:30:00']));
    assertSame([], $r['errors']);
    assertSame('2027-01-20 12:30:00', $r['data']->endsAt->format('Y-m-d H:i:s'));
});

test('rejects impossible calendar dates instead of rolling them over', function (): void {
    foreach (['2026-02-30 10:00', '2026-13-45 10:00', '2027-01-20 25:99', '20-01-2027 10:00', '2027-1-2 10:00'] as $bad) {
        $r = validator()->validate(validInput(['starts_at' => $bad]));
        assertTrue(isset($r['errors']['starts_at']), "$bad should be rejected");
    }
});

test('end time must be after the start time', function (): void {
    $r = validator()->validate(validInput(['ends_at' => '2027-01-20 10:00']));
    assertTrue(isset($r['errors']['ends_at']));
});

test('start date cannot be in the past, unless the check is turned off', function (): void {
    $past = validInput(['starts_at' => '2026-12-01 10:00', 'ends_at' => '2026-12-01 12:00']);
    assertTrue(isset(validator()->validate($past)['errors']['starts_at']));
    assertSame([], validator()->validate($past, requireFutureStart: false)['errors']);
});

test('capacity must be a whole number greater than 0', function (): void {
    foreach ([0, -1, 1.5, '1.5', 'abc', '1e3', true, '', null] as $bad) {
        $r = validator()->validate(validInput(['capacity' => $bad]));
        assertTrue(isset($r['errors']['capacity']), 'capacity ' . var_export($bad, true) . ' should be rejected');
    }
});

test('required fields and lengths are reported per field', function (): void {
    $r = validator()->validate(['title' => str_repeat('x', 201), 'description' => 5]);
    foreach (['title', 'venue', 'starts_at', 'ends_at', 'capacity', 'category_id', 'description'] as $field) {
        assertTrue(isset($r['errors'][$field]), "missing error for $field");
    }
    assertSame(null, $r['data']);
});

test('empty optional fields are stored as null', function (): void {
    $r = validator()->validate(validInput(['description' => '   ', 'presenter' => null]));
    assertSame(null, $r['data']->description);
    assertSame(null, $r['data']->presenter);
});

// ---------------------------------------------------------------- EventStatus (FR-E2, FR-E4)

echo "EventStatus\n";

test('only the designed transitions are allowed', function (): void {
    $allowed = [
        'draft' => ['published'],
        'published' => ['cancelled', 'archived'],
        'cancelled' => [],
        'archived' => [],
    ];
    foreach (EventStatus::cases() as $from) {
        foreach (EventStatus::cases() as $to) {
            $expected = in_array($to->value, $allowed[$from->value], true);
            assertSame($expected, $from->canTransitionTo($to), "{$from->value} -> {$to->value}.");
        }
    }
});

test('draft and published are editable, only draft is deletable', function (): void {
    assertTrue(EventStatus::Draft->isEditable() && EventStatus::Published->isEditable());
    assertTrue(!EventStatus::Cancelled->isEditable() && !EventStatus::Archived->isEditable());
    assertTrue(EventStatus::Draft->isDeletable());
    assertTrue(!EventStatus::Published->isDeletable());
});

// ---------------------------------------------------------------- EventService

echo "EventService\n";

test('create stores a draft owned by the current user', function () use ($organizer): void {
    [$service, $repo] = service();
    $event = $service->create($organizer, validInput());
    assertSame(EventStatus::Draft, $event->status());
    assertSame($organizer->id, $event->organizerId());
    assertSame(1, count($repo->rows));
});

test('create with an unknown category returns a field error (422)', function () use ($organizer): void {
    [$service] = service();
    $e = assertThrows(ValidationException::class, fn () => $service->create($organizer, validInput(['category_id' => 99])));
    assertSame('Unknown category.', $e->errors()['category_id'] ?? null);
});

test('create reports validation and category errors together', function () use ($organizer): void {
    [$service] = service();
    $e = assertThrows(ValidationException::class, fn () => $service->create($organizer, validInput(['title' => '', 'category_id' => 99])));
    assertTrue(isset($e->errors()['title'], $e->errors()['category_id']));
});

test('an organizer cannot change another organizer\'s event (403)', function () use ($organizer, $otherOrganizer): void {
    [$service, $repo] = service();
    $id = $repo->seed($organizer->id, EventStatus::Draft);
    assertThrows(ForbiddenException::class, fn () => $service->update($otherOrganizer, $id, validInput()));
    assertThrows(ForbiddenException::class, fn () => $service->publish($otherOrganizer, $id));
    assertThrows(ForbiddenException::class, fn () => $service->delete($otherOrganizer, $id));
    assertThrows(ForbiddenException::class, fn () => $service->getForUser($otherOrganizer, $id));
});

test('an administrator can change any event', function () use ($organizer, $admin): void {
    [$service, $repo] = service();
    $id = $repo->seed($organizer->id, EventStatus::Draft);
    $updated = $service->update($admin, $id, validInput(['title' => 'Edited by admin']));
    assertSame('Edited by admin', $updated->title());
    assertSame($organizer->id, $updated->organizerId(), 'owner does not change.');
});

test('the 403 check comes before the status check (no state leaked)', function () use ($organizer, $otherOrganizer): void {
    [$service, $repo] = service();
    $id = $repo->seed($organizer->id, EventStatus::Archived);
    assertThrows(ForbiddenException::class, fn () => $service->update($otherOrganizer, $id, validInput()));
});

test('unknown event id returns 404', function () use ($organizer): void {
    [$service] = service();
    assertThrows(NotFoundException::class, fn () => $service->publish($organizer, 999));
});

test('cancelled and archived events cannot be edited (409)', function () use ($organizer): void {
    [$service, $repo] = service();
    foreach ([EventStatus::Cancelled, EventStatus::Archived] as $status) {
        $id = $repo->seed($organizer->id, $status);
        assertThrows(ConflictException::class, fn () => $service->update($organizer, $id, validInput()));
    }
});

test('editing keeps a past start date allowed, changing it to the past is not', function () use ($organizer): void {
    [$service, $repo] = service();
    $id = $repo->seed($organizer->id, EventStatus::Published, '2026-12-01 10:00:00');
    $same = validInput(['starts_at' => '2026-12-01 10:00', 'ends_at' => '2026-12-01 12:30', 'title' => 'Typo fixed']);
    assertSame('Typo fixed', $service->update($organizer, $id, $same)->title());
    $earlier = validInput(['starts_at' => '2026-11-30 10:00', 'ends_at' => '2026-11-30 12:00']);
    $e = assertThrows(ValidationException::class, fn () => $service->update($organizer, $id, $earlier));
    assertTrue(isset($e->errors()['starts_at']));
});

test('only drafts can be deleted', function () use ($organizer): void {
    [$service, $repo] = service();
    $published = $repo->seed($organizer->id, EventStatus::Published);
    assertThrows(ConflictException::class, fn () => $service->delete($organizer, $published));
    $draft = $repo->seed($organizer->id, EventStatus::Draft);
    $service->delete($organizer, $draft);
    assertSame(null, $repo->findById($draft));
});

test('publish: draft -> published', function () use ($organizer): void {
    [$service, $repo] = service();
    $id = $repo->seed($organizer->id, EventStatus::Draft);
    assertSame(EventStatus::Published, $service->publish($organizer, $id)->status());
    assertSame(EventStatus::Published, $repo->findById($id)->status(), 'status is saved.');
});

test('publish validates again: a draft whose date has passed cannot be published (422)', function () use ($organizer): void {
    [$service, $repo] = service();
    $id = $repo->seed($organizer->id, EventStatus::Draft, '2026-11-01 10:00:00');
    $e = assertThrows(ValidationException::class, fn () => $service->publish($organizer, $id));
    assertTrue(isset($e->errors()['starts_at']));
    assertSame(EventStatus::Draft, $repo->findById($id)->status(), 'status unchanged.');
});

test('wrong transitions return 409', function () use ($organizer): void {
    [$service, $repo] = service();
    $published = $repo->seed($organizer->id, EventStatus::Published);
    assertThrows(ConflictException::class, fn () => $service->publish($organizer, $published));
    $draft = $repo->seed($organizer->id, EventStatus::Draft);
    assertThrows(ConflictException::class, fn () => $service->cancel($organizer, $draft));
    assertThrows(ConflictException::class, fn () => $service->archive($organizer, $draft));
    $cancelled = $repo->seed($organizer->id, EventStatus::Cancelled);
    assertThrows(ConflictException::class, fn () => $service->archive($organizer, $cancelled));
});

test('cancel and archive a published event', function () use ($organizer): void {
    [$service, $repo] = service();
    $a = $repo->seed($organizer->id, EventStatus::Published);
    $b = $repo->seed($organizer->id, EventStatus::Published);
    assertSame(EventStatus::Cancelled, $service->cancel($organizer, $a)->status());
    assertSame(EventStatus::Archived, $service->archive($organizer, $b)->status());
});

test('"My events" lists only own events; all events only for an admin', function () use ($organizer, $otherOrganizer, $admin): void {
    [$service, $repo] = service();
    $repo->seed($organizer->id, EventStatus::Draft);
    $repo->seed($organizer->id, EventStatus::Published);
    $repo->seed($otherOrganizer->id, EventStatus::Draft);
    assertSame(2, count($service->listForUser($organizer)));
    assertSame(1, count($service->listForUser($organizer, EventStatus::Published)));
    assertSame(3, count($service->listForUser($admin, null, true)));
    assertThrows(ForbiddenException::class, fn () => $service->listForUser($organizer, null, true));
});

// ---------------------------------------------------------------- JSON and request helpers

echo "JSON and request helpers\n";

test('event JSON uses the shared field names and never contains an e-mail', function () use ($organizer): void {
    [$service] = service();
    $json = $service->create($organizer, validInput())->toArray();
    foreach (['id', 'title', 'starts_at', 'ends_at', 'capacity', 'status', 'category_id', 'organizer_id'] as $key) {
        assertTrue(array_key_exists($key, $json), "missing $key");
    }
    assertTrue(!str_contains(json_encode($json), 'email'), 'no e-mail in the JSON.');
    assertSame(['published'], $json['allowed_transitions']);
});

test('malformed ids, filters and bodies are rejected with 400', function (): void {
    foreach (['abc', '0', '-1', '1.5', '', '12345678901'] as $bad) {
        assertThrows(BadRequestException::class, fn () => Request::id(['id' => $bad]));
    }
    assertSame(42, Request::id(['id' => '42']));
    assertThrows(BadRequestException::class, fn () => Request::statusFilter(['status' => 'deleted']));
    assertThrows(BadRequestException::class, fn () => Request::statusFilter(['status' => ['draft']]));
    assertThrows(BadRequestException::class, fn () => Request::scopeIsAll(['scope' => 'everything']));
    assertThrows(BadRequestException::class, fn () => Request::jsonBody('{"title": '));
    assertThrows(BadRequestException::class, fn () => Request::jsonBody('[1, 2]'));
    assertSame([], Request::jsonBody(''));
    assertSame(['a' => 1], Request::jsonBody('{"a": 1}'));
});

// ---------------------------------------------------------------- summary

echo "\n{$results['passed']} passed, {$results['failed']} failed\n";
exit($results['failed'] === 0 ? 0 : 1);
