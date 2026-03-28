<?php
/**
 * 数据库配置
 */

// 检查是否有安装时保存的配置
$installedConfig = __DIR__ . '/database.installed.php';
if (file_exists($installedConfig)) {
    return require $installedConfig;
}

return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: 3307,
    'database' => getenv('DB_DATABASE') ?: 'gf_order_system',
    'username' => getenv('DB_USERNAME') ?: 'root',
    'password' => getenv('DB_PASSWORD') ?: 'root123456',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];
