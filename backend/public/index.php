<?php
declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'EduEvent\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Router.php';
require_once __DIR__ . '/../src/EventCatalogService.php';
require_once __DIR__ . '/../src/Response.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/UserController.php';

use EduEvent\Database;
use EduEvent\EventAccessDeniedException;
use EduEvent\EventCatalogService;
use EduEvent\EventNotFoundException;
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
$catalogService = new EventCatalogService();

// Health check
$router->add('GET', '/api/health', function (): void {
    Database::connection()->query('SELECT 1');
    Router::json(['status' => 'ok']);
});

// --- Module 1: user management and authorization (backend/src/UserController.php, backend/src/Auth.php) ---
// Protected routes expect "Authorization: Bearer <token>" (token returned by login / register).
$jsonBody = static function (): array {
    $input = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($input) ? $input : [];
};
$userId = static function (array $p): int {
    $id = $p['id'] ?? '';
    if (!ctype_digit($id)) {
        Response::send(404, ['message' => 'User not found.']);
    }
    return (int) $id;
};

$router->add('POST', '/api/login', static fn () => (new UserController())->login($jsonBody()));
$router->add('GET', '/api/me', static fn () => (new UserController())->me());
$router->add('POST', '/api/users', static fn () => (new UserController())->create($jsonBody()));
$router->add('GET', '/api/users', static fn () => (new UserController())->read(null));
$router->add('GET', '/api/users/{id}', static fn (array $p) => (new UserController())->read($userId($p)));
$router->add('PUT', '/api/users/{id}', static fn (array $p) => (new UserController())->update($userId($p), $jsonBody()));
$router->add('DELETE', '/api/users/{id}', static fn (array $p) => (new UserController())->delete($userId($p)));

// --- Module 2: event management (backend/src/Modules/Events, routes listed in docs/module-2-events.md) ---
// POST /api/events, PUT|DELETE /api/events/{id}, POST /api/events/{id}/publish|cancel|archive,
// GET /api/organizer/events, GET|POST /api/categories, PUT|DELETE /api/categories/{id}
require_once __DIR__ . '/../src/Modules/Events/bootstrap.php';
\EduEvent\Modules\Events\EventsModule::register($router, static fn (): PDO => Database::connection());

// --- Module 4: participant registration and waiting list (backend/src/Modules/Registrations, docs/module-4-registrations.md) ---
// POST /api/events/{id}/registrations, GET /api/events/{id}/registrations/me, GET /api/events/{id}/seats,
// GET /api/events/{id}/waiting-list, DELETE /api/registrations/{id}, GET /api/users/me/registrations
require_once __DIR__ . '/../src/Modules/Registrations/bootstrap.php';
\EduEvent\Modules\Registrations\RegistrationsModule::register($router, static fn (): PDO => Database::connection());

// --- Module 3: catalog, search, filtering ---
// Reference data for catalog filters.
// GET /api/categories is served by Module 2 (owner of the categories table, same [{id, name}] JSON).

$router->add('GET', '/api/organizers', function () use ($catalogService): void {
    Router::json($catalogService->getOrganizers());
});

$router->add('GET', '/api/locations', function () use ($catalogService): void {
    Router::json($catalogService->getLocations());
});

// Module 3: Event Catalog listing with search, filtering, and sorting
$router->add('GET', '/api/events', function () use ($catalogService): void {
    try {
        $events = $catalogService->getEvents($_GET);
        Router::json($events);
    } catch (InvalidArgumentException $e) {
        Router::json(['error' => $e->getMessage()], 400);
    }
});

// Module 3: Event details
$router->add('GET', '/api/events/{id}', function (array $params) use ($catalogService): void {
    try {
        $event = $catalogService->getEventDetails($params['id'] ?? null);
        Router::json($event);
    } catch (InvalidArgumentException $e) {
        Router::json(['error' => $e->getMessage()], 400);
    } catch (EventNotFoundException $e) {
        Router::json(['error' => $e->getMessage()], 404);
    } catch (EventAccessDeniedException $e) {
        Router::json(['error' => $e->getMessage()], 403);
    }
});

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    Router::json(['error' => 'Internal server error'], 500);
}
