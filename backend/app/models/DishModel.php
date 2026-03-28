<?php
namespace app\models;

use app\core\Model;

/**
 * 菜品模型
 */
class DishModel extends Model
{
    protected string $table = 'dishes';

    /**
     * 获取菜品列表(前台,带可见性过滤)
     */
    public function getVisibleDishes(int $platform, ?int $categoryId = null, ?string $keyword = null): array
    {
        $sql = "SELECT d.*, c.name as category_name 
                FROM {$this->table} d 
                LEFT JOIN categories c ON d.category_id = c.id 
                LEFT JOIN dish_visibility v ON d.id = v.dish_id AND v.platform = ?
                WHERE d.status = 1 AND (v.is_visible = 1 OR v.is_visible IS NULL)";
        $params = [$platform];
        
        if ($categoryId) {
            $sql .= " AND d.category_id = ?";
            $params[] = $categoryId;
        }
        
        if ($keyword) {
            $sql .= " AND (d.name LIKE ? OR d.description LIKE ?)";
            $params[] = "%{$keyword}%";
            $params[] = "%{$keyword}%";
        }
        
        $sql .= " ORDER BY d.sales DESC, d.id DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * 获取菜品详情(带可见性)
     */
    public function getWithVisibility(int $id): ?array
    {
        $sql = "SELECT d.*, c.name as category_name,
                    (SELECT is_visible FROM dish_visibility WHERE dish_id = d.id AND platform = 1) as girlfriend_visible,
                    (SELECT is_visible FROM dish_visibility WHERE dish_id = d.id AND platform = 2) as guest_visible
                FROM {$this->table} d 
                LEFT JOIN categories c ON d.category_id = c.id 
                WHERE d.id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * 后台分页获取菜品
     */
    public function adminPaginate(int $page, int $pageSize, array $filters = []): array
    {
        $offset = ($page - 1) * $pageSize;
        
        $where = "1=1";
        $params = [];
        
        if (isset($filters['category_id']) && $filters['category_id']) {
            $where .= " AND d.category_id = ?";
            $params[] = $filters['category_id'];
        }
        
        if (isset($filters['status']) && $filters['status'] !== '') {
            $where .= " AND d.status = ?";
            $params[] = $filters['status'];
        }
        
        if (isset($filters['keyword']) && $filters['keyword']) {
            $where .= " AND (d.name LIKE ? OR d.description LIKE ?)";
            $params[] = "%{$filters['keyword']}%";
            $params[] = "%{$filters['keyword']}%";
        }
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} d WHERE {$where}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];
        
        // 获取数据
        $sql = "SELECT d.*, c.name as category_name,
                    (SELECT is_visible FROM dish_visibility WHERE dish_id = d.id AND platform = 1) as girlfriend_visible,
                    (SELECT is_visible FROM dish_visibility WHERE dish_id = d.id AND platform = 2) as guest_visible
                FROM {$this->table} d 
                LEFT JOIN categories c ON d.category_id = c.id 
                WHERE {$where}
                ORDER BY d.id DESC 
                LIMIT {$offset}, {$pageSize}";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $list = $stmt->fetchAll();
        
        return [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'pageSize' => $pageSize,
            'totalPages' => ceil($total / $pageSize)
        ];
    }

    /**
     * 增加销量
     */
    public function increaseSales(int $id, int $quantity): bool
    {
        $sql = "UPDATE {$this->table} SET sales = sales + ?, stock = stock - ? WHERE id = ? AND stock >= ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$quantity, $quantity, $id, $quantity]);
    }
}
