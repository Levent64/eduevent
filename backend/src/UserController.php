<?php
require_once 'Storage.php';
require_once 'Response.php';

class UserController {
    private $storage;

    public function __construct() {
        $this->storage = new Storage('users.json');
    }

    public function create($input) {
        if (!isset($input['nome_completo']) || !isset($input['email']) || !isset($input['password'])) {
            Response::send(400, ["message" => "Dati incompleti. Richiesti: nome_completo, email, password."]);
        }

        $users = $this->storage->read();
        foreach ($users as $user) {
            if ($user['email'] === $input['email']) {
                Response::send(409, ["message" => "Email già in uso."]);
            }
        }

        $newUser = [
            'id' => uniqid(),
            'nome_completo' => $input['nome_completo'],
            'email' => $input['email'],
            'password' => password_hash($input['password'], PASSWORD_DEFAULT),
            'ruolo' => 'Participant'
        ];

        $users[] = $newUser;
        $this->storage->write($users);

        unset($newUser['password']);
        Response::send(201, ["message" => "Utente registrato", "user" => $newUser]);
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
            Response::send(404, ["message" => "Utente non trovato."]);
        } else {
            $safeUsers = array_map(function($u) {
                unset($u['password']);
                return $u;
            }, $users);
            Response::send(200, $safeUsers);
        }
    }

    public function update($id, $input) {
        if (!$id) Response::send(400, ["message" => "ID utente mancante."]);

        $users = $this->storage->read();
        $userIndex = null;

        foreach ($users as $index => $user) {
            if ($user['id'] === $id) {
                $userIndex = $index;
                break;
            }
        }

        if ($userIndex === null) Response::send(404, ["message" => "Utente non trovato."]);

        if (isset($input['nome_completo'])) $users[$userIndex]['nome_completo'] = $input['nome_completo'];
        if (isset($input['email'])) $users[$userIndex]['email'] = $input['email'];

        if (isset($input['ruolo'])) {
            $ruoliValidi = ['Participant', 'Organizer', 'Admin'];
            if (in_array($input['ruolo'], $ruoliValidi)) {
                $users[$userIndex]['ruolo'] = $input['ruolo'];
            } else {
                Response::send(400, ["message" => "Ruolo non valido."]);
            }
        }

        $this->storage->write($users);
        $updatedUser = $users[$userIndex];
        unset($updatedUser['password']);

        Response::send(200, ["message" => "Utente aggiornato", "user" => $updatedUser]);
    }

    public function delete($id) {
        if (!$id) Response::send(400, ["message" => "ID utente mancante."]);

        $users = $this->storage->read();
        $filteredUsers = array_filter($users, function($u) use ($id) {
            return $u['id'] !== $id;
        });

        if (count($filteredUsers) === count($users)) {
            Response::send(404, ["message" => "Utente non trovato."]);
        }

        $this->storage->write(array_values($filteredUsers));
        Response::send(200, ["message" => "Utente eliminato."]);
    }
}
