<?php
declare(strict_types=1);

$apiUrl = rtrim(getenv('API_URL') ?: 'http://localhost/api', '/');
$adminEmail = getenv('TEST_ADMIN_EMAIL') ?: 'admin@eduevent.local';
$adminPassword = getenv('TEST_ADMIN_PASSWORD') ?: 'Admin123!';

$passed = 0;
$failed = 0;

/** @return array{0: int, 1: mixed} HTTP status and decoded JSON body */
function call(string $method, string $path, ?array $body = null, ?string $token = null): array {
    global $apiUrl;

    $headers = ['Content-Type: application/json'];
    if ($token !== null) {
        $headers[] = "Authorization: Bearer $token";
    }

    $response = file_get_contents($apiUrl . $path, false, stream_context_create(['http' => [
        'method' => $method,
        'header' => implode("\r\n", $headers),
        'content' => $body === null ? '' : json_encode($body),
        'ignore_errors' => true,
    ]]));
    if ($response === false) {
        fwrite(STDERR, "Cannot reach the API at $apiUrl\n");
        exit(2);
    }

    preg_match('#^HTTP/\S+ (\d{3})#', $http_response_header[0], $matches);
    return [(int) $matches[1], json_decode($response, true)];
}

function check(string $name, bool $condition): void {
    global $passed, $failed;
    $condition ? $passed++ : $failed++;
    echo ($condition ? "[PASS] " : "[FAIL] ") . $name . "\n";
}

$run = bin2hex(random_bytes(4));
$aliceEmail = "alice.$run@test.local";
$bobEmail = "bob.$run@test.local";

echo "=== Module 1 user API tests ($apiUrl) ===\n\n";

[$status, $body] = call('GET', '/health');
check('health check responds', $status === 200 && ($body['status'] ?? null) === 'ok');

// --- Registration ---
[$status, $body] = call('POST', '/users', [
    'first_name' => 'Alice', 'last_name' => 'Tester', 'email' => $aliceEmail, 'password' => 'secret1',
]);
$alice = $body['user'] ?? [];
$aliceToken = $body['token'] ?? '';
check('register returns 201 with a token', $status === 201 && $aliceToken !== '');
check('new accounts are participants', ($alice['role'] ?? null) === 'participant');
check('register does not leak the password hash', !isset($alice['password']) && !isset($alice['password_hash']));

[$status] = call('POST', '/users', [
    'first_name' => 'Alice', 'last_name' => 'Again', 'email' => $aliceEmail, 'password' => 'secret1',
]);
check('register with a taken email returns 409', $status === 409);

[$status] = call('POST', '/users', [
    'first_name' => 'Bad', 'last_name' => 'Email', 'email' => 'not-an-email', 'password' => 'secret1',
]);
check('register with an invalid email returns 400', $status === 400);

[$status] = call('POST', '/users', [
    'first_name' => 'Sneaky', 'last_name' => 'Admin', 'email' => "sneaky.$run@test.local", 'password' => 'secret1', 'role' => 'admin',
]);
[, $sneaky] = call('POST', '/login', ['email' => "sneaky.$run@test.local", 'password' => 'secret1']);
check('register ignores a requested role', $status === 201 && ($sneaky['user']['role'] ?? null) === 'participant');
$sneakyId = $sneaky['user']['id'] ?? 0;

[, $body] = call('POST', '/users', [
    'first_name' => 'Bob', 'last_name' => 'Tester', 'email' => $bobEmail, 'password' => 'secret2',
]);
$bob = $body['user'] ?? [];
$bobToken = $body['token'] ?? '';

// --- Login ---
[$status] = call('POST', '/login', ['email' => $aliceEmail, 'password' => 'wrong-password']);
check('login with a wrong password returns 401', $status === 401);

[$status, $body] = call('POST', '/login', ['email' => $aliceEmail, 'password' => 'secret1']);
check('login returns 200 with a token and the user', $status === 200 && !empty($body['token']) && ($body['user']['id'] ?? null) === $alice['id']);

[$status, $body] = call('POST', '/login', ['email' => $adminEmail, 'password' => $adminPassword]);
$admin = $body['user'] ?? [];
$adminToken = $body['token'] ?? '';
check('seeded admin can log in', $status === 200 && ($admin['role'] ?? null) === 'admin');

// --- Token handling ---
[$status, $body] = call('GET', '/me', null, $aliceToken);
check('GET /me returns the token owner', $status === 200 && ($body['email'] ?? null) === $aliceEmail);

[$status] = call('GET', '/me');
check('GET /me without a token returns 401', $status === 401);

[$status] = call('GET', '/me', null, substr($aliceToken, 0, -2) . 'xx');
check('a tampered token returns 401', $status === 401);

$parts = explode('.', $aliceToken);
$forgedPayload = rtrim(strtr(base64_encode(json_encode(['sub' => $admin['id'] ?? 1, 'iat' => time(), 'exp' => time() + 3600])), '+/', '-_'), '=');
[$status] = call('GET', '/me', null, "{$parts[0]}.$forgedPayload.{$parts[2]}");
check('a token with a forged user id returns 401', $status === 401);

// --- GET /users: admin only ---
[$status] = call('GET', '/users');
check('GET /users without a token returns 401', $status === 401);

[$status] = call('GET', '/users', null, $aliceToken);
check('GET /users as a participant returns 403', $status === 403);

[$status, $body] = call('GET', '/users', null, $adminToken);
check('GET /users as an admin returns the list', $status === 200 && in_array($aliceEmail, array_column($body ?? [], 'email'), true));
check('the list does not leak password hashes', !isset($body[0]['password_hash']) && !isset($body[0]['password']));

[$status] = call('GET', "/users/{$alice['id']}", null, $aliceToken);
check('a user can read their own profile', $status === 200);

[$status] = call('GET', "/users/{$bob['id']}", null, $aliceToken);
check("a user cannot read someone else's profile (403)", $status === 403);

// --- PUT /users/{id} ---
[$status] = call('PUT', "/users/{$alice['id']}", ['first_name' => 'Alicia']);
check('update without a token returns 401', $status === 401);

[$status, $body] = call('PUT', "/users/{$alice['id']}", ['first_name' => 'Alicia', 'last_name' => 'Renamed'], $aliceToken);
check('a user can edit their own profile', $status === 200 && ($body['user']['first_name'] ?? null) === 'Alicia' && ($body['user']['last_name'] ?? null) === 'Renamed');

[$status] = call('PUT', "/users/{$bob['id']}", ['first_name' => 'Hacked'], $aliceToken);
[, $body] = call('GET', "/users/{$bob['id']}", null, $bobToken);
check("a user cannot edit someone else's profile (403)", $status === 403 && ($body['first_name'] ?? null) === 'Bob');

[$status] = call('PUT', "/users/{$alice['id']}", ['role' => 'admin'], $aliceToken);
[, $body] = call('GET', '/me', null, $aliceToken);
check('a user cannot change their own role (403)', $status === 403 && ($body['role'] ?? null) === 'participant');

[$status] = call('PUT', "/users/{$alice['id']}", ['email' => $bobEmail], $aliceToken);
[, $body] = call('GET', '/me', null, $aliceToken);
check('update to a taken email returns 409', $status === 409 && ($body['email'] ?? null) === $aliceEmail);

[$status] = call('PUT', "/users/{$alice['id']}", ['email' => strtoupper($bobEmail)], $aliceToken);
check('email uniqueness ignores letter case (409)', $status === 409);

[$status] = call('PUT', "/users/{$alice['id']}", ['first_name' => 'Alice', 'email' => $aliceEmail], $aliceToken);
check('a user can keep their own email when updating', $status === 200);

[$status] = call('PUT', "/users/{$alice['id']}", ['email' => 'not-an-email'], $aliceToken);
check('update with an invalid email returns 400', $status === 400);

[$status, $body] = call('PUT', "/users/{$bob['id']}", ['role' => 'organizer'], $adminToken);
check('an admin can change a role', $status === 200 && ($body['user']['role'] ?? null) === 'organizer');

[$status] = call('PUT', "/users/{$bob['id']}", ['role' => 'superuser'], $adminToken);
check('an invalid role returns 400', $status === 400);

[$status] = call('PUT', "/users/{$alice['id']}", ['email' => $bobEmail], $adminToken);
check('an admin also gets 409 for a taken email', $status === 409);

[$status] = call('PUT', '/users/999999999', ['first_name' => 'Nobody'], $adminToken);
check('updating an unknown user returns 404', $status === 404);

// --- DELETE /users/{id}: admin only ---
[$status] = call('DELETE', "/users/{$bob['id']}");
check('delete without a token returns 401', $status === 401);

[$status] = call('DELETE', "/users/{$bob['id']}", null, $aliceToken);
check('delete as a participant returns 403', $status === 403);

[$status] = call('DELETE', "/users/{$alice['id']}", null, $aliceToken);
check('a participant cannot delete their own account either (403)', $status === 403);

[$status] = call('DELETE', "/users/{$admin['id']}", null, $adminToken);
check('an admin cannot delete their own account (400)', $status === 400);

[$status] = call('DELETE', "/users/{$bob['id']}", null, $adminToken);
check('an admin can delete a user', $status === 200);

[$status] = call('GET', '/me', null, $bobToken);
check("a deleted user's token stops working (401)", $status === 401);

[$status] = call('DELETE', "/users/{$bob['id']}", null, $adminToken);
check('deleting an unknown user returns 404', $status === 404);

// --- Cleanup ---
call('DELETE', "/users/{$alice['id']}", null, $adminToken);
call('DELETE', "/users/$sneakyId", null, $adminToken);

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
