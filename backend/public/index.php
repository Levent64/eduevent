<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Router.php';

require_once __DIR__ . '/../src/Repositories/UserRepository.php';

require_once __DIR__ . '/../src/Services/AuthService.php';
require_once __DIR__ . '/../src/Services/AuthGuard.php';

require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/AdminUserController.php';

use EduEvent\Database;
use EduEvent\Router;

use EduEvent\Repositories\UserRepository;

use EduEvent\Services\AuthService;
use EduEvent\Services\AuthGuard;

use EduEvent\Controllers\AuthController;
use EduEvent\Controllers\AdminUserController;

/*
	CORS
	It allow to frontend React (Vite) to make requests in HTTP
*/

header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/*
	Session, required in order to manage login,logout and to keep the user authenticated 
*/

session_start();

/*
	Dependency creation
*/

$repository = new UserRepository(
    Database::connection()
);

$authService = new AuthService(
    $repository
);

$authGuard = new AuthGuard();

$authController = new AuthController(
    $authService
);

$adminController = new AdminUserController(
    $repository,
    $authGuard
);

/*
	Router initialization
*/

$router = new Router();

/*
	Health check
	Used to check API and Database
*/

$router->add(
    'GET',
    '/api/health',
    function (): void {

        Database::connection()
            ->query('SELECT 1');

        Router::json([
            'status' => 'ok'
        ]);
    }
);

/*
	MODULE 1 i.e. USER MANAGEMENT & AUTHORIZATION
*/

/*
	Authentication
*/

$router->add(
    'POST',
    '/api/auth/register',
    fn () => $authController->register()
);

$router->add(
    'POST',
    '/api/auth/login',
    fn () => $authController->login()
);

$router->add(
    'POST',
    '/api/auth/logout',
    fn () => $authController->logout()
);

$router->add(
    'GET',
    '/api/auth/me',
    fn () => $authController->me()
);

/*
	User profile
	FR-U3 i.e. Edit profile
	FR-U4 i.e. Change password
*/

$router->add(
    'PUT',
    '/api/users/me',
    fn () => $authController->updateProfile()
);

$router->add(
    'PUT',
    '/api/users/me/password',
    fn () => $authController->changePassword()
);

/*
	Admin
	FR-U5 i.e. User administration
*/

$router->add(
    'GET',
    '/api/admin/users',
    fn () => $adminController->listUsers()
);

$router->add(
    'PATCH',
    '/api/admin/users/{id}',
    fn (array $params)
        => $adminController->updateUser(
            (int) $params['id']
        )
);

/*
	MODULE 3 i.e. EVENT CATALOG
*/

$router->add(
    'GET',
    '/api/events',
    function (): void {

        $stmt = Database::connection()
            ->prepare(
                "SELECT
                    e.id,
                    e.title,
                    e.starts_at,
                    e.venue,
                    e.capacity,
                    c.name AS category
                 FROM events e
                 JOIN categories c
                    ON c.id = e.category_id
                 WHERE e.status = 'published'
                 ORDER BY e.starts_at ASC"
            );

        $stmt->execute();

        Router::json(
            $stmt->fetchAll()
        );
    }
);

$router->add(
    'GET',
    '/api/events/{id}',
    function (array $params): void {

        $stmt = Database::connection()
            ->prepare(
                "SELECT
                    e.*,
                    c.name AS category
                 FROM events e
                 JOIN categories c
                    ON c.id = e.category_id
                 WHERE e.id = :id
                 AND e.status = 'published'"
            );

        $stmt->execute([
            'id' => (int)$params['id']
        ]);

        $event = $stmt->fetch();

        if (!$event) {

            Router::json(
                [
                    'error' => 'Event not found'
                ],
                404
            );

            return;
        }

        Router::json($event);
    }
);

/*
	Dispatch
*/

try {

    $router->dispatch(
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI']
    );

} catch (Throwable $exception) {

    error_log(
        $exception->getMessage()
    );

    Router::json(
        [
            'error' => 'Internal server error'
        ],
        500
    );
}
