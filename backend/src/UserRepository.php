<?php
/**
 * UserRepository
 *
 * Responsabilità:
 * - Gestione della persistenza degli utenti.
 * - Lettura e scrittura del file JSON.
 * - Ricerca e aggiornamento degli utenti.
 *
 * In una futura versione basata su MySQL questa classe
 * verrà sostituita da una implementazione che utilizza PDO.
 */
class UserRepository
{
    private string $dataFile;
	/**
		* Costruttore del repository.
		*
		* @param string $dataFile Percorso del file JSON che contiene gli utenti.
	*/
    public function __construct(string $dataFile)
    {
        $this->dataFile = $dataFile;
    }
	
	/**
		* Carica tutti gli utenti dal file JSON.
		*
		* Se il file non esiste, restituisce una struttura vuota.
		*
		* @return array Struttura completa dei dati.
	*/
    public function loadUsers(): array
    {
        if (!file_exists($this->dataFile)) {
            return ['users' => []];
        }

        $data = json_decode(
            file_get_contents($this->dataFile),
            true
        );

        if (
            !is_array($data) ||
            !isset($data['users']) ||
            !is_array($data['users'])
        ) {
            return ['users' => []];
        }

        return $data;
    }

    public function saveUsers(array $data): void
    {
        file_put_contents(
            $this->dataFile,
            json_encode(
                $data,
                JSON_PRETTY_PRINT |
                JSON_UNESCAPED_UNICODE |
                JSON_UNESCAPED_SLASHES
            )
        );
    }

	/**
		* Cerca un utente tramite username.
		*
		* @param string $username Username da cercare.
		*
		* @return array
		* [
		*   indiceUtente,
		*   datiUtente
		* ]
		*
		* Se non trovato:
		* [null, null]
	*/
    public function findByUsername(string $username): array
    {
        $data = $this->loadUsers();

        foreach ($data['users'] as $index => $user) {

            if (
                isset($user['userName']) &&
                $user['userName'] === $username
            ) {
                return [$index, $user];
            }
        }

        return [null, null];
    }


	/**
	* Crea un nuovo utente.
	*
	* Viene generato automaticamente:
	* - id univoco
	* - data di creazione
	*
	* @param string $username
	* @param string $passwordHash
	* @param string $role
	*
	* @return array Utente creato.
	*/
    public function createUser(
        string $username,
        string $passwordHash,
        string $role
    ): array {

        $data = $this->loadUsers();

        $users = $data['users'];

        $maxId = 0;

        foreach ($users as $user) {

            if (
                isset($user['id']) &&
                $user['id'] > $maxId
            ) {
                $maxId = $user['id'];
            }
        }

        $newUser = [
            'id' => $maxId + 1,
            'userName' => $username,
            'passwordHash' => $passwordHash,
            'role' => $role,
            'createdAt' => gmdate('c')
        ];

        $users[] = $newUser;

        $data['users'] = $users;

        $this->saveUsers($data);

        return $newUser;
    }

    public function updateRole(
        string $username,
        string $newRole
    ): bool {

        $data = $this->loadUsers();

        foreach ($data['users'] as $index => $user) {

            if (
                isset($user['userName']) &&
                $user['userName'] === $username
            ) {

                $data['users'][$index]['role']
                    = $newRole;

                $this->saveUsers($data);

                return true;
            }
        }

        return false;
    }
}