<?php

/**
 * EduEvent - Module 1
 * User Management & Authorization API
 *
 * Responsabilità:
 * - Registrazione utenti
 * - Login utenti
 * - Logout utenti
 * - Verifica sessione attiva
 * - Gestione ruoli
 * - Controllo autorizzazioni (RBAC)
 *
 * Architettura:
 * - api.php          -> Presentation Layer / Controller
 * - AuthService.php -> Business Logic Layer
 * - UserRepository.php -> Persistence Layer
 *
 * Comunicazione:
 * - HTTP POST
 * - JSON Request / Response
 * - Sessioni PHP
 */

require_once 'UserRepository.php';
require_once 'AuthService.php';

/**
 * Header JSON.
 * Tutte le risposte saranno serializzate in formato JSON.
 */
header('Content-Type: application/json; charset=utf-8');

/**
 * CORS Configuration
 *
 * Necessaria per consentire al frontend React
 * (eseguito su localhost:5173) di effettuare chiamate AJAX.
 */
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST, OPTIONS');

/**
 * Gestione richieste preflight.
 *
 * Il browser invia automaticamente una richiesta OPTIONS
 * prima di una richiesta cross-origin contenente credenziali.
 */
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Avvia o ripristina la sessione PHP.
 *
 * Le informazioni dell'utente autenticato verranno
 * memorizzate in $_SESSION.
 */
session_start();

/**
 * Invia una risposta JSON e termina l'esecuzione.
 *
 * @param int $status Codice HTTP
 * @param array $body Contenuto della risposta
 */
function respond(
    int $status,
    array $body
): void {

    http_response_code($status);

    echo json_encode(
        $body,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}

/**
 * Verifica che un campo esista nel payload
 * e che contenga una stringa non vuota.
 *
 * @param array $payload Payload JSON ricevuto
 * @param string $field Nome del campo richiesto
 *
 * @return string Valore validato
 */
function requireStringField(
    array $payload,
    string $field
): string {

    if (
        !isset($payload[$field]) ||
        !is_string($payload[$field])
    ) {

        respond(
            400,
            [
                'error' =>
                $field . ' is required'
            ]
        );
    }

    $value = trim($payload[$field]);

    if ($value === '') {

        respond(
            400,
            [
                'error' =>
                $field . ' cannot be empty'
            ]
        );
    }

    return $value;
}

/**
 * Durante lo sviluppo locale non imponiamo HTTPS.
 *
 * In produzione invece tutte le richieste
 * devono essere eseguite tramite HTTPS.
 */
$isLocalhost =
    ($_SERVER['SERVER_NAME'] ?? '') === 'localhost'
    ||
    ($_SERVER['SERVER_NAME'] ?? '') === '127.0.0.1';

if (
    !$isLocalhost &&
    (
        empty($_SERVER['HTTPS']) ||
        $_SERVER['HTTPS'] === 'off'
    )
) {

    respond(
        400,
        [
            'error' => 'HTTPS required'
        ]
    );
}

/**
 * L'API accetta esclusivamente richieste POST.
 */
if (
    $_SERVER['REQUEST_METHOD']
    !== 'POST'
) {

    respond(
        405,
        [
            'error' => 'POST required'
        ]
    );
}

/**
 * Lettura del payload JSON inviato dal client.
 */
$payload = json_decode(
    file_get_contents('php://input'),
    true
);

/**
 * Verifica che il body contenga JSON valido.
 */
if (!is_array($payload)) {

    respond(
        400,
        [
            'error' => 'Invalid JSON'
        ]
    );
}

/**
 * Inizializzazione repository e servizio.
 *
 * UserRepository:
 * accesso ai dati persistenti.
 *
 * AuthService:
 * logica applicativa.
 */
$repository = new UserRepository(
    __DIR__ . '/users.json'
);

$auth = new AuthService(
    $repository
);

/**
 * Determina quale operazione eseguire.
 */
$action = requireStringField(
    $payload,
    'action'
);

try {

    switch ($action) {

        /**
         * Health Check.
         *
         * Permette di verificare rapidamente
         * se il backend è raggiungibile.
         */
        case 'health':

            respond(
                200,
                [
                    'status' => 'ok'
                ]
            );

        /**
         * Registrazione nuovo utente.
         *
         * Richiede:
         * - userName
         * - userPassword
         * - userRole
         */
        case 'register':

            $user = $auth->register(
                requireStringField(
                    $payload,
                    'userName'
                ),
                requireStringField(
                    $payload,
                    'userPassword'
                ),
                requireStringField(
                    $payload,
                    'userRole'
                )
            );

            respond(
                201,
                [
                    'registered' => true,
                    'user' => $user
                ]
            );

        /**
         * Login.
         *
         * Se le credenziali sono corrette,
         * vengono salvate le informazioni
         * dell'utente in sessione.
         */
        case 'login':

            $user = $auth->login(
                requireStringField(
                    $payload,
                    'userName'
                ),
                requireStringField(
                    $payload,
                    'userPassword'
                )
            );

            $_SESSION['userId']
                = $user['id'];

            $_SESSION['userName']
                = $user['userName'];

            $_SESSION['userRole']
                = $user['role'];

            respond(
                200,
                [
                    'authenticated' => true,
                    'userId' => $user['id'],
                    'userName' => $user['userName'],
                    'userRole' => $user['role']
                ]
            );

        /**
         * Logout.
         *
         * Elimina i dati della sessione
         * e invalida il cookie.
         */
        case 'logout':

            $_SESSION = [];

            if (
                ini_get(
                    'session.use_cookies'
                )
            ) {

                $params =
                    session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }

            session_destroy();

            respond(
                200,
                [
                    'loggedOut' => true
                ]
            );

        /**
         * Restituisce i dati
         * dell'utente autenticato.
         *
         * Utilizzato dal frontend React
         * all'avvio dell'applicazione.
         */
        case 'me':

            if (
                !isset(
                    $_SESSION['userId']
                )
            ) {

                respond(
                    401,
                    [
                        'authenticated' => false
                    ]
                );
            }

            respond(
                200,
                [
                    'authenticated' => true,
                    'userId' => $_SESSION['userId'],
                    'userName' => $_SESSION['userName'],
                    'userRole' => $_SESSION['userRole']
                ]
            );

        /**
         * Cambio ruolo utente.
         *
         * Solo gli amministratori
         * possono modificare i ruoli.
         */
        case 'assignRole':

            if (
                !isset(
                    $_SESSION['userRole']
                )
            ) {

                respond(
                    401,
                    [
                        'error' =>
                        'Authentication required'
                    ]
                );
            }

            if (
                $_SESSION['userRole']
                !== 'admin'
            ) {

                respond(
                    403,
                    [
                        'error' =>
                        'Admin role required'
                    ]
                );
            }

            $newRole =
                requireStringField(
                    $payload,
                    'newRole'
                );

            $auth->validateRole(
                $newRole
            );

            $repository->updateRole(
                requireStringField(
                    $payload,
                    'targetUserName'
                ),
                $newRole
            );

            respond(
                200,
                [
                    'roleUpdated' => true
                ]
            );

        /**
         * Role Based Access Control.
         *
         * Permette al frontend o ad altri
         * moduli di verificare se il ruolo
         * corrente soddisfa i requisiti.
         */
        case 'checkAccess':

            if (
                !isset(
                    $_SESSION['userRole']
                )
            ) {

                respond(
                    401,
                    [
                        'error' =>
                        'Authentication required'
                    ]
                );
            }

            $requiredRole =
                requireStringField(
                    $payload,
                    'requiredRole'
                );

            $authorized =
                $auth->hasRoleAccess(
                    $_SESSION['userRole'],
                    $requiredRole
                );

            respond(
                $authorized ? 200 : 403,
                [
                    'authorized' => $authorized,
                    'userRole' => $_SESSION['userRole'],
                    'requiredRole' => $requiredRole
                ]
            );

        /**
         * Azione non riconosciuta.
         */
        default:

            respond(
                400,
                [
                    'error' =>
                    'Unknown action'
                ]
            );
    }

} catch (Exception $exception) {

    /**
     * Gestione centralizzata delle eccezioni.
     */
    respond(
        400,
        [
            'error' =>
            $exception->getMessage()
        ]
    );
}