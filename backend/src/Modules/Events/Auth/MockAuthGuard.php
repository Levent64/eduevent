<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Auth;

use PDO;

/**
 * DEVELOPMENT ONLY – used while Module 1 has no working login (agreed in the
 * architecture: "until M1 delivers AuthGuard, group 1 works with a mock").
 *
 * Enabled only when EVENTS_AUTH_MODE=mock. The current user is the account whose
 * e-mail is in EVENTS_MOCK_USER (default: the sample organizer from db/seed).
 * For API tests (Postman) another account can be chosen per request with the
 * header  X-Mock-User: <e-mail>  – e.g. to test that organizer 2 gets 403.
 * Real role and id come from the database, so all rules are tested for real.
 */
final class MockAuthGuard extends AbstractAuthGuard
{
    public const HEADER = 'HTTP_X_MOCK_USER';

    public function __construct(PDO $pdo, private readonly string $defaultEmail)
    {
        parent::__construct($pdo);
    }

    protected function resolveUser(): ?AuthUser
    {
        $email = trim((string) ($_SERVER[self::HEADER] ?? ''));
        if ($email === '') {
            $email = $this->defaultEmail;
        }
        if (strtolower($email) === 'none') {
            return null; // lets API tests check the 401 response
        }
        return $this->loadByEmail($email);
    }
}
