<?php
/**
 * 女朋友点菜系统 - 入口文件
 */

// 错误报告
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// 定义根目录
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('PUBLIC_PATH', __DIR__);

// 设置时区
date_default_timezone_set('Asia/Shanghai');

// 自动加载
spl_autoload_register(function ($class) {
    $file = ROOT_PATH . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// 加载配置
$config = require CONFIG_PATH . '/app.php';

// 处理CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Platform');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 获取请求信息
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// 解析URI
$uri = parse_url($requestUri, PHP_URL_PATH);
$uri = rtrim($uri, '/');
if (empty($uri)) {
    $uri = '/';
}

// 获取请求体（仅当Content-Type为application/json时）
$jsonData = [];
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, 'application/json') !== false) {
    $rawInput = file_get_contents('php://input');
    $jsonData = json_decode($rawInput, true) ?? [];
}

// 合并请求参数（文件上传时不要覆盖$_POST和$_FILES）
$_REQUEST = array_merge($_GET, $_POST, $jsonData);

// 路由处理
try {
    $router = new app\core\Router();
    
    // 加载路由定义
    require ROOT_PATH . '/routes/api.php';
    
    // 分发请求
    $response = $router->dispatch($requestMethod, $uri);
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (\app\exceptions\ApiException $e) {
    http_response_code($e->getHttpCode());
    echo json_encode([
        'code' => $e->getCode(),
        'message' => $e->getMessage(),
        'data' => null
    ], JSON_UNESCAPED_UNICODE);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'code' => 500,
        'message' => '服务器内部错误',
        'data' => null,
        'debug' => $config['debug'] ? $e->getMessage() : null
    ], JSON_UNESCAPED_UNICODE);
}
