<?php
declare(strict_types=1);

namespace EduEvent;

/**
 * Router minimale per EduEvent.
 *
 * Responsabilità:
 * - Registrare le route dell'applicazione.
 * - Associare una route ad un handler.
 * - Estrarre eventuali parametri dall'URL.
 * - Restituire risposte JSON.
 *
 * Esempio:
 *
 * $router->add(
 *     'GET',
 *     '/api/users/{id}',
 *     function(array $params) {
 *         Router::json($params);
 *     }
 * );
 */
final class Router
{
    /**
     * Elenco delle route registrate.
     *
     * Struttura:
     * [
     *     [
     *         METHOD,
     *         PATTERN,
     *         HANDLER
     *     ]
     * ]
     *
     * @var array<int, array{string,string,callable}>
     */
    private array $routes = [];

    /**
     * Registra una nuova route.
     *
     * @param string $method HTTP Method
     * @param string $pattern URL Pattern
     * @param callable $handler Funzione eseguita
     */
    public function add(
        string $method,
        string $pattern,
        callable $handler
    ): void {

        $this->routes[] = [
            strtoupper($method),
            $pattern,
            $handler
        ];
    }

    /**
     * Cerca una route compatibile
     * ed esegue il relativo handler.
     *
     * Esempio:
     *
     * Route:
     * /api/users/{id}
     *
     * URL:
     * /api/users/5
     *
     * Parametri:
     * ['id' => 5]
     *
     * @param string $method HTTP Method
     * @param string $uri URI richiesta
     */
    public function dispatch(
        string $method,
        string $uri
    ): void {

        $path = parse_url(
            $uri,
            PHP_URL_PATH
        ) ?: '/';

        foreach (
            $this->routes as
            [$routeMethod, $pattern, $handler]
        ) {

            $regex =
                '#^'
                . preg_replace(
                    '#\{(\w+)\}#',
                    '(?P<$1>[^/]+)',
                    $pattern
                )
                . '$#';

            if (
                $routeMethod === strtoupper($method)
                &&
                preg_match(
                    $regex,
                    $path,
                    $matches
                )
            ) {

                /**
                 * Mantiene esclusivamente
                 * i parametri nominati.
                 */
                $params = array_filter(
                    $matches,
                    'is_string',
                    ARRAY_FILTER_USE_KEY
                );

                $handler($params);

                return;
            }
        }

        self::json(
            [
                'error' =>
                'Route not found'
            ],
            404
        );
    }

    /**
     * Invia una risposta JSON.
     *
     * @param mixed $data Dati da serializzare
     * @param int $status HTTP Status Code
     */
    public static function json(
        mixed $data,
        int $status = 200
    ): void {

        http_response_code($status);

        header(
            'Content-Type: application/json; charset=utf-8'
        );

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE
        );

        exit;
    }
}
