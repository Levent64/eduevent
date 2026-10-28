<?php
declare(strict_types=1);

namespace EduEvent\Controllers;

use EduEvent\Repositories\UserRepository;
use EduEvent\Services\AuthGuard;
use EduEvent\Router;

final class AdminUserController
{
    public function __construct(
        private UserRepository $repository,
        private AuthGuard $guard
    ) {}

    public function listUsers(): void
    {
        $this->guard->requireAdmin();

        Router::json(
            $this->repository->findAll()
        );
    }

    public function updateUser(
        int $userId
    ): void {

        $this->guard->requireAdmin();

        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (
            isset($data['role'])
        ) {

            $roleId =
                $this->repository
                    ->getRoleIdByName(
                        $data['role']
                    );

            if ($roleId === null) {

                Router::json(
                    [
                        'error' =>
                        'Invalid role'
                    ],
                    400
                );

                return;
            }

            $this->repository
                ->updateRole(
                    $userId,
                    $roleId
                );
        }

        if (
            isset($data['active']) &&
            $data['active'] === false
        ) {

            $this->repository
                ->deactivate(
                    $userId
                );
        }

        Router::json([
            'updated' => true
        ]);
    }
}