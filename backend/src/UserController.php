<?php
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Response.php';

use EduEvent\Database;

class UserController {
    private const SELECT_USER =
        "SELECT u.id, u.first_name, u.last_name, u.email, r.name AS role
         FROM users u
         JOIN roles r ON r.id = u.role_id";

    private const MIN_PASSWORD_LENGTH = 6;

    // MySQL error codes
    private const DUPLICATE_ENTRY = 1062;
    private const ROW_IS_REFERENCED = 1451;

    private PDO $db;

    public function __construct() {
        $this->db = Database::connection();
    }

    public function login($input) {
        $email = $this->text($input, 'email');
        $password = $input['password'] ?? '';

        if ($email === '' || !is_string($password) || $password === '') {
            Response::send(400, ["message" => "Incomplete data. Required: email, password."]);
        }

        $stmt = $this->db->prepare("SELECT id, password_hash, is_active FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, $row['password_hash'])) {
            Response::send(401, ["message" => "Invalid email or password."]);
        }
        if (!$row['is_active']) {
            Response::send(403, ["message" => "This account has been deactivated."]);
        }

        $user = $this->findById((int) $row['id']);
        Response::send(200, [
            "message" => "Login successful.",
            "token" => Auth::issueToken($user['id']),
            "user" => $user
        ]);
    }

    public function create($input) {
        $firstName = $this->text($input, 'first_name');
        $lastName = $this->text($input, 'last_name');
        $email = $this->text($input, 'email');
        $password = $input['password'] ?? '';

        if ($firstName === '' || $lastName === '' || $email === '' || !is_string($password) || $password === '') {
            Response::send(400, ["message" => "Incomplete data. Required: first_name, last_name, email, password."]);
        }
        $this->validateName($firstName, 'First name');
        $this->validateName($lastName, 'Last name');
        $this->validateEmail($email);
        if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            Response::send(400, ["message" => "Password must be at least " . self::MIN_PASSWORD_LENGTH . " characters long."]);
        }
        $this->assertEmailAvailable($email);

        $stmt = $this->db->prepare(
            "INSERT INTO users (role_id, email, password_hash, first_name, last_name)
             VALUES ((SELECT id FROM roles WHERE name = 'participant'), :email, :password_hash, :first_name, :last_name)"
        );
        try {
            $stmt->execute([
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);
        } catch (PDOException $e) {
            $this->rethrowUnlessEmailTaken($e);
        }

        $user = $this->findById((int) $this->db->lastInsertId());
        Response::send(201, [
            "message" => "User registered successfully.",
            "token" => Auth::issueToken($user['id']),
            "user" => $user
        ]);
    }

    public function me() {
        Response::send(200, Auth::requireUser());
    }

    public function read($id = null) {
        if ($id === null) {
            Auth::requireAdmin();
            $users = $this->db->query(self::SELECT_USER . " ORDER BY u.id")->fetchAll();
            Response::send(200, array_map([$this, 'format'], $users));
        }

        $this->requireSelfOrAdmin($id);
        Response::send(200, $this->findOrFail($id));
    }

    public function update($id, $input) {
        $currentUser = $this->requireSelfOrAdmin($id);

        if (array_key_exists('role', $input) && $currentUser['role'] !== 'admin') {
            Response::send(403, ["message" => "Only an admin can change a role."]);
        }

        $this->findOrFail($id);

        $fields = [];
        $params = ['id' => $id];

        foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $column => $label) {
            if (array_key_exists($column, $input)) {
                $value = $this->text($input, $column);
                if ($value === '') {
                    Response::send(400, ["message" => "$label cannot be empty."]);
                }
                $this->validateName($value, $label);
                $fields[] = "$column = :$column";
                $params[$column] = $value;
            }
        }

        if (array_key_exists('email', $input)) {
            $email = $this->text($input, 'email');
            $this->validateEmail($email);
            $this->assertEmailAvailable($email, $id);
            $fields[] = "email = :email";
            $params['email'] = $email;
        }

        if (array_key_exists('role', $input)) {
            $stmt = $this->db->prepare("SELECT id FROM roles WHERE name = :name");
            $stmt->execute(['name' => is_string($input['role']) ? $input['role'] : '']);
            $roleId = $stmt->fetchColumn();
            if ($roleId === false) {
                Response::send(400, ["message" => "Invalid role."]);
            }
            $fields[] = "role_id = :role_id";
            $params['role_id'] = $roleId;
        }

        if (!$fields) {
            Response::send(400, ["message" => "Nothing to update. Allowed fields: first_name, last_name, email, role."]);
        }

        try {
            $this->db->prepare("UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id")->execute($params);
        } catch (PDOException $e) {
            $this->rethrowUnlessEmailTaken($e);
        }

        Response::send(200, [
            "message" => "User updated successfully.",
            "user" => $this->findById($id)
        ]);
    }

    public function delete($id) {
        $admin = Auth::requireAdmin();

        if ($id === null) {
            Response::send(400, ["message" => "Missing user ID."]);
        }
        if ($id === $admin['id']) {
            Response::send(400, ["message" => "You cannot delete your own account."]);
        }

        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        try {
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === self::ROW_IS_REFERENCED) {
                Response::send(409, ["message" => "This user still owns events and cannot be deleted."]);
            }
            throw $e;
        }

        if ($stmt->rowCount() === 0) {
            Response::send(404, ["message" => "User not found."]);
        }
        Response::send(200, ["message" => "User deleted successfully."]);
    }

    private function requireSelfOrAdmin($id): array {
        $currentUser = Auth::requireUser();

        if ($id === null) {
            Response::send(400, ["message" => "Missing user ID."]);
        }
        if ($currentUser['id'] !== $id && $currentUser['role'] !== 'admin') {
            Response::send(403, ["message" => "You can only access your own profile."]);
        }
        return $currentUser;
    }

    private function findById(int $id): ?array {
        $stmt = $this->db->prepare(self::SELECT_USER . " WHERE u.id = :id");
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();
        return $user ? $this->format($user) : null;
    }

    private function findOrFail(int $id): array {
        $user = $this->findById($id);
        if ($user === null) {
            Response::send(404, ["message" => "User not found."]);
        }
        return $user;
    }

    private function format(array $user): array {
        $user['id'] = (int) $user['id'];
        return $user;
    }

    private function assertEmailAvailable(string $email, ?int $exceptId = null): void {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $ownerId = $stmt->fetchColumn();

        if ($ownerId !== false && (int) $ownerId !== $exceptId) {
            Response::send(409, ["message" => "Email already in use."]);
        }
    }

    private function rethrowUnlessEmailTaken(PDOException $e): void {
        if (($e->errorInfo[1] ?? null) === self::DUPLICATE_ENTRY) {
            Response::send(409, ["message" => "Email already in use."]);
        }
        throw $e;
    }

    private function validateName(string $value, string $label): void {
        if (mb_strlen($value) > 80) {
            Response::send(400, ["message" => "$label is too long (80 characters max)."]);
        }
    }

    private function validateEmail(string $email): void {
        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::send(400, ["message" => "Invalid email address."]);
        }
    }

    private function text($input, string $key): string {
        $value = $input[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }
}
