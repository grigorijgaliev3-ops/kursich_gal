<?php

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'prod');

// CORS for the REST API, including preflight requests.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept, Origin, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['data' => ['status' => 'ok']]);
    exit;
}

// PHP 8.5 may emit deprecation notices for older dependencies; do not let them
// corrupt JSON responses.
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED);

$loader = require __DIR__ . '/../vendor/autoload.php';
$loader->addPsr4('app\\', dirname(__DIR__), true);
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

$config = require __DIR__ . '/../config/web.php';

// The application is reachable both at /api and at the domain root. Make the
// base URL explicit for both variants.
$requestPath = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
$requestPath = is_string($requestPath) && $requestPath !== '' ? $requestPath : '/';
$config['components']['request']['baseUrl'] = preg_match('#^/api(/|$)#', $requestPath) ? '/api' : '';

(new yii\web\Application($config))->run();
