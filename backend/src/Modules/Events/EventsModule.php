<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events;

use Closure;
use EduEvent\Modules\Events\Auth\AuthGuardInterface;
use EduEvent\Modules\Events\Auth\MockAuthGuard;
use EduEvent\Modules\Events\Auth\TokenAuthGuard;
use EduEvent\Modules\Events\Controller\CategoryController;
use EduEvent\Modules\Events\Controller\EventController;
use EduEvent\Modules\Events\Exception\HttpException;
use EduEvent\Modules\Events\Http\Request;
use EduEvent\Modules\Events\Repository\CategoryRepository;
use EduEvent\Modules\Events\Repository\EventRepository;
use EduEvent\Modules\Events\Service\EventService;
use EduEvent\Modules\Events\Validation\EventValidator;
use EduEvent\Router;
use PDO;

/**
 * Wires Module 2 together and registers its routes on the shared Router.
 * index.php only calls EventsModule::register($router, fn () => Database::connection()).
 *
 * Objects are created lazily, on the first Module 2 request, so other modules'
 * routes pay nothing for this module.
 */
final class EventsModule
{
    /** EVENTS_AUTH_MODE=mock enables the development guard; anything else uses Module 1's token login. */
    public const AUTH_MODE_ENV = 'EVENTS_AUTH_MODE';
    public const MOCK_USER_ENV = 'EVENTS_MOCK_USER';
    public const DEFAULT_MOCK_USER = 'm2.organizer1@eduevent.test';

    private ?EventController $eventController = null;
    private ?CategoryController $categoryController = null;

    /** @param Closure(): PDO $pdoFactory */
    private function __construct(private readonly Closure $pdoFactory)
    {
    }

    /** @param callable(): PDO $pdoFactory */
    public static function register(Router $router, callable $pdoFactory): void
    {
        $module = new self(Closure::fromCallable($pdoFactory));

        $events = static fn (): EventController => $module->events();
        $categories = static fn (): CategoryController => $module->categories();

        // Organizer dashboard
        $router->add('GET', '/api/organizer/events', static fn (): bool => self::respond(
            static fn () => $events()->listMine($_GET)
        ));
        $router->add('GET', '/api/organizer/events/{id}', static fn (array $p = []): bool => self::respond(
            static fn () => $events()->show($p)
        ));

        // Event management (GET /api/events and GET /api/events/{id} belong to the Module 3 catalogue)
        $router->add('POST', '/api/events', static fn (): bool => self::respond(
            static fn () => $events()->create(Request::jsonBody())
        ));
        $router->add('PUT', '/api/events/{id}', static fn (array $p = []): bool => self::respond(
            static fn () => $events()->update($p, Request::jsonBody())
        ));
        $router->add('DELETE', '/api/events/{id}', static fn (array $p = []): bool => self::respond(
            static fn () => $events()->delete($p)
        ));
        $router->add('POST', '/api/events/{id}/publish', static fn (array $p = []): bool => self::respond(
            static fn () => $events()->publish($p)
        ));
        $router->add('POST', '/api/events/{id}/cancel', static fn (array $p = []): bool => self::respond(
            static fn () => $events()->cancel($p)
        ));
        $router->add('POST', '/api/events/{id}/archive', static fn (array $p = []): bool => self::respond(
            static fn () => $events()->archive($p)
        ));

        // Categories
        $router->add('GET', '/api/categories', static fn (): bool => self::respond(
            static fn () => $categories()->list()
        ));
        $router->add('POST', '/api/categories', static fn (): bool => self::respond(
            static fn () => $categories()->create(Request::jsonBody())
        ));
        $router->add('PUT', '/api/categories/{id}', static fn (array $p = []): bool => self::respond(
            static fn () => $categories()->rename($p, Request::jsonBody())
        ));
        $router->add('DELETE', '/api/categories/{id}', static fn (array $p = []): bool => self::respond(
            static fn () => $categories()->delete($p)
        ));
    }

    /** Selects the guard: Module 1's token login, or the development mock when EVENTS_AUTH_MODE=mock. */
    public static function authGuard(PDO $pdo): AuthGuardInterface
    {
        if (getenv(self::AUTH_MODE_ENV) === 'mock') {
            $email = getenv(self::MOCK_USER_ENV) ?: self::DEFAULT_MOCK_USER;
            return new MockAuthGuard($pdo, $email);
        }
        return new TokenAuthGuard($pdo);
    }

    /**
     * Runs a controller action and writes the response.
     * Expected errors (HttpException) become {"error": ...} with their status code;
     * anything else bubbles up to the 500 handler in index.php.
     *
     * @param Closure(): array{0: int, 1: mixed} $action
     */
    private static function respond(Closure $action): bool
    {
        try {
            [$status, $data] = $action();
        } catch (HttpException $e) {
            Router::json($e->toResponse(), $e->statusCode());
            return true;
        }
        if ($status === 204) {
            http_response_code(204);
            return true;
        }
        Router::json($data, $status);
        return true;
    }

    private function events(): EventController
    {
        if ($this->eventController === null) {
            $pdo = ($this->pdoFactory)();
            $service = new EventService(
                new EventRepository($pdo),
                new CategoryRepository($pdo),
                new EventValidator(),
            );
            $this->eventController = new EventController($service, self::authGuard($pdo));
        }
        return $this->eventController;
    }

    private function categories(): CategoryController
    {
        if ($this->categoryController === null) {
            $pdo = ($this->pdoFactory)();
            $this->categoryController = new CategoryController(new CategoryRepository($pdo), self::authGuard($pdo));
        }
        return $this->categoryController;
    }
}
