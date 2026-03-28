<?php
namespace app\controllers;

use app\core\Controller;
use app\models\UserModel;
use app\exceptions\ApiException;

/**
 * 用户控制器
 */
class UserController extends Controller
{
    private UserModel $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
    }

    /**
     * 后台获取用户列表
     */
    public function adminList(): array
    {
        $pagination = $this->getPagination();
        $keyword = $this->input('keyword');
        $userType = $this->input('user_type');
        $status = $this->input('status');
        
        $conditions = [];
        
        if ($keyword) {
            $conditions['username'] = ['like' => $keyword];
        }
        
        if ($userType !== null && $userType !== '') {
            $conditions['user_type'] = $userType;
        }
        
        if ($status !== null && $status !== '') {
            $conditions['status'] = $status;
        }
        
        $result = $this->userModel->paginate(
            $pagination['page'],
            $pagination['pageSize'],
            $conditions,
            'id DESC'
        );
        
        // 移除密码
        foreach ($result['list'] as &$user) {
            unset($user['password']);
        }
        
        return $this->success($result);
    }

    /**
     * 更新用户
     */
    public function update(array $params): array
    {
        $id = (int)$params['id'];
        
        $user = $this->userModel->find($id);
        if (!$user) {
            throw new ApiException('用户不存在');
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
        
        $userType = $this->input('user_type');
        if ($userType !== null) {
            $data['user_type'] = (int)$userType;
        }
        
        $status = $this->input('status');
        if ($status !== null) {
            $data['status'] = (int)$status;
        }
        
        $password = $this->input('password');
        if ($password) {
            if (strlen($password) < 6) {
                throw new ApiException('密码长度至少6个字符');
            }
            $data['password'] = $this->userModel->hashPassword($password);
        }
        
        if (empty($data)) {
            throw new ApiException('没有要更新的数据');
        }
        
        $this->userModel->update($id, $data);
        
        $user = $this->userModel->find($id);
        unset($user['password']);
        
        $this->log('更新用户', '用户管理', "更新用户: {$user['username']}");
        
        return $this->success($user, '更新成功');
    }

    /**
     * 更新用户状态
     */
    public function updateStatus(array $params): array
    {
        $id = (int)$params['id'];
        $status = (int)$this->input('status');
        
        $user = $this->userModel->find($id);
        if (!$user) {
            throw new ApiException('用户不存在');
        }
        
        // 不能禁用自己
        if ($this->user['id'] == $id) {
            throw new ApiException('不能修改自己的状态');
        }
        
        if (!in_array($status, [0, 1])) {
            throw new ApiException('无效的状态');
        }
        
        $this->userModel->update($id, ['status' => $status]);
        
        $statusName = $status ? '启用' : '禁用';
        
        $this->log('更新用户状态', '用户管理', "用户 {$user['username']} 状态更新为: {$statusName}");
        
        return $this->success(null, '状态更新成功');
    }

    /**
     * 新增用户
     */
    public function create(): array
    {
        $username = $this->input('username');
        $password = $this->input('password');
        $nickname = $this->input('nickname', $username);
        $phone = $this->input('phone', '');
        $userType = (int)$this->input('user_type', 2);
        $status = (int)$this->input('status', 1);
        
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
        
        $userId = $this->userModel->create([
            'username' => $username,
            'password' => $this->userModel->hashPassword($password),
            'nickname' => $nickname,
            'phone' => $phone,
            'user_type' => $userType,
            'status' => $status
        ]);
        
        $user = $this->userModel->find($userId);
        unset($user['password']);
        
        $this->log('新增用户', '用户管理', "新增用户: {$username}");
        
        return $this->success($user, '新增成功');
    }

    /**
     * 删除用户
     */
    public function delete(array $params): array
    {
        $id = (int)$params['id'];
        
        $user = $this->userModel->find($id);
        if (!$user) {
            throw new ApiException('用户不存在');
        }
        
        // 不能删除自己
        if ($this->user['id'] == $id) {
            throw new ApiException('不能删除自己');
        }
        
        // 不能删除管理员
        if ($user['user_type'] == 3) {
            throw new ApiException('不能删除管理员');
        }
        
        $this->userModel->delete($id);
        
        $this->log('删除用户', '用户管理', "删除用户: {$user['username']}");
        
        return $this->success(null, '删除成功');
    }
}
