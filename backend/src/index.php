<?php
require_once 'Response.php';
require_once 'UserController.php';

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = explode('/', trim($uri, '/'));

$endpoint = $uri[0] ?? '';
$id = $uri[1] ?? null;

$controller = new UserController();
$input = json_decode(file_get_contents('php://input'), true) ?? [];

if ($endpoint === 'login') {
    if ($method === 'POST') {
        $controller->login($input);
    } else {
        Response::send(405, ["message" => "Method not allowed."]);
    }
    exit();
}

if ($endpoint !== 'users') {
    Response::send(404, ["message" => "Endpoint not found. Use /users or /login."]);
}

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
        break;
}
