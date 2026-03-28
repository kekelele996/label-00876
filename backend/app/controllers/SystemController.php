<?php
namespace app\controllers;

use app\core\Controller;
use app\core\Database;
use app\models\ConfigModel;
use app\models\LogModel;
use app\models\OrderModel;
use app\models\UserModel;
use app\models\DishModel;
use app\models\ReviewModel;
use app\exceptions\ApiException;

/**
 * 系统控制器
 */
class SystemController extends Controller
{
    /**
     * 检查安装状态
     */
    public function checkInstall(): array
    {
        try {
            $configModel = new ConfigModel();
            $installed = $configModel->isInstalled();
            
            return $this->success([
                'installed' => $installed
            ]);
        } catch (\Exception $e) {
            return $this->success([
                'installed' => false
            ]);
        }
    }

    /**
     * 执行安装
     */
    public function install(): array
    {
        // 文件级别的安装锁检测（不依赖数据库，防止未鉴权重复初始化）
        if (file_exists(CONFIG_PATH . '/database.installed.php')) {
            throw new ApiException('系统已安装，不能重复执行安装');
        }

        // 数据库级别的安装状态检测
        try {
            $configModel = new ConfigModel();
            if ($configModel->isInstalled()) {
                throw new ApiException('系统已安装，不能重复执行安装');
            }
        } catch (ApiException $e) {
            throw $e;
        } catch (\Exception $e) {
            // 数据库未初始化，继续安装流程
        }
        
        $dbHost = $this->input('db_host', 'mysql');
        $dbPort = $this->input('db_port', 3306);
        $dbDatabase = $this->input('db_database', 'gf_order_system');
        $dbUsername = $this->input('db_username', 'root');
        $dbPassword = $this->input('db_password', 'root123456');
        
        $adminUsername = $this->input('admin_username', 'admin');
        $adminPassword = $this->input('admin_password', 'admin123');
        
        // 测试数据库连接
        $config = [
            'host' => $dbHost,
            'port' => $dbPort,
            'database' => $dbDatabase,
            'username' => $dbUsername,
            'password' => $dbPassword
        ];
        
        if (!Database::testConnection($config)) {
            throw new ApiException('数据库连接失败，请检查配置');
        }
        
        try {
            // 创建数据库
            $dsn = "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4";
            $pdo = new \PDO($dsn, $dbUsername, $dbPassword);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbDatabase}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            // 连接到数据库
            $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbDatabase};charset=utf8mb4";
            $pdo = new \PDO($dsn, $dbUsername, $dbPassword);
            
            // 先删除所有表（重新安装）
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $tables = ['system_config', 'operation_logs', 'review_replies', 'reviews', 'reservations', 
                       'order_items', 'orders', 'cart_items', 'dish_visibility', 'dishes', 'categories', 'users'];
            foreach ($tables as $table) {
                $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
            }
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            
            // 执行SQL
            $sqlFile = ROOT_PATH . '/database/schema.sql';
            if (file_exists($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                
                // 统一换行符
                $sql = str_replace("\r\n", "\n", $sql);
                $sql = str_replace("\r", "\n", $sql);
                
                // 移除注释
                $sql = preg_replace('/--[^\n]*\n/s', "\n", $sql);
                $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
                
                // 移除 CREATE DATABASE 和 USE 语句
                $sql = preg_replace('/CREATE\s+DATABASE[^;]*;/is', '', $sql);
                $sql = preg_replace('/USE\s+[^;]*;/is', '', $sql);
                
                // 分割SQL语句
                $statements = array_filter(array_map('trim', explode(';', $sql)));
                
                foreach ($statements as $statement) {
                    $statement = trim($statement);
                    if (empty($statement)) continue;
                    
                    try {
                        $pdo->exec($statement);
                    } catch (\PDOException $e) {
                        // 忽略"表已存在"等错误，继续执行
                        $errorCode = $e->errorInfo[1] ?? 0;
                        if ($errorCode != 1050) { // 1050 = Table already exists
                            throw $e;
                        }
                    }
                }
            }
            
            // 更新管理员密码
            $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ? WHERE user_type = 3 LIMIT 1");
            $stmt->execute([$adminUsername, $hashedPassword]);
            
            // 更新女朋友账户密码
            $girlfriendPassword = password_hash('love123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'girlfriend'");
            $stmt->execute([$girlfriendPassword]);
            
            // 更新访客账户密码
            $guestPassword = password_hash('guest123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'guest'");
            $stmt->execute([$guestPassword]);
            
            // 标记已安装
            $stmt = $pdo->prepare("INSERT INTO system_config (config_key, config_value, description) VALUES ('installed', '1', '是否已安装') ON DUPLICATE KEY UPDATE config_value = '1'");
            $stmt->execute();
            
            // 保存数据库配置到文件
            $configContent = "<?php\nreturn [\n";
            $configContent .= "    'host' => '{$dbHost}',\n";
            $configContent .= "    'port' => {$dbPort},\n";
            $configContent .= "    'database' => '{$dbDatabase}',\n";
            $configContent .= "    'username' => '{$dbUsername}',\n";
            $configContent .= "    'password' => '{$dbPassword}',\n";
            $configContent .= "    'charset' => 'utf8mb4',\n";
            $configContent .= "    'collation' => 'utf8mb4_unicode_ci',\n";
            $configContent .= "];\n";
            file_put_contents(CONFIG_PATH . '/database.installed.php', $configContent);
            
            // 生成随机 jwt_secret 并保存到应用配置文件
            $jwtSecret = bin2hex(random_bytes(32)); // 生成64字符的随机密钥
            $appConfigContent = "<?php\n/**\n * 安装时动态生成的应用配置\n */\nreturn [\n";
            $appConfigContent .= "    'jwt_secret' => '{$jwtSecret}',\n";
            $appConfigContent .= "];\n";
            file_put_contents(CONFIG_PATH . '/app.installed.php', $appConfigContent);
            
            return $this->success(null, '安装成功');
        } catch (\Exception $e) {
            throw new ApiException('安装失败: ' . $e->getMessage());
        }
    }

    /**
     * 获取仪表盘数据
     */
    public function dashboard(): array
    {
        $orderModel = new OrderModel();
        $userModel = new UserModel();
        $dishModel = new DishModel();
        $reviewModel = new ReviewModel();
        
        // 订单统计
        $orderStats = $orderModel->getStatistics();
        
        // 用户统计
        $totalUsers = $userModel->count();
        $girlfriendUsers = $userModel->count(['user_type' => 1]);
        $guestUsers = $userModel->count(['user_type' => 2]);
        
        // 菜品统计
        $totalDishes = $dishModel->count();
        $activeDishes = $dishModel->count(['status' => 1]);
        
        // 评价统计
        $totalReviews = $reviewModel->count();
        
        return $this->success([
            'orders' => $orderStats,
            'users' => [
                'total' => $totalUsers,
                'girlfriend' => $girlfriendUsers,
                'guest' => $guestUsers
            ],
            'dishes' => [
                'total' => $totalDishes,
                'active' => $activeDishes
            ],
            'reviews' => [
                'total' => $totalReviews
            ]
        ]);
    }

    /**
     * 获取操作日志
     */
    public function logs(): array
    {
        $pagination = $this->getPagination();
        
        $filters = [
            'module' => $this->input('module'),
            'action' => $this->input('action'),
            'username' => $this->input('username'),
            'start_date' => $this->input('start_date'),
            'end_date' => $this->input('end_date')
        ];
        
        $logModel = new LogModel();
        $result = $logModel->getLogs(
            $pagination['page'],
            $pagination['pageSize'],
            $filters
        );
        
        return $this->success($result);
    }
}
