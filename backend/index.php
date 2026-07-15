<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Request.php';
require_once __DIR__ . '/Response.php';
require_once __DIR__ . '/JwtHelper.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/AuthMiddleware.php';

// Load controllers
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/FarmController.php';
require_once __DIR__ . '/controllers/FieldController.php';
require_once __DIR__ . '/controllers/SensorController.php';
require_once __DIR__ . '/controllers/RuleController.php';
require_once __DIR__ . '/controllers/LogController.php';
require_once __DIR__ . '/controllers/TemplateController.php';
require_once __DIR__ . '/controllers/ChemicalController.php';
require_once __DIR__ . '/controllers/DeviceController.php';

// CORS handling for local development and proxy support.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if (Request::getMethod() === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$method = Request::getMethod();
$path = Request::getPath();
$path = preg_replace('#^/api#', '', $path);
$segments = explode('/', trim($path, '/'));

if (empty($segments[0])) {
    Response::json(['message' => 'Smart Farming API is running...']);
}

$resource = $segments[0] ?? '';
$resourceId = $segments[1] ?? null;

try {
    switch ($resource) {
        case 'auth':
            handleAuthRoutes($method, $segments);
            break;
        case 'users':
            handleUserRoutes($method, $segments);
            break;
        case 'farms':
            handleFarmRoutes($method, $segments);
            break;
        case 'fields':
            handleFieldRoutes($method, $segments);
            break;
        case 'sensors':
            handleSensorRoutes($method, $segments);
            break;
        case 'rules':
            handleRuleRoutes($method, $segments);
            break;
        case 'logs':
            handleLogRoutes($method, $segments);
            break;
        case 'templates':
            handleTemplateRoutes($method, $segments);
            break;
        case 'chemicals':
            handleChemicalRoutes($method, $segments);
            break;
        case 'device':
            handleDeviceRoutes($method, $segments);
            break;
        case 'control':
            handleControlRoutes($method, $segments);
            break;
        default:
            Response::error('Not Found', 404);
    }
} catch (Throwable $error) {
    Response::error($error->getMessage(), $error->getCode() >= 400 ? $error->getCode() : 500);
}

function handleAuthRoutes(string $method, array $segments): void
{
    if ($method === 'POST' && ($segments[1] ?? '') === 'register') {
        AuthController::register();
        return;
    }

    if ($method === 'POST' && ($segments[1] ?? '') === 'login') {
        AuthController::login();
        return;
    }

    if ($method === 'POST' && ($segments[1] ?? '') === 'forgot-password') {
        AuthController::forgotPassword();
        return;
    }

    if ($method === 'POST' && ($segments[1] ?? '') === 'reset-password') {
        AuthController::resetPassword();
        return;
    }

    Response::error('Not Found', 404);
}

function handleUserRoutes(string $method, array $segments): void
{
    AuthMiddleware::protect();

    if ($method === 'PUT' && ($segments[1] ?? '') === 'profile') {
        UserController::updateProfile();
        return;
    }

    if ($method === 'GET' && count($segments) === 1) {
        AuthMiddleware::admin();
        UserController::getUsers();
        return;
    }

    if ($method === 'POST' && count($segments) === 1) {
        AuthMiddleware::admin();
        UserController::createUser();
        return;
    }

    if (in_array($method, ['PUT', 'DELETE'], true) && isset($segments[1])) {
        AuthMiddleware::admin();
        if ($method === 'PUT') {
            UserController::updateUser($segments[1]);
            return;
        }
        UserController::deleteUser($segments[1]);
        return;
    }

    Response::error('Not Found', 404);
}

function handleFarmRoutes(string $method, array $segments): void
{
    AuthMiddleware::protect();
    if ($method === 'GET' && count($segments) === 1) {
        FarmController::getFarms();
        return;
    }
    if ($method === 'POST' && count($segments) === 1) {
        FarmController::createFarm();
        return;
    }
    if ($method === 'PUT' && isset($segments[1])) {
        FarmController::updateFarm($segments[1]);
        return;
    }
    if ($method === 'DELETE' && isset($segments[1])) {
        FarmController::deleteFarm($segments[1]);
        return;
    }
    Response::error('Not Found', 404);
}

function handleFieldRoutes(string $method, array $segments): void
{
    AuthMiddleware::protect();
    if ($method === 'GET' && count($segments) === 1) {
        FieldController::getFields();
        return;
    }
    if ($method === 'POST' && count($segments) === 1) {
        FieldController::createField();
        return;
    }
    if ($method === 'PUT' && isset($segments[1])) {
        FieldController::updateField($segments[1]);
        return;
    }
    if ($method === 'DELETE' && isset($segments[1])) {
        FieldController::deleteField($segments[1]);
        return;
    }
    Response::error('Not Found', 404);
}

function handleSensorRoutes(string $method, array $segments): void
{
    AuthMiddleware::protect();
    if ($method === 'GET' && count($segments) === 1) {
        SensorController::getSensors();
        return;
    }
    if ($method === 'POST' && count($segments) === 1) {
        SensorController::createSensor();
        return;
    }
    if ($method === 'PUT' && isset($segments[1])) {
        SensorController::updateSensor($segments[1]);
        return;
    }
    if ($method === 'DELETE' && isset($segments[1])) {
        SensorController::deleteSensor($segments[1]);
        return;
    }
    Response::error('Not Found', 404);
}

function handleRuleRoutes(string $method, array $segments): void
{
    AuthMiddleware::protect();
    if ($method === 'GET' && count($segments) === 1) {
        RuleController::getRules();
        return;
    }
    if ($method === 'POST' && count($segments) === 1) {
        RuleController::createRule();
        return;
    }
    if ($method === 'PUT' && isset($segments[1])) {
        RuleController::updateRule($segments[1]);
        return;
    }
    if ($method === 'DELETE' && isset($segments[1])) {
        RuleController::deleteRule($segments[1]);
        return;
    }
    Response::error('Not Found', 404);
}

function handleLogRoutes(string $method, array $segments): void
{
    AuthMiddleware::protect();
    if ($method === 'GET' && count($segments) === 1) {
        LogController::getLogs();
        return;
    }
    if ($method === 'POST' && count($segments) === 1) {
        LogController::createLog();
        return;
    }
    if ($method === 'DELETE' && isset($segments[1])) {
        LogController::deleteLog($segments[1]);
        return;
    }
    Response::error('Not Found', 404);
}

function handleTemplateRoutes(string $method, array $segments): void
{
    AuthMiddleware::protect();
    if ($method === 'GET' && count($segments) === 1) {
        TemplateController::getTemplates();
        return;
    }
    if ($method === 'POST' && count($segments) === 1) {
        TemplateController::createTemplate();
        return;
    }
    if ($method === 'PUT' && isset($segments[1])) {
        TemplateController::updateTemplate($segments[1]);
        return;
    }
    if ($method === 'DELETE' && isset($segments[1])) {
        TemplateController::deleteTemplate($segments[1]);
        return;
    }
    Response::error('Not Found', 404);
}

function handleChemicalRoutes(string $method, array $segments): void
{
    AuthMiddleware::protect();
    if ($method === 'GET' && count($segments) === 1) {
        ChemicalController::getChemicals();
        return;
    }
    if ($method === 'POST' && count($segments) === 1) {
        ChemicalController::createChemical();
        return;
    }
    if ($method === 'PUT' && isset($segments[1])) {
        ChemicalController::updateChemical($segments[1]);
        return;
    }
    if ($method === 'DELETE' && isset($segments[1])) {
        ChemicalController::deleteChemical($segments[1]);
        return;
    }
    Response::error('Not Found', 404);
}

function handleDeviceRoutes(string $method, array $segments): void
{
    if ($method === 'GET' && ($segments[1] ?? '') === 'status') {
        DeviceController::getDeviceStatus();
        return;
    }
    Response::error('Not Found', 404);
}

function handleControlRoutes(string $method, array $segments): void
{
    AuthMiddleware::protect();
    if ($method === 'POST' && ($segments[1] ?? '') === 'pump') {
        DeviceController::togglePump();
        return;
    }
    Response::error('Not Found', 404);
}
