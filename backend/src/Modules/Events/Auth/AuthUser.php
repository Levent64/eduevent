<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Auth;

/** The logged-in user as Module 2 needs it: id and role name (roles.name). */
final class AuthUser
{
    public const ADMIN = 'admin';
    public const ORGANIZER = 'organizer';
    public const PARTICIPANT = 'participant';

    public function __construct(
        public readonly int $id,
        public readonly string $role,
    ) {
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ADMIN;
    }

    /** @param list<string> $roles */
    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
