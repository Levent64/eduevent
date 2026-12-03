<?php
declare(strict_types=1);

namespace EduEvent;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use RuntimeException;

class EventNotFoundException extends RuntimeException {}
class EventAccessDeniedException extends RuntimeException {}

final class EventCatalogService
{
    private const ALLOWED_SORTS = [
        'upcoming'   => 'CASE WHEN e.starts_at >= NOW() THEN 0 ELSE 1 END, e.starts_at ASC',
        'date_asc'   => 'e.starts_at ASC',
        'date_desc'  => 'e.starts_at DESC',
        'title_asc'  => 'e.title ASC',
        'title_desc' => 'e.title DESC',
        'title'      => 'e.title ASC',
    ];

    public function __construct(private ?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * Search, filter, and sort published events.
     *
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function getEvents(array $params = []): array
    {
        $sql = "SELECT e.id,
                       e.title,
                       e.description,
                       e.presenter,
                       e.venue,
                       e.starts_at,
                       e.ends_at,
                       e.capacity,
                       e.status,
                       c.id AS category_id,
                       c.name AS category,
                       u.id AS organizer_id,
                       CONCAT(u.first_name, ' ', u.last_name) AS organizer,
                       u.email AS organizer_email,
                       e.capacity AS available_seats,
                       (CASE WHEN e.capacity > 0 THEN 1 ELSE 0 END) AS has_available_seats
                FROM events e
                JOIN categories c ON c.id = e.category_id
                JOIN users u ON u.id = e.organizer_id
                WHERE e.status = 'published'";

        $bindings = [];

        // Keyword search (title and description)
        $search = trim((string) ($params['q'] ?? $params['search'] ?? ''));
        if ($search !== '') {
            $sql .= " AND (e.title LIKE :search_title OR e.description LIKE :search_desc)";
            $bindings['search_title'] = '%' . $search . '%';
            $bindings['search_desc']  = '%' . $search . '%';
        }

        // Category filter (by ID or name)
        $categoryParam = trim((string) ($params['category_id'] ?? $params['category'] ?? ''));
        if ($categoryParam !== '') {
            if (ctype_digit($categoryParam)) {
                $sql .= " AND e.category_id = :category_id";
                $bindings['category_id'] = (int) $categoryParam;
            } else {
                $sql .= " AND c.name = :category_name";
                $bindings['category_name'] = $categoryParam;
            }
        }

        // Location / venue filter
        $locationParam = trim((string) ($params['location'] ?? $params['venue'] ?? ''));
        if ($locationParam !== '') {
            $sql .= " AND e.venue LIKE :venue";
            $bindings['venue'] = '%' . $locationParam . '%';
        }

        // Organizer filter (by ID or name)
        $organizerParam = trim((string) ($params['organizer_id'] ?? $params['organizer'] ?? ''));
        if ($organizerParam !== '') {
            if (ctype_digit($organizerParam)) {
                $sql .= " AND e.organizer_id = :organizer_id";
                $bindings['organizer_id'] = (int) $organizerParam;
            } else {
                $sql .= " AND (CONCAT(u.first_name, ' ', u.last_name) LIKE :org_name OR u.first_name LIKE :org_fname OR u.last_name LIKE :org_lname)";
                $bindings['org_name']  = '%' . $organizerParam . '%';
                $bindings['org_fname'] = '%' . $organizerParam . '%';
                $bindings['org_lname'] = '%' . $organizerParam . '%';
            }
        }

        // Seat availability filter
        // Note: As registration (Module 4) is not yet implemented, availability is based on capacity > 0.
        if (isset($params['available']) && $params['available'] !== '') {
            $available = strtolower(trim((string) $params['available']));
            if (in_array($available, ['1', 'true', 'yes'], true)) {
                $sql .= " AND e.capacity > 0";
            } elseif (in_array($available, ['0', 'false', 'no'], true)) {
                $sql .= " AND e.capacity = 0";
            }
        }

        // Date range filters
        $dateFrom = trim((string) ($params['date_from'] ?? ''));
        $dateTo   = trim((string) ($params['date_to'] ?? ''));

        $parsedDateFrom = null;
        $parsedDateTo   = null;

        if ($dateFrom !== '') {
            $parsedDateFrom = $this->parseDate($dateFrom, 'date_from', '00:00:00');
            $sql .= " AND e.starts_at >= :date_from";
            $bindings['date_from'] = $parsedDateFrom->format('Y-m-d H:i:s');
        }

        if ($dateTo !== '') {
            $parsedDateTo = $this->parseDate($dateTo, 'date_to', '23:59:59');
            $sql .= " AND e.starts_at <= :date_to";
            $bindings['date_to'] = $parsedDateTo->format('Y-m-d H:i:s');
        }

        if ($parsedDateFrom !== null && $parsedDateTo !== null && $parsedDateFrom > $parsedDateTo) {
            throw new InvalidArgumentException('date_from cannot be later than date_to');
        }

        // Sorting
        $sortKey = trim((string) ($params['sort'] ?? 'upcoming'));
        if ($sortKey === '') {
            $sortKey = 'upcoming';
        }

        if (!array_key_exists($sortKey, self::ALLOWED_SORTS)) {
            throw new InvalidArgumentException('Invalid sort parameter: ' . htmlspecialchars($sortKey, ENT_QUOTES, 'UTF-8'));
        }

        $sql .= " ORDER BY " . self::ALLOWED_SORTS[$sortKey];

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);

        /** @var array<int, array<string, mixed>> $results */
        $results = $stmt->fetchAll();

        // Normalize data types for JSON
        foreach ($results as &$row) {
            $row['id'] = (int) $row['id'];
            $row['category_id'] = (int) $row['category_id'];
            $row['organizer_id'] = (int) $row['organizer_id'];
            $row['capacity'] = (int) $row['capacity'];
            $row['available_seats'] = (int) $row['available_seats'];
            $row['has_available_seats'] = (bool) $row['has_available_seats'];
        }

        return $results;
    }

    /**
     * Retrieve single event details.
     *
     * @param mixed $id
     * @return array<string, mixed>
     */
    public function getEventDetails(mixed $id): array
    {
        if (!is_numeric($id) || (int) $id <= 0 || (string)(int)$id !== trim((string)$id)) {
            throw new InvalidArgumentException('Invalid event ID');
        }

        $intId = (int) $id;

        $stmt = $this->pdo->prepare(
            "SELECT e.id,
                    e.title,
                    e.description,
                    e.presenter,
                    e.venue,
                    e.starts_at,
                    e.ends_at,
                    e.capacity,
                    e.status,
                    e.created_at,
                    e.updated_at,
                    c.id AS category_id,
                    c.name AS category,
                    u.id AS organizer_id,
                    CONCAT(u.first_name, ' ', u.last_name) AS organizer,
                    u.email AS organizer_email,
                    e.capacity AS available_seats,
                    (CASE WHEN e.capacity > 0 THEN 1 ELSE 0 END) AS has_available_seats
             FROM events e
             JOIN categories c ON c.id = e.category_id
             JOIN users u ON u.id = e.organizer_id
             WHERE e.id = :id"
        );

        $stmt->execute(['id' => $intId]);
        $event = $stmt->fetch();

        if (!$event) {
            throw new EventNotFoundException('Event not found');
        }

        if ($event['status'] !== 'published') {
            throw new EventAccessDeniedException('This event is not publicly accessible');
        }

        $event['id'] = (int) $event['id'];
        $event['category_id'] = (int) $event['category_id'];
        $event['organizer_id'] = (int) $event['organizer_id'];
        $event['capacity'] = (int) $event['capacity'];
        $event['available_seats'] = (int) $event['available_seats'];
        $event['has_available_seats'] = (bool) $event['has_available_seats'];

        return $event;
    }

    /**
     * Get all categories.
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function getCategories(): array
    {
        $stmt = $this->pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
        $categories = $stmt->fetchAll();
        foreach ($categories as &$c) {
            $c['id'] = (int) $c['id'];
        }
        return $categories;
    }

    /**
     * Get distinct organizers who have published events.
     *
     * @return array<int, array{id: int, name: string, email: string}>
     */
    public function getOrganizers(): array
    {
        $stmt = $this->pdo->query(
            "SELECT DISTINCT u.id, CONCAT(u.first_name, ' ', u.last_name) AS name, u.email
             FROM users u
             JOIN events e ON e.organizer_id = u.id
             WHERE e.status = 'published'
             ORDER BY name ASC"
        );
        $organizers = $stmt->fetchAll();
        foreach ($organizers as &$o) {
            $o['id'] = (int) $o['id'];
        }
        return $organizers;
    }

    /**
     * Get distinct venues from published events.
     *
     * @return array<int, string>
     */
    public function getLocations(): array
    {
        $stmt = $this->pdo->query(
            "SELECT DISTINCT venue
             FROM events
             WHERE status = 'published'
             ORDER BY venue ASC"
        );
        $rows = $stmt->fetchAll();
        return array_column($rows, 'venue');
    }

    private function parseDate(string $rawDate, string $fieldName, string $defaultTime): DateTimeImmutable
    {
        // Accept formats: Y-m-d, Y-m-d H:i:s, or Y-m-d\TH:i:s, or Y-m-d\TH:i
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $rawDate . ' ' . $defaultTime);
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/', $rawDate)) {
            $normalized = str_replace('T', ' ', $rawDate);
            if (strlen($normalized) === 16) {
                $normalized .= ':00';
            }
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $normalized);
        } else {
            throw new InvalidArgumentException("Invalid date format for {$fieldName}. Expected YYYY-MM-DD");
        }

        if ($parsed === false) {
            throw new InvalidArgumentException("Invalid calendar date for {$fieldName}");
        }

        return $parsed;
    }
}
