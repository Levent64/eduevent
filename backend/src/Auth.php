<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Response.php';

use EduEvent\Database;

class Auth {
    private const TTL_SECONDS = 8 * 3600;

    public static function issueToken(int $userId): string {
        $header = self::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::base64UrlEncode(json_encode([
            'sub' => $userId,
            'iat' => time(),
            'exp' => time() + self::TTL_SECONDS,
        ]));

        return "$header.$payload." . self::sign("$header.$payload");
    }

    public static function requireUser(): array {
        $user = self::currentUser();
        if ($user === null) {
            Response::send(401, ["message" => "Authentication required."]);
        }
        return $user;
    }

    public static function requireAdmin(): array {
        $user = self::requireUser();
        if ($user['role'] !== 'admin') {
            Response::send(403, ["message" => "Admin access required."]);
        }
        return $user;
    }

    public static function currentUser(): ?array {
        $userId = self::verifyToken(self::bearerToken());
        if ($userId === null) {
            return null;
        }

        $stmt = Database::connection()->prepare(
            "SELECT u.id, u.first_name, u.last_name, u.email, r.name AS role
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.id = :id AND u.is_active = 1"
        );
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }

        $user['id'] = (int) $user['id'];
        return $user;
    }

    private static function verifyToken(?string $token): ?int {
        $parts = explode('.', $token ?? '');
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $parts;
        if (!hash_equals(self::sign("$header.$payload"), $signature)) {
            return null;
        }

        $claims = json_decode(self::base64UrlDecode($payload), true);
        if (!is_array($claims) || !is_int($claims['sub'] ?? null) || !is_int($claims['exp'] ?? null)) {
            return null;
        }

        return $claims['exp'] > time() ? $claims['sub'] : null;
    }

    private static function bearerToken(): ?string {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            return $matches[1];
        }
        return null;
    }

    private static function sign(string $data): string {
        $secret = getenv('AUTH_SECRET');
        if ($secret === false || $secret === '') {
            throw new RuntimeException('AUTH_SECRET is not set: cannot sign or verify tokens.');
        }
        return self::base64UrlEncode(hash_hmac('sha256', $data, $secret, true));
    }

    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'), true) ?: '';
    }
}
