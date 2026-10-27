<?php
declare(strict_types=1);

namespace EduEvent\Controllers;
use EduEvent\Services\AuthService;
use EduEvent\Router;

/*require_once __DIR__ . '/../Services/AuthService.php';
require_once __DIR__ . '/../Router.php';*/

final class AuthController
{
    public function __construct(
        private AuthService $authService
    ) {}

    public function register(): void
    {
        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        $this->authService->register(
            $data['email'],
            $data['password'],
            $data['firstName'],
            $data['lastName']
        );

        Router::json(
            ['registered' => true],
            201
        );
    }

    public function login(): void
    {
        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        Router::json(
            $this->authService->login(
                $data['email'],
                $data['password']
            )
        );
    }

    public function logout(): void
    {
        $this->authService->logout();

        Router::json([
            'loggedOut' => true
        ]);
    }

    public function me(): void
    {
        Router::json(
            $this->authService->me()
        );
    }

    public function updateProfile(): void
    {
        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        $userId =
            $_SESSION['user']['id'];

        $this->authService
            ->updateProfile(
                $userId,
                $data['firstName'],
                $data['lastName'],
                $data['email']
            );

        Router::json([
            'profileUpdated' => true
        ]);
    }

    public function changePassword(): void
    {
        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        $userId =
            $_SESSION['user']['id'];

        $this->authService
            ->changePassword(
                $userId,
                $data['currentPassword'],
                $data['newPassword']
            );

        Router::json([
            'passwordChanged' => true
        ]);
    }
}