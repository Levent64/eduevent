<?php
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Response.php';
require_once __DIR__ . '/../src/UserController.php';

use EduEvent\Database;

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = explode('/', trim($uri, '/'));

if (($uri[0] ?? '') !== 'api') {
    Response::send(404, ["message" => "Not found. API routes start with /api."]);
}

$endpoint = $uri[1] ?? '';
$id = $uri[2] ?? null;

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}

try {
    switch ($endpoint) {
        case 'health':
            Database::connection()->query('SELECT 1');
            Response::send(200, ["status" => "ok"]);
            break;

        case 'login':
            if ($method !== 'POST') {
                Response::send(405, ["message" => "Method not allowed."]);
            }
            (new UserController())->login($input);
            break;

        case 'me':
            if ($method !== 'GET') {
                Response::send(405, ["message" => "Method not allowed."]);
            }
            (new UserController())->me();
            break;

        case 'users':
            if ($id !== null) {
                if (!ctype_digit($id)) {
                    Response::send(404, ["message" => "User not found."]);
                }
                $id = (int) $id;
            }

            $controller = new UserController();
            switch ($method) {
                case 'POST':
                    $controller->create($input);
                    break;
                case 'GET':
                    $controller->read($id);
                    break;
                case 'PUT':
                    $controller->update($id, $input);
                    break;
                case 'DELETE':
                    $controller->delete($id);
                    break;
                default:
                    Response::send(405, ["message" => "Method not allowed."]);
            }
            break;

        default:
            Response::send(404, ["message" => "Endpoint not found. Use /api/users, /api/login or /api/me."]);
    }
} catch (Throwable $e) {
    error_log($e);
    Response::send(500, ["message" => "Internal server error."]);
}
