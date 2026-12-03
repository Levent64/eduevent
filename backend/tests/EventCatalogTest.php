<?php
declare(strict_types=1);

namespace EduEvent\Tests;

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Router.php';
require_once __DIR__ . '/../src/EventCatalogService.php';

use EduEvent\Database;
use EduEvent\EventAccessDeniedException;
use EduEvent\EventCatalogService;
use EduEvent\EventNotFoundException;
use InvalidArgumentException;
use Throwable;

final class EventCatalogTest
{
    private EventCatalogService $service;
    private int $passed = 0;
    private int $failed = 0;

    public function __construct()
    {
        $this->service = new EventCatalogService(Database::connection());
    }

    public function run(): void
    {
        echo "=== Running Module 3 EventCatalog Automated Tests ===\n\n";

        $this->testPublicCatalogExcludesRestrictedEvents();
        $this->testKeywordSearchByTitle();
        $this->testKeywordSearchByDescription();
        $this->testEmptySearchInputHandling();
        $this->testCategoryFilterById();
        $this->testCategoryFilterByName();
        $this->testLocationFilter();
        $this->testOrganizerFilterById();
        $this->testOrganizerFilterByName();
        $this->testSeatAvailabilityFilter();
        $this->testDateRangeFilter();
        $this->testCombinedFilters();
        $this->testSortingOptions();
        $this->testInvalidSortRejected();
        $this->testInvalidDateFormatRejected();
        $this->testInvertedDateRangeRejected();
        $this->testEventDetailsValid();
        $this->testEventDetailsMalformedId();
        $this->testEventDetailsNotFound();
        $this->testEventDetailsDraftRestricted();
        $this->testEventDetailsArchivedRestricted();
        $this->testSqlInjectionSafety();
        $this->testNoDuplicateRows();

        echo "\n=== Test Results: {$this->passed} passed, {$this->failed} failed ===\n";
        if ($this->failed > 0) {
            exit(1);
        }
    }

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo " [PASS] {$message}\n";
        } else {
            $this->failed++;
            echo " [FAIL] {$message}\n";
        }
    }

    private function testPublicCatalogExcludesRestrictedEvents(): void
    {
        $events = $this->service->getEvents();
        $statuses = array_unique(array_column($events, 'status'));
        $this->assert(
            count($events) > 0 && count($statuses) === 1 && $statuses[0] === 'published',
            'Catalog returns only published events (no draft or archived events)'
        );
    }

    private function testKeywordSearchByTitle(): void
    {
        $events = $this->service->getEvents(['q' => 'symposium']);
        $titles = array_column($events, 'title');
        $this->assert(
            count($events) === 1 && str_contains($titles[0], 'Symposium'),
            'Keyword search matches event title case-insensitively'
        );
    }

    private function testKeywordSearchByDescription(): void
    {
        $events = $this->service->getEvents(['q' => 'neural architectures']);
        $this->assert(
            count($events) === 1 && $events[0]['id'] === 1,
            'Keyword search matches event description'
        );
    }

    private function testEmptySearchInputHandling(): void
    {
        $all = $this->service->getEvents();
        $emptySearch = $this->service->getEvents(['q' => '   ']);
        $this->assert(
            count($all) === count($emptySearch),
            'Empty or whitespace-only search returns all published events gracefully'
        );
    }

    private function testCategoryFilterById(): void
    {
        $events = $this->service->getEvents(['category_id' => 1]); // Conference
        $allCategories = array_unique(array_column($events, 'category'));
        $this->assert(
            count($events) >= 1 && $allCategories === ['Conference'],
            'Filter by category ID returns only events of that category'
        );
    }

    private function testCategoryFilterByName(): void
    {
        $events = $this->service->getEvents(['category' => 'Workshop']);
        $allCategories = array_unique(array_column($events, 'category'));
        $this->assert(
            count($events) >= 1 && $allCategories === ['Workshop'],
            'Filter by category name returns only events of that category'
        );
    }

    private function testLocationFilter(): void
    {
        $events = $this->service->getEvents(['location' => 'Lab B12']);
        $venues = array_unique(array_column($events, 'venue'));
        $this->assert(
            count($events) >= 1 && str_contains($venues[0], 'Lab B12'),
            'Filter by location/venue matches venue correctly'
        );
    }

    private function testOrganizerFilterById(): void
    {
        $events = $this->service->getEvents(['organizer_id' => 2]); // John Smith
        $organizerIds = array_unique(array_column($events, 'organizer_id'));
        $this->assert(
            count($events) >= 1 && $organizerIds === [2],
            'Filter by organizer ID matches organizer correctly'
        );
    }

    private function testOrganizerFilterByName(): void
    {
        $events = $this->service->getEvents(['organizer' => 'Taylor']);
        $organizers = array_unique(array_column($events, 'organizer'));
        $this->assert(
            count($events) >= 1 && str_contains($organizers[0], 'Taylor'),
            'Filter by organizer name matches organizer correctly'
        );
    }

    private function testSeatAvailabilityFilter(): void
    {
        $available = $this->service->getEvents(['available' => '1']);
        $allHaveSeats = array_reduce($available, fn($carry, $e) => $carry && $e['has_available_seats'], true);

        $soldOut = $this->service->getEvents(['available' => '0']);
        $allSoldOut = array_reduce($soldOut, fn($carry, $e) => $carry && !$e['has_available_seats'], true);

        $this->assert(
            $allHaveSeats && $allSoldOut && count($soldOut) >= 1,
            'Filter by seat availability distinguishes available seats from full capacity'
        );
    }

    private function testDateRangeFilter(): void
    {
        $events = $this->service->getEvents([
            'date_from' => '2026-11-01',
            'date_to'   => '2026-11-30',
        ]);
        $allInNov = array_reduce(
            $events,
            fn($carry, $e) => $carry && str_starts_with($e['starts_at'], '2026-11'),
            true
        );
        $this->assert(
            count($events) === 3 && $allInNov,
            'Filter by date range returns events strictly within date range'
        );
    }

    private function testCombinedFilters(): void
    {
        $events = $this->service->getEvents([
            'category'  => 'Workshop',
            'location'  => 'Lab B12',
            'available' => '1',
        ]);
        $this->assert(
            count($events) === 1 && $events[0]['title'] === 'Full-Stack Web Development with React & PHP',
            'Filters work together in combination without resetting each other'
        );
    }

    private function testSortingOptions(): void
    {
        $ascEvents = $this->service->getEvents(['sort' => 'date_asc']);
        $descEvents = $this->service->getEvents(['sort' => 'date_desc']);
        $titleEvents = $this->service->getEvents(['sort' => 'title_asc']);

        $isDateAsc = true;
        for ($i = 0; $i < count($ascEvents) - 1; $i++) {
            if ($ascEvents[$i]['starts_at'] > $ascEvents[$i + 1]['starts_at']) {
                $isDateAsc = false;
                break;
            }
        }

        $isDateDesc = true;
        for ($i = 0; $i < count($descEvents) - 1; $i++) {
            if ($descEvents[$i]['starts_at'] < $descEvents[$i + 1]['starts_at']) {
                $isDateDesc = false;
                break;
            }
        }

        $isTitleAsc = true;
        for ($i = 0; $i < count($titleEvents) - 1; $i++) {
            if (strcasecmp($titleEvents[$i]['title'], $titleEvents[$i + 1]['title']) > 0) {
                $isTitleAsc = false;
                break;
            }
        }

        $this->assert(
            $isDateAsc && $isDateDesc && $isTitleAsc,
            'Sorting options (date_asc, date_desc, title_asc) order results accurately'
        );
    }

    private function testInvalidSortRejected(): void
    {
        $caught = false;
        try {
            $this->service->getEvents(['sort' => 'dangerous_column; DROP TABLE events;--']);
        } catch (InvalidArgumentException $e) {
            $caught = true;
        }
        $this->assert($caught, 'Backend rejects invalid sort parameters not in allowlist');
    }

    private function testInvalidDateFormatRejected(): void
    {
        $caught = false;
        try {
            $this->service->getEvents(['date_from' => 'not-a-date']);
        } catch (InvalidArgumentException $e) {
            $caught = true;
        }
        $this->assert($caught, 'Backend rejects invalid date formats safely');
    }

    private function testInvertedDateRangeRejected(): void
    {
        $caught = false;
        try {
            $this->service->getEvents(['date_from' => '2026-12-31', 'date_to' => '2026-01-01']);
        } catch (InvalidArgumentException $e) {
            $caught = true;
        }
        $this->assert($caught, 'Backend rejects inverted date ranges (date_from > date_to)');
    }

    private function testEventDetailsValid(): void
    {
        $event = $this->service->getEventDetails(1);
        $this->assert(
            $event['id'] === 1 &&
            $event['title'] === 'AI & Machine Learning Symposium 2026' &&
            $event['category'] === 'Conference' &&
            !empty($event['organizer']) &&
            !empty($event['venue']),
            'Event details endpoint returns full event metadata for valid published event'
        );
    }

    private function testEventDetailsMalformedId(): void
    {
        $caught = false;
        try {
            $this->service->getEventDetails('invalid_id');
        } catch (InvalidArgumentException $e) {
            $caught = true;
        }
        $this->assert($caught, 'Event details distinguishes and rejects malformed IDs with 400 error');
    }

    private function testEventDetailsNotFound(): void
    {
        $caught = false;
        try {
            $this->service->getEventDetails(99999);
        } catch (EventNotFoundException $e) {
            $caught = true;
        }
        $this->assert($caught, 'Event details distinguishes non-existent events with 404 error');
    }

    private function testEventDetailsDraftRestricted(): void
    {
        $caught = false;
        try {
            $this->service->getEventDetails(8); // Draft event
        } catch (EventAccessDeniedException $e) {
            $caught = true;
        }
        $this->assert($caught, 'Event details restricts access to draft events with 403 error');
    }

    private function testEventDetailsArchivedRestricted(): void
    {
        $caught = false;
        try {
            $this->service->getEventDetails(9); // Archived event
        } catch (EventAccessDeniedException $e) {
            $caught = true;
        }
        $this->assert($caught, 'Event details restricts access to archived events with 403 error');
    }

    private function testSqlInjectionSafety(): void
    {
        $injectionStrings = [
            "' OR 1=1 --",
            "'; DROP TABLE events; --",
            "admin'--",
            "\" OR \"\"=\"",
        ];

        $safe = true;
        foreach ($injectionStrings as $payload) {
            try {
                $results = $this->service->getEvents(['q' => $payload]);
                // Should simply return 0 results without SQL error
                if (!is_array($results)) {
                    $safe = false;
                }
            } catch (Throwable $e) {
                $safe = false;
            }
        }
        $this->assert($safe, 'SQL injection payloads are safely parameterized and executed without errors');
    }

    private function testNoDuplicateRows(): void
    {
        $events = $this->service->getEvents();
        $ids = array_column($events, 'id');
        $this->assert(
            count($ids) === count(array_unique($ids)),
            'No duplicate event rows when joining categories and organizers'
        );
    }
}

// Execute tests
(new EventCatalogTest())->run();
