<?php
declare(strict_types=1);

namespace EduEvent\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(
        private PDO $pdo
    ) {
    }

    public function findByEmail(
        string $email
    ): ?array {

        $stmt = $this->pdo->prepare(
            "SELECT
                u.*,
                r.name AS role
             FROM users u
             JOIN roles r
                ON r.id = u.role_id
             WHERE u.email = :email"
        );

        $stmt->execute([
            'email' => $email
        ]);

        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findById(
        int $id
    ): ?array {

        $stmt = $this->pdo->prepare(
            "SELECT
                u.*,
                r.name AS role
             FROM users u
             JOIN roles r
                ON r.id = u.role_id
             WHERE u.id = :id"
        );

        $stmt->execute([
            'id' => $id
        ]);

        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function create(
        string $email,
        string $passwordHash,
        string $firstName,
        string $lastName
    ): void {

        $stmt = $this->pdo->prepare(
            "INSERT INTO users(
                role_id,
                email,
                password_hash,
                first_name,
                last_name
            )
            VALUES(
                3,
                :email,
                :passwordHash,
                :firstName,
                :lastName
            )"
        );

        $stmt->execute([
            'email' => $email,
            'passwordHash' => $passwordHash,
            'firstName' => $firstName,
            'lastName' => $lastName
        ]);
    }

    public function findAll(): array
    {
        return $this->pdo
            ->query(
                "SELECT
                    u.id,
                    u.email,
                    u.first_name,
                    u.last_name,
                    u.is_active,
                    r.name AS role
                 FROM users u
                 JOIN roles r
                    ON r.id = u.role_id
                 ORDER BY u.id"
            )
            ->fetchAll();
    }

    public function updateProfile(
        int $userId,
        string $firstName,
        string $lastName,
        string $email
    ): void {

        $stmt = $this->pdo->prepare(
            "UPDATE users
             SET
                first_name = :firstName,
                last_name = :lastName,
                email = :email
             WHERE id = :id"
        );

        $stmt->execute([
            'firstName' => $firstName,
            'lastName' => $lastName,
            'email' => $email,
            'id' => $userId
        ]);
    }

    public function updatePassword(
        int $userId,
        string $passwordHash
    ): void {

        $stmt = $this->pdo->prepare(
            "UPDATE users
             SET password_hash = :passwordHash
             WHERE id = :id"
        );

        $stmt->execute([
            'passwordHash' => $passwordHash,
            'id' => $userId
        ]);
    }

    public function getRoleIdByName(
        string $role
    ): ?int {

        $stmt = $this->pdo->prepare(
            "SELECT id
             FROM roles
             WHERE name = :role"
        );

        $stmt->execute([
            'role' => $role
        ]);

        $row = $stmt->fetch();

        return $row
            ? (int)$row['id']
            : null;
    }

    public function updateRole(
        int $userId,
        int $roleId
    ): void {

        $stmt = $this->pdo->prepare(
            "UPDATE users
             SET role_id = :roleId
             WHERE id = :id"
        );

        $stmt->execute([
            'roleId' => $roleId,
            'id' => $userId
        ]);
    }

    public function deactivate(
        int $userId
    ): void {

        $stmt = $this->pdo->prepare(
            "UPDATE users
             SET is_active = 0
             WHERE id = :id"
        );

        $stmt->execute([
            'id' => $userId
        ]);
    }
}