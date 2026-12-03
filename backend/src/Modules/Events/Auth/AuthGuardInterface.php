<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Auth;

use EduEvent\Modules\Events\Exception\ForbiddenException;
use EduEvent\Modules\Events\Exception\UnauthorizedException;

/**
 * What Module 2 needs from authentication (IAuthGuard in the design).
 *
 * Module 1 has not delivered its AuthGuard yet, so Module 2 depends only on this
 * interface. When Module 1 is merged, an adapter around its AuthGuard implements
 * this interface and replaces SessionAuthGuard in EventsModule::authGuard() –
 * nothing else in Module 2 changes.
 */
interface AuthGuardInterface
{
    /** The logged-in user, or null when nobody is logged in. */
    public function currentUser(): ?AuthUser;

    /**
     * Returns the logged-in user if their role is in $roles.
     *
     * @param list<string> $roles e.g. ['organizer', 'admin']
     * @throws UnauthorizedException 401 when nobody is logged in
     * @throws ForbiddenException 403 when the role is not allowed
     */
    public function requireRole(array $roles): AuthUser;
}
