<?php
/**
	* AuthService
	*
	* Contiene la logica applicativa relativa a:
	* - registrazione utenti
	* - login
	* - validazione ruoli
	* - controllo autorizzazioni
	*
	* Segue il principio Single Responsibility:
	* la logica di business è separata dalla persistenza.
*/
class AuthService
{
    private UserRepository $repository;

	/**
		* Ruoli support*ti dal sistema EduEvent.
		*
		* admin:
		*  Gestione completa.
		*
		* organizer:
		*  Gestione eventi.
		*
		**participant:
		*  Partecipazione ag*i eventi.
	*/
    private const ALLOWED_ROLES = [
        'admin',
        'organizer',
        'participant'
    ];

    public function __construct(
        UserRepository $repository
    ) {
        $this->repository = $repository;
    }


		/**
		* Verifica che il ruolo esista.
		*
		* @param string $role
		*
		* @throws Exception
		*
		* @return string
	*/
    public function validateRole(
        string $role
    ): string {

        if (
            !in_array(
                $role,
                self::ALLOWED_ROLES,
                true
            )
        ) {
            throw new Exception(
                'Invalid role'
            );
        }

        return $role;
    }
	
	
	
	/**
		* Registra un nuovo utente.
		*
		* Operazioni:
		* 1. Controlla che l'utente non esista.
		* 2. Valida username e password.
		**3. Valida il ruolo.
		* 4. Genera l'hash della password.
		* 5. Salva l*utente.
		*
		* @throws Exception
		** * @return array
	*/
    public function register(
        string $username,
        string $password,
        string $role
    ): array {

        [$index, $existing]
            = $this->repository
            ->findByUsername($username);

        if ($existing !== null) {

            throw new Exception(
                'User already exists'
            );
        }

        if (
            !preg_match(
                '/^[a-zA-Z0-9_]{3,30}$/',
                $username
            )
        ) {

            throw new Exception(
                'Invalid username'
            );
        }

        if (strlen($password) < 8) {

            throw new Exception(
                'Password must contain at least 8 characters'
            );
        }

        $this->validateRole($role);

        if ($role === 'admin') {

            throw new Exception(
                'Admin cannot self register'
            );
        }

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        return $this->repository
            ->createUser(
                $username,
                $passwordHash,
                $role
            );
    }
	
	/**
		* Autenticazione di un utente.
		*
		* Utilizza password_verify()
		* per confrontare la password con l'hash salvato.
		*
		* @param string $username
		* @param string $password
		**
		* @throws Exception
		*
		* @return array
	*/
    public function login(
        string $username,
        string $password
    ): array {

        [$index, $user]
            = $this->repository
            ->findByUsername($username);

        if ($user === null) {

            throw new Exception(
                'User not found'
            );
        }

        if (
            !password_verify(
                $password,
                $user['passwordHash']
            )
        ) {

            throw new Exception(
                'Invalid password'
            );
        }

        return $user;
    }


/**
	* Controllo RBAC (Role Based Access Control).
	*
	* Gerarchia:
	*
	* admin       -> livello 3
	* organizer   -> livello 2
	* participant -> livello 1
	*
	* Un ruolo può accedere solamente
	* alle risorse del proprio livello
	* o inferiori.
	*
	* @return bool
 */
    public function hasRoleAccess(
        string $currentRole,
        string $requiredRole
    ): bool {

        $levels = [
            'participant' => 1,
            'organizer' => 2,
            'admin' => 3
        ];

        if (
            !isset($levels[$currentRole]) ||
            !isset($levels[$requiredRole])
        ) {
            return false;
        }

        return
            $levels[$currentRole]
            >=
            $levels[$requiredRole];
    }
}