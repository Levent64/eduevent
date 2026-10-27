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
                'Email already exists'
            );
        }

        if (
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {
            throw new RuntimeException(
                'Invalid email'
            );
        }

        if (strlen($password) < 8) {
            throw new RuntimeException(
                'Password must contain at least 8 characters'
            );
        }

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $this->repository->create(
            $email,
            $passwordHash,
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
            !$user['is_active']
        ) {
            throw new RuntimeException(
                'Account disabled'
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

    public function logout(): void
    {
        $_SESSION = [];

        session_destroy();
    }

    public function me(): ?array
    {
        return $_SESSION['user']
            ?? null;
    }

    public function updateProfile(
        int $userId,
        string $firstName,
        string $lastName,
        string $email
    ): void {

        $this->repository
            ->updateProfile(
                $userId,
                $firstName,
                $lastName,
                $email
            );
    }

    public function changePassword(
        int $userId,
        string $currentPassword,
        string $newPassword
    ): void {

        $user =
            $this->repository
                ->findById($userId);

        if (!$user) {
            throw new RuntimeException(
                'User not found'
            );
        }

        if (
            !password_verify(
                $currentPassword,
                $user['password_hash']
            )
        ) {
            throw new RuntimeException(
                'Current password is incorrect'
            );
        }

        $newHash = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        $this->repository
            ->updatePassword(
                $userId,
                $newHash
            );
    }
}