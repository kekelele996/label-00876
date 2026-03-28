<?php
namespace app\models;

use app\core\Model;

/**
 * 预约模型
 */
class ReservationModel extends Model
{
    protected string $table = 'reservations';

    /**
     * 获取用户预约列表
     */
    public function getUserReservations(int $userId, int $page, int $pageSize): array
    {
        $offset = ($page - 1) * $pageSize;
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} WHERE user_id = ?";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute([$userId]);
        $total = (int)$stmt->fetch()['total'];
        
        // 获取数据
        $sql = "SELECT r.*, d.name as dish_name, d.image as dish_image, d.price as dish_price
                FROM {$this->table} r
                LEFT JOIN dishes d ON r.dish_id = d.id
                WHERE r.user_id = ?
                ORDER BY r.reserve_date DESC, r.created_at DESC
                LIMIT {$offset}, {$pageSize}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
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
     * 后台获取预约列表
     */
    public function adminPaginate(int $page, int $pageSize, array $filters = []): array
    {
        $offset = ($page - 1) * $pageSize;
        
        $where = "1=1";
        $params = [];
        
        if (isset($filters['status']) && $filters['status'] !== '') {
            $where .= " AND r.status = ?";
            $params[] = $filters['status'];
        }
        
        if (isset($filters['start_date']) && $filters['start_date']) {
            $where .= " AND r.reserve_date >= ?";
            $params[] = $filters['start_date'];
        }
        
        if (isset($filters['end_date']) && $filters['end_date']) {
            $where .= " AND r.reserve_date <= ?";
            $params[] = $filters['end_date'];
        }
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} r WHERE {$where}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];
        
        // 获取数据
        $sql = "SELECT r.*, d.name as dish_name, d.image as dish_image, d.price as dish_price, u.username, u.nickname
                FROM {$this->table} r
                LEFT JOIN dishes d ON r.dish_id = d.id
                LEFT JOIN users u ON r.user_id = u.id
                WHERE {$where}
                ORDER BY r.reserve_date DESC, r.created_at DESC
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
     * 检查是否已预约
     */
    public function hasReserved(int $userId, int $dishId, string $date): bool
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} 
                WHERE user_id = ? AND dish_id = ? AND reserve_date = ? AND status IN (0, 1)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $dishId, $date]);
        return $stmt->fetch()['count'] > 0;
    }
}
