<?php
require_once __DIR__ . '/Storage.php';
require_once __DIR__ . '/Response.php';

class UserController {
    private $storage;

    public function __construct() {
        $this->storage = new Storage(__DIR__ . '/users.json');
    }

    public function login($input) {
        if (empty($input['email']) || empty($input['password'])) {
            Response::send(400, ["message" => "Incomplete data. Required: email, password."]);
        }

        $users = $this->storage->read();
        foreach ($users as $user) {
            if ($user['email'] === trim($input['email'])) {
                if (password_verify($input['password'], $user['password'])) {
                    unset($user['password']);
                    Response::send(200, [
                        "message" => "Login successful.",
                        "user" => $user
                    ]);
                }
                break;
            }
        }

        Response::send(401, ["message" => "Invalid email or password."]);
    }

    public function create($input) {
        if (empty(trim($input['name'] ?? '')) || empty(trim($input['email'] ?? '')) || empty($input['password'])) {
            Response::send(400, ["message" => "Incomplete data. Required: name, email, password."]);
        }

        $email = trim($input['email']);
        $users = $this->storage->read();

        foreach ($users as $user) {
            if ($user['email'] === $email) {
                Response::send(409, ["message" => "Email already in use."]);
            }
        }

        $newUser = [
            'id' => uniqid(),
            'name' => trim($input['name']),
            'email' => $email,
            'password' => password_hash($input['password'], PASSWORD_DEFAULT),
            'role' => 'participant'
        ];

        $users[] = $newUser;
        $this->storage->write($users);

        unset($newUser['password']);
        Response::send(201, [
            "message" => "User registered successfully.",
            "user" => $newUser
        ]);
    }

    public function read($id = null) {
        $users = $this->storage->read();
        if ($id) {
            foreach ($users as $user) {
                if ($user['id'] === $id) {
                    unset($user['password']);
                    Response::send(200, $user);
                }
            }
            Response::send(404, ["message" => "User not found."]);
        } else {
            $safeUsers = array_map(function($user) {
                unset($user['password']);
                return $user;
            }, $users);
            Response::send(200, $safeUsers);
        }
    }

    public function update($id, $input) {
        if (!$id) {
            Response::send(400, ["message" => "Missing user ID."]);
        }

        $users = $this->storage->read();
        $userIndex = null;

        foreach ($users as $index => $user) {
            if ($user['id'] === $id) {
                $userIndex = $index;
                break;
            }
        }

        if ($userIndex === null) {
            Response::send(404, ["message" => "User not found."]);
        }

        if (isset($input['name']) && trim($input['name']) !== '') {
            $users[$userIndex]['name'] = trim($input['name']);
        }

        if (isset($input['email']) && trim($input['email']) !== '') {
            $users[$userIndex]['email'] = trim($input['email']);
        }

        if (isset($input['role'])) {
            $validRoles = ['participant', 'organizer', 'admin'];
            if (in_array($input['role'], $validRoles)) {
                $users[$userIndex]['role'] = $input['role'];
            } else {
                Response::send(400, ["message" => "Invalid role."]);
            }
        }

        $this->storage->write($users);
        $updatedUser = $users[$userIndex];
        unset($updatedUser['password']);

        Response::send(200, [
            "message" => "User updated successfully.",
            "user" => $updatedUser
        ]);
    }

    public function delete($id) {
        if (!$id) {
            Response::send(400, ["message" => "Missing user ID."]);
        }

        $users = $this->storage->read();
        $filteredUsers = array_filter($users, function($user) use ($id) {
            return $user['id'] !== $id;
        });

        if (count($filteredUsers) === count($users)) {
            Response::send(404, ["message" => "User not found."]);
        }

        $this->storage->write(array_values($filteredUsers));
        Response::send(200, ["message" => "User deleted successfully."]);
    }
}
