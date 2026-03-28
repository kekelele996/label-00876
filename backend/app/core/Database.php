<?php
namespace app\core;

use PDO;
use PDOException;

/**
 * 数据库类
 */
class Database
{
    private static ?PDO $instance = null;
    private static array $config = [];

    /**
     * 获取数据库连接
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::$config = require CONFIG_PATH . '/database.php';
            
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                self::$config['host'],
                self::$config['port'],
                self::$config['database'],
                self::$config['charset']
            );
            
            try {
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ];
                
                self::$instance = new PDO($dsn, self::$config['username'], self::$config['password'], $options);
                // 设置字符集
                self::$instance->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            } catch (PDOException $e) {
                throw new \Exception('数据库连接失败: ' . $e->getMessage());
            }
        }
        
        return self::$instance;
    }

    /**
     * 测试数据库连接
     */
    public static function testConnection(array $config): bool
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=utf8mb4',
            $config['host'],
            $config['port']
        );
        
        try {
            new PDO($dsn, $config['username'], $config['password']);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * 检查数据库是否存在
     */
    public static function databaseExists(array $config): bool
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=utf8mb4',
            $config['host'],
            $config['port']
        );
        
        try {
            $pdo = new PDO($dsn, $config['username'], $config['password']);
            $stmt = $pdo->query("SHOW DATABASES LIKE '{$config['database']}'");
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * 执行SQL文件
     */
    public static function executeSqlFile(string $file): void
    {
        $sql = file_get_contents($file);
        $pdo = self::getInstance();
        $pdo->exec($sql);
    }
}
