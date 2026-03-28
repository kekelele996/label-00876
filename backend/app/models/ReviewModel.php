<?php
namespace app\models;

use app\core\Model;

/**
 * 评价模型
 */
class ReviewModel extends Model
{
    protected string $table = 'reviews';

    /**
     * 获取菜品评价
     */
    public function getDishReviews(int $dishId, int $page, int $pageSize): array
    {
        $offset = ($page - 1) * $pageSize;
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} WHERE dish_id = ?";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute([$dishId]);
        $total = (int)$stmt->fetch()['total'];
        
        // 获取数据
        $sql = "SELECT r.*, u.nickname, u.avatar
                FROM {$this->table} r
                LEFT JOIN users u ON r.user_id = u.id
                WHERE r.dish_id = ?
                ORDER BY r.created_at DESC
                LIMIT {$offset}, {$pageSize}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$dishId]);
        $list = $stmt->fetchAll();
        
        // 获取回复
        foreach ($list as &$review) {
            $review['reply'] = $this->getReply($review['id']);
        }
        
        return [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'pageSize' => $pageSize,
            'totalPages' => ceil($total / $pageSize)
        ];
    }

    /**
     * 获取评价回复
     */
    public function getReply(int $reviewId): ?array
    {
        $sql = "SELECT rr.*, u.nickname as admin_name
                FROM review_replies rr
                LEFT JOIN users u ON rr.admin_id = u.id
                WHERE rr.review_id = ?
                ORDER BY rr.created_at DESC
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$reviewId]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * 后台获取评价列表
     */
    public function adminPaginate(int $page, int $pageSize, array $filters = []): array
    {
        $offset = ($page - 1) * $pageSize;
        
        $where = "1=1";
        $params = [];
        
        if (isset($filters['rating']) && $filters['rating'] !== '') {
            $where .= " AND r.rating = ?";
            $params[] = $filters['rating'];
        }
        
        if (isset($filters['has_reply']) && $filters['has_reply'] !== '') {
            if ($filters['has_reply'] == 1) {
                $where .= " AND EXISTS (SELECT 1 FROM review_replies WHERE review_id = r.id)";
            } else {
                $where .= " AND NOT EXISTS (SELECT 1 FROM review_replies WHERE review_id = r.id)";
            }
        }
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} r WHERE {$where}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];
        
        // 获取数据
        $sql = "SELECT r.*, u.nickname, u.avatar, d.name as dish_name
                FROM {$this->table} r
                LEFT JOIN users u ON r.user_id = u.id
                LEFT JOIN dishes d ON r.dish_id = d.id
                WHERE {$where}
                ORDER BY r.created_at DESC
                LIMIT {$offset}, {$pageSize}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $list = $stmt->fetchAll();
        
        // 获取回复
        foreach ($list as &$review) {
            $review['reply'] = $this->getReply($review['id']);
        }
        
        return [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'pageSize' => $pageSize,
            'totalPages' => ceil($total / $pageSize)
        ];
    }

    /**
     * 获取用户评价列表
     */
    public function getUserReviews(int $userId): array
    {
        $sql = "SELECT r.*, d.name as dish_name, d.image as dish_image
                FROM {$this->table} r
                LEFT JOIN dishes d ON r.dish_id = d.id
                WHERE r.user_id = ?
                ORDER BY r.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        $list = $stmt->fetchAll();
        
        // 获取回复
        foreach ($list as &$review) {
            $review['reply'] = $this->getReply($review['id']);
        }
        
        return ['list' => $list];
    }

    /**
     * 检查是否已评价
     */
    public function hasReviewed(int $userId, int $dishId, ?int $orderId = null): bool
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE user_id = ? AND dish_id = ?";
        $params = [$userId, $dishId];
        
        if ($orderId) {
            $sql .= " AND order_id = ?";
            $params[] = $orderId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'] > 0;
    }

    /**
     * 获取菜品平均评分
     */
    public function getDishAverageRating(int $dishId): float
    {
        $sql = "SELECT COALESCE(AVG(rating), 0) as avg_rating FROM {$this->table} WHERE dish_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$dishId]);
        return round((float)$stmt->fetch()['avg_rating'], 1);
    }
}
