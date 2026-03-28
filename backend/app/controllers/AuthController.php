<?php
namespace app\controllers;

use app\core\Controller;
use app\models\UserModel;
use app\utils\JWT;
use app\exceptions\ApiException;

/**
 * 认证控制器
 */
class AuthController extends Controller
{
    private UserModel $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
    }

    /**
     * 登录
     */
    public function login(): array
    {
        $username = $this->input('username');
        $password = $this->input('password');
        
        if (!$username || !$password) {
            throw new ApiException('用户名和密码不能为空');
        }
        
        $user = $this->userModel->findByUsername($username);
        
        if (!$user) {
            throw new ApiException('用户不存在');
        }
        
        if (!$this->userModel->verifyPassword($password, $user['password'])) {
            throw new ApiException('密码错误');
        }
        
        if ($user['status'] != 1) {
            throw new ApiException('账号已被禁用');
        }
        
        // 生成Token
        $token = JWT::generate([
            'user_id' => $user['id'],
            'username' => $user['username'],
            'user_type' => $user['user_type']
        ]);
        
        // 移除密码
        unset($user['password']);
        
        $this->log('登录', '认证', "用户 {$username} 登录成功");
        
        return $this->success([
            'token' => $token,
            'user' => $user
        ], '登录成功');
    }

    /**
     * 注册
     */
    public function register(): array
    {
        $username = $this->input('username');
        $password = $this->input('password');
        $nickname = $this->input('nickname', $username);
        $userType = (int)$this->input('user_type', 2); // 默认访客
        
        if (!$username || !$password) {
            throw new ApiException('用户名和密码不能为空');
        }
        
        if (strlen($username) < 3 || strlen($username) > 20) {
            throw new ApiException('用户名长度为3-20个字符');
        }
        
        if (strlen($password) < 6) {
            throw new ApiException('密码长度至少6个字符');
        }
        
        // 检查用户名是否存在
        if ($this->userModel->findByUsername($username)) {
            throw new ApiException('用户名已存在');
        }
        
        // 只允许注册女朋友或访客
        if (!in_array($userType, [1, 2])) {
            $userType = 2;
        }
        
        $userId = $this->userModel->create([
            'username' => $username,
            'password' => $this->userModel->hashPassword($password),
            'nickname' => $nickname,
            'user_type' => $userType,
            'status' => 1
        ]);
        
        $user = $this->userModel->find($userId);
        unset($user['password']);
        
        // 生成Token
        $token = JWT::generate([
            'user_id' => $user['id'],
            'username' => $user['username'],
            'user_type' => $user['user_type']
        ]);
        
        $this->log('注册', '认证', "用户 {$username} 注册成功");
        
        return $this->success([
            'token' => $token,
            'user' => $user
        ], '注册成功');
    }

    /**
     * 获取用户信息
     */
    public function info(): array
    {
        if (!$this->user) {
            throw new ApiException('请先登录', 401, 401);
        }
        
        $user = $this->user;
        unset($user['password']);
        
        return $this->success($user);
    }

    /**
     * 退出登录
     */
    public function logout(): array
    {
        if ($this->user) {
            $this->log('退出', '认证', "用户 {$this->user['username']} 退出登录");
        }
        
        return $this->success(null, '退出成功');
    }

    /**
     * 修改密码
     */
    public function changePassword(): array
    {
        if (!$this->user) {
            throw new ApiException('请先登录', 401, 401);
        }
        
        $oldPassword = $this->input('old_password');
        $newPassword = $this->input('new_password');
        
        if (!$oldPassword || !$newPassword) {
            throw new ApiException('旧密码和新密码不能为空');
        }
        
        if (strlen($newPassword) < 6) {
            throw new ApiException('新密码长度至少6个字符');
        }
        
        $user = $this->userModel->find($this->user['id']);
        
        if (!$this->userModel->verifyPassword($oldPassword, $user['password'])) {
            throw new ApiException('旧密码错误');
        }
        
        $this->userModel->update($this->user['id'], [
            'password' => $this->userModel->hashPassword($newPassword)
        ]);
        
        $this->log('修改密码', '认证', "用户 {$this->user['username']} 修改密码");
        
        return $this->success(null, '密码修改成功');
    }

    /**
     * 更新个人信息
     */
    public function updateProfile(): array
    {
        if (!$this->user) {
            throw new ApiException('请先登录', 401, 401);
        }
        
        $data = [];
        
        $nickname = $this->input('nickname');
        if ($nickname !== null) {
            $data['nickname'] = $nickname;
        }
        
        $phone = $this->input('phone');
        if ($phone !== null) {
            $data['phone'] = $phone;
        }
        
        $avatar = $this->input('avatar');
        if ($avatar !== null) {
            $data['avatar'] = $avatar;
        }
        
        if (empty($data)) {
            throw new ApiException('没有要更新的数据');
        }
        
        $this->userModel->update($this->user['id'], $data);
        
        $user = $this->userModel->find($this->user['id']);
        unset($user['password']);
        
        $this->log('更新资料', '认证', "用户 {$this->user['username']} 更新个人资料");
        
        return $this->success($user, '更新成功');
    }
}
