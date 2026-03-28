<?php
namespace app\models;

use app\core\Model;

/**
 * 用户模型
 */
class UserModel extends Model
{
    protected string $table = 'users';

    /**
     * 根据用户名查找
     */
    public function findByUsername(string $username): ?array
    {
        return $this->findBy(['username' => $username]);
    }

    /**
     * 验证密码
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * 加密密码
     */
    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
