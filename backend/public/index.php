<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Router.php';

use EduEvent\Database;
use EduEvent\Router;

// CORS for the React dev server (Vite, port 5173)
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$router = new Router();

// Check that the API and the database are responding
$router->add('GET', '/api/health', function (): void {
    Database::connection()->query('SELECT 1');
    Router::json(['status' => 'ok']);
});

// --- Module 1: user management and authorization (to be implemented) ---
// POST /api/auth/register, POST /api/auth/login, POST /api/auth/logout, GET/PUT /api/users/me

// --- Module 2: event management (backend/src/Modules/Events, routes listed in docs/module-2-events.md) ---
// POST /api/events, PUT /api/events/{id}, DELETE /api/events/{id}, POST /api/events/{id}/publish
require_once __DIR__ . '/../src/Modules/Events/bootstrap.php';
\EduEvent\Modules\Events\EventsModule::register($router, static fn (): PDO => Database::connection());

// --- Module 3: catalog, search, filtering (skeleton) ---
$router->add('GET', '/api/events', function (): void {
    $stmt = Database::connection()->prepare(
        "SELECT e.id, e.title, e.starts_at, e.venue, e.capacity, c.name AS category
         FROM events e
         JOIN categories c ON c.id = e.category_id
         WHERE e.status = 'published'
         ORDER BY e.starts_at ASC"
    );
    $stmt->execute();
    Router::json($stmt->fetchAll());
});

$router->add('GET', '/api/events/{id}', function (array $params): void {
    $stmt = Database::connection()->prepare(
        "SELECT e.*, c.name AS category
         FROM events e
         JOIN categories c ON c.id = e.category_id
         WHERE e.id = :id AND e.status = 'published'"
    );
    $stmt->execute(['id' => (int) $params['id']]);
    $event = $stmt->fetch();
    $event ? Router::json($event) : Router::json(['error' => 'Event not found'], 404);
});

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    Router::json(['error' => 'Internal server error'], 500);
}
