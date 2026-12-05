<?php
declare(strict_types=1);

namespace EduEvent\Modules\Registrations;

use Closure;
use EduEvent\Modules\Events\EventsModule;
use EduEvent\Modules\Events\Exception\HttpException;
use EduEvent\Modules\Registrations\Controller\RegistrationController;
use EduEvent\Modules\Registrations\Notification\NotificationPublisherInterface;
use EduEvent\Modules\Registrations\Notification\NullNotificationPublisher;
use EduEvent\Modules\Registrations\Repository\EventProvider;
use EduEvent\Modules\Registrations\Repository\RegistrationRepository;
use EduEvent\Modules\Registrations\Service\CapacityService;
use EduEvent\Modules\Registrations\Service\RegistrationQuery;
use EduEvent\Modules\Registrations\Service\RegistrationService;
use EduEvent\Modules\Registrations\Service\WaitingListService;
use EduEvent\Router;
use PDO;

/**
 * Wires Module 4 together and registers its routes on the shared Router.
 * index.php only calls RegistrationsModule::register($router, fn () => Database::connection()).
 *
 * Objects are created lazily, on the first Module 4 request.
 * Authentication: the same guard as Module 2 (EventsModule::authGuard), so the day Module 1
 * delivers its guard, it is replaced in ONE place for both modules.
 */
final class RegistrationsModule
{
    private ?RegistrationController $controller = null;

    /** @param Closure(): PDO $pdoFactory */
    private function __construct(private readonly Closure $pdoFactory)
    {
    }

    /** @param callable(): PDO $pdoFactory */
    public static function register(Router $router, callable $pdoFactory): void
    {
        $module = new self(Closure::fromCallable($pdoFactory));
        $c = static fn (): RegistrationController => $module->controller();

        $router->add('POST', '/api/events/{id}/registrations', static fn (array $p = []): bool => self::respond(
            static fn () => $c()->register($p)
        ));
        $router->add('GET', '/api/events/{id}/registrations/me', static fn (array $p = []): bool => self::respond(
            static fn () => $c()->mine($p)
        ));
        $router->add('GET', '/api/events/{id}/seats', static fn (array $p = []): bool => self::respond(
            static fn () => $c()->seats($p)
        ));
        $router->add('GET', '/api/events/{id}/waiting-list', static fn (array $p = []): bool => self::respond(
            static fn () => $c()->waitingList($p)
        ));
        $router->add('DELETE', '/api/registrations/{id}', static fn (array $p = []): bool => self::respond(
            static fn () => $c()->cancel($p)
        ));
        $router->add('GET', '/api/users/me/registrations', static fn (): bool => self::respond(
            static fn () => $c()->myRegistrations()
        ));
    }

    /**
     * Callbacks for Module 2: after saving a new capacity call onCapacityChanged($eventId),
     * after cancelling an event call onEventCancelled($eventId).
     */
    public static function waitingListService(PDO $pdo): WaitingListService
    {
        return self::wire($pdo)['waitingList'];
    }

    /** Read-only interface for Modules 3, 5, 6 and 8. */
    public static function query(PDO $pdo): RegistrationQuery
    {
        return self::wire($pdo)['query'];
    }

    /** Selects the notification publisher. When Module 7 is merged, return its adapter here. */
    public static function notifier(): NotificationPublisherInterface
    {
        return new NullNotificationPublisher();
    }

    /**
     * Runs a controller action and writes the response (same rules as Module 2):
     * expected errors (HttpException) become {"error": ...} with their status code,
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
        Router::json($data, $status);
        return true;
    }

    private function controller(): RegistrationController
    {
        if ($this->controller === null) {
            $pdo = ($this->pdoFactory)();
            $w = self::wire($pdo);
            $this->controller = new RegistrationController(
                $w['service'],
                $w['waitingList'],
                $w['query'],
                EventsModule::authGuard($pdo),
            );
        }
        return $this->controller;
    }

    /** @return array{service: RegistrationService, waitingList: WaitingListService, query: RegistrationQuery} */
    private static function wire(PDO $pdo): array
    {
        $registrations = new RegistrationRepository($pdo);
        $events = new EventProvider($pdo);
        $notifier = self::notifier();
        $capacity = new CapacityService($registrations, $events);
        $waitingList = new WaitingListService($registrations, $events, $capacity, $notifier);
        return [
            'service' => new RegistrationService($registrations, $events, $capacity, $waitingList, $notifier),
            'waitingList' => $waitingList,
            'query' => new RegistrationQuery($registrations, $capacity),
        ];
    }
}
