<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Auth;

/**
 * Production guard: uses Module 1's login.
 * The client sends "Authorization: Bearer <token>" (token returned by POST /api/login);
 * Module 1's \Auth::currentUser() verifies it and loads the active user with their role.
 */
final class TokenAuthGuard extends AbstractAuthGuard
{
    protected function resolveUser(): ?AuthUser
    {
        $user = \Auth::currentUser();
        return $user === null ? null : new AuthUser((int) $user['id'], (string) $user['role']);
    }
}
