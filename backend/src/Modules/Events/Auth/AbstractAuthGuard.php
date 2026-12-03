<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Auth;

use EduEvent\Modules\Events\Exception\ForbiddenException;
use EduEvent\Modules\Events\Exception\UnauthorizedException;
use PDO;

/** Shared part of the guards: load the user's role from the users / roles tables. */
abstract class AbstractAuthGuard implements AuthGuardInterface
{
    private ?AuthUser $cached = null;
    private bool $resolved = false;

    public function __construct(protected readonly PDO $pdo)
    {
    }

    /** The id or e-mail that identifies the current user, depending on the guard. */
    abstract protected function resolveUser(): ?AuthUser;

    public function currentUser(): ?AuthUser
    {
        if (!$this->resolved) {
            $this->cached = $this->resolveUser();
            $this->resolved = true;
        }
        return $this->cached;
    }

    public function requireRole(array $roles): AuthUser
    {
        $user = $this->currentUser();
        if ($user === null) {
            throw new UnauthorizedException('You must be logged in.');
        }
        if (!$user->hasAnyRole($roles)) {
            throw new ForbiddenException('Your role is not allowed to do this.');
        }
        return $user;
    }

    protected function loadById(int $id): ?AuthUser
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id'
        );
        $stmt->execute(['id' => $id]);
        return $this->toUser($stmt->fetch(PDO::FETCH_ASSOC));
    }

    protected function loadByEmail(string $email): ?AuthUser
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = :email'
        );
        $stmt->execute(['email' => $email]);
        return $this->toUser($stmt->fetch(PDO::FETCH_ASSOC));
    }

    private function toUser(array|false $row): ?AuthUser
    {
        return $row ? new AuthUser((int) $row['id'], (string) $row['role']) : null;
    }
}
