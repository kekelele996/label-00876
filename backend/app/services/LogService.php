<?php
namespace app\services;

use app\models\LogModel;

/**
 * 日志服务
 */
class LogService
{
    private LogModel $logModel;

    public function __construct()
    {
        $this->logModel = new LogModel();
    }

    /**
     * 添加操作日志
     */
    public function addLog(?int $userId, string $username, string $action, string $module, string $detail, string $ip): void
    {
        try {
            $this->logModel->create([
                'user_id' => $userId,
                'username' => $username,
                'action' => $action,
                'module' => $module,
                'detail' => $detail,
                'ip' => $ip
            ]);
        } catch (\Exception $e) {
            // 日志记录失败不影响主流程
            error_log("Log error: " . $e->getMessage());
        }
    }
}
