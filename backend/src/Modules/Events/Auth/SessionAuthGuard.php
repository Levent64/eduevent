<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Auth;

/**
 * Production guard: reads the logged-in user id from the PHP session
 * ($_SESSION['user_id']) and loads the role from the database.
 *
 * Assumption to confirm with Module 1: their login stores the user id under
 * $_SESSION['user_id']. If they choose another key, only this class changes.
 */
final class SessionAuthGuard extends AbstractAuthGuard
{
    public const SESSION_KEY = 'user_id';

    protected function resolveUser(): ?AuthUser
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $id = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
            return null;
        }
        return $this->loadById((int) $id);
    }
}
