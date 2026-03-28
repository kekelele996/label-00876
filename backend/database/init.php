<?php
/**
 * 初始化密码脚本
 * 在Docker容器启动后运行此脚本来设置正确的密码
 */

$host = getenv('DB_HOST') ?: 'mysql';
$port = getenv('DB_PORT') ?: 3306;
$database = getenv('DB_DATABASE') ?: 'gf_order_system';
$username = getenv('DB_USERNAME') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '6275yuenlai...';

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 更新管理员密码 (admin123)
    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$adminHash]);
    
    // 更新女朋友密码 (love123)
    $gfHash = password_hash('love123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'girlfriend'");
    $stmt->execute([$gfHash]);
    
    // 更新访客密码 (guest123)
    $guestHash = password_hash('guest123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'guest'");
    $stmt->execute([$guestHash]);
    
    echo "密码初始化成功!\n";
    echo "admin: admin123\n";
    echo "girlfriend: love123\n";
    echo "guest: guest123\n";
    
} catch (PDOException $e) {
    echo "错误: " . $e->getMessage() . "\n";
    exit(1);
}
