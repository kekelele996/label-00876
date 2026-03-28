<?php
namespace app\models;

use app\core\Model;

/**
 * 分类模型
 */
class CategoryModel extends Model
{
    protected string $table = 'categories';

    /**
     * 获取所有启用的分类
     */
    public function getEnabled(): array
    {
        return $this->all(['status' => 1], 'sort_order ASC, id ASC');
    }

    /**
     * 检查名称是否存在
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE name = ?";
        $params = [$name];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'] > 0;
    }
}
