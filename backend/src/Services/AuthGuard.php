<?php
declare(strict_types=1);

namespace EduEvent\Services;

final class AuthGuard
{
    public function requireLogin(): void
    {
        if (!isset($_SESSION['user'])) {

            http_response_code(401);

            echo json_encode([
                'error' => 'Authentication required'
            ]);

            exit;
        }
    }

    public function requireAdmin(): void
    {
        $this->requireLogin();

        if (
            $_SESSION['user']['role']
            !== 'admin'
        ) {

            http_response_code(403);

            echo json_encode([
                'error' => 'Admin required'
            ]);

            exit;
        }
    }

    public function currentUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }
}