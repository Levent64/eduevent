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

// Reference data for catalog filters
$router->add('GET', '/api/categories', function () use ($catalogService): void {
    Router::json($catalogService->getCategories());
});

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
