<?php
namespace app\middleware;

use app\exceptions\ApiException;

/**
 * 管理员中间件
 */
class AdminMiddleware
{
    /**
     * 处理请求
     */
    public function handle(): void
    {
        // 先执行认证中间件
        $authMiddleware = new AuthMiddleware();
        $authMiddleware->handle();
        
        // 检查是否是管理员
        global $currentUser;
        
        if (!$currentUser || $currentUser['user_type'] != 3) {
            throw new ApiException('无权限访问', 403, 403);
        }
    }
}
