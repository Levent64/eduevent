<?php
declare(strict_types=1);

namespace EduEvent\Services;

use EduEvent\Repositories\UserRepository;
use RuntimeException;

final class AuthService
{
    public function __construct(
        private UserRepository $repository
    ) {
    }

    public function register(
        string $email,
        string $password,
        string $firstName,
        string $lastName
    ): void {

        if (
            $this->repository
                ->findByEmail($email)
        ) {

            throw new RuntimeException(
                'Email already used'
            );
        }

        $hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $this->repository->create(
            $email,
            $hash,
            $firstName,
            $lastName
        );
    }

    public function login(
        string $email,
        string $password
    ): array {

        $user =
            $this->repository
                 ->findByEmail($email);

        if (!$user) {
            throw new RuntimeException(
                'User not found'
            );
        }

        if (
            !password_verify(
                $password,
                $user['password_hash']
            )
        ) {
            throw new RuntimeException(
                'Invalid password'
            );
        }

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        return $_SESSION['user'];
    }
}