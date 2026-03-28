<?php
namespace app\middleware;

use app\utils\JWT;
use app\exceptions\ApiException;
use app\models\UserModel;

/**
 * 认证中间件
 */
class AuthMiddleware
{
    /**
     * 处理请求
     */
    public function handle(): void
    {
        $token = $this->getToken();
        
        if (!$token) {
            throw new ApiException('请先登录', 401, 401);
        }
        
        $payload = JWT::verify($token);
        
        if (!$payload || !isset($payload['user_id'])) {
            throw new ApiException('登录已过期，请重新登录', 401, 401);
        }
        
        // 获取用户信息
        $userModel = new UserModel();
        $user = $userModel->find($payload['user_id']);
        
        if (!$user) {
            throw new ApiException('用户不存在', 401, 401);
        }
        
        if ($user['status'] != 1) {
            throw new ApiException('账号已被禁用', 403, 403);
        }
        
        // 设置当前用户
        global $currentUser;
        $currentUser = $user;
    }

    /**
     * 获取Token
     */
    private function getToken(): ?string
    {
        // 尝试多种方式获取 Authorization header
        $header = '';
        
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $header = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        } elseif (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $name => $value) {
                if (strtolower($name) === 'authorization') {
                    $header = $value;
                    break;
                }
            }
        } elseif (isset($_SERVER['Authorization'])) {
            $header = $_SERVER['Authorization'];
        }
        
        if (preg_match('/Bearer\s+(.+)/i', $header, $matches)) {
            return $matches[1];
        }
        
        return $_GET['token'] ?? null;
    }
}
