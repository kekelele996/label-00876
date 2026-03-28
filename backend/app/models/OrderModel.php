<?php
namespace app\models;

use app\core\Model;

/**
 * 订单模型
 */
class OrderModel extends Model
{
    protected string $table = 'orders';

    /**
     * 生成订单号
     */
    public function generateOrderNo(): string
    {
        return date('YmdHis') . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
    }

    /**
     * 获取用户订单列表
     */
    public function getUserOrders(int $userId, int $page, int $pageSize, array $filters = []): array
    {
        $offset = ($page - 1) * $pageSize;
        
        $where = "o.user_id = ?";
        $params = [$userId];
        
        if (isset($filters['order_status'])) {
            $where .= " AND o.order_status = ?";
            $params[] = $filters['order_status'];
        }
        
        if (isset($filters['payment_status'])) {
            $where .= " AND o.payment_status = ?";
            $params[] = $filters['payment_status'];
        }
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} o WHERE {$where}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];
        
        // 获取订单
        $sql = "SELECT o.* FROM {$this->table} o WHERE {$where} ORDER BY o.created_at DESC LIMIT {$offset}, {$pageSize}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();
        
        // 获取订单详情和评价状态
        foreach ($orders as &$order) {
            $order['items'] = $this->getOrderItems($order['id']);
            // 检查是否已评价
            $reviewSql = "SELECT COUNT(*) as count FROM reviews WHERE order_id = ?";
            $reviewStmt = $this->db->prepare($reviewSql);
            $reviewStmt->execute([$order['id']]);
            $order['is_reviewed'] = $reviewStmt->fetch()['count'] > 0;
        }
        
        return [
            'list' => $orders,
            'total' => $total,
            'page' => $page,
            'pageSize' => $pageSize,
            'totalPages' => ceil($total / $pageSize)
        ];
    }

    /**
     * 获取订单详情
     */
    public function getOrderItems(int $orderId): array
    {
        $sql = "SELECT * FROM order_items WHERE order_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    /**
     * 后台获取订单列表
     */
    public function adminPaginate(int $page, int $pageSize, array $filters = []): array
    {
        $offset = ($page - 1) * $pageSize;
        
        $where = "1=1";
        $params = [];
        
        if (isset($filters['order_status']) && $filters['order_status'] !== '') {
            $where .= " AND o.order_status = ?";
            $params[] = $filters['order_status'];
        }
        
        if (isset($filters['payment_status']) && $filters['payment_status'] !== '') {
            $where .= " AND o.payment_status = ?";
            $params[] = $filters['payment_status'];
        }
        
        if (isset($filters['payment_type']) && $filters['payment_type'] !== '') {
            $where .= " AND o.payment_type = ?";
            $params[] = $filters['payment_type'];
        }
        
        if (isset($filters['order_no']) && $filters['order_no']) {
            $where .= " AND o.order_no LIKE ?";
            $params[] = "%{$filters['order_no']}%";
        }
        
        if (isset($filters['start_date']) && $filters['start_date']) {
            $where .= " AND o.created_at >= ?";
            $params[] = $filters['start_date'] . ' 00:00:00';
        }
        
        if (isset($filters['end_date']) && $filters['end_date']) {
            $where .= " AND o.created_at <= ?";
            $params[] = $filters['end_date'] . ' 23:59:59';
        }
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} o WHERE {$where}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];
        
        // 获取订单
        $sql = "SELECT o.*, u.username, u.nickname 
                FROM {$this->table} o 
                LEFT JOIN users u ON o.user_id = u.id
                WHERE {$where} 
                ORDER BY o.created_at DESC 
                LIMIT {$offset}, {$pageSize}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();
        
        // 获取订单详情
        foreach ($orders as &$order) {
            $order['items'] = $this->getOrderItems($order['id']);
        }
        
        return [
            'list' => $orders,
            'total' => $total,
            'page' => $page,
            'pageSize' => $pageSize,
            'totalPages' => ceil($total / $pageSize)
        ];
    }

    /**
     * 获取订单统计
     */
    public function getStatistics(): array
    {
        // 今日订单
        $todayStart = date('Y-m-d 00:00:00');
        $todayEnd = date('Y-m-d 23:59:59');
        
        $sql = "SELECT 
                    COUNT(*) as today_orders,
                    COALESCE(SUM(CASE WHEN payment_status = 1 THEN total_amount ELSE 0 END), 0) as today_amount
                FROM {$this->table} 
                WHERE created_at BETWEEN ? AND ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$todayStart, $todayEnd]);
        $today = $stmt->fetch();
        
        // 总订单
        $sql = "SELECT 
                    COUNT(*) as total_orders,
                    COALESCE(SUM(CASE WHEN payment_status = 1 THEN total_amount ELSE 0 END), 0) as total_amount
                FROM {$this->table}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $all = $stmt->fetch();
        
        // 待处理订单
        $sql = "SELECT COUNT(*) as pending FROM {$this->table} WHERE order_status = 0 AND payment_status = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $pending = $stmt->fetch()['pending'];
        
        return [
            'today_orders' => (int)$today['today_orders'],
            'today_amount' => (float)$today['today_amount'],
            'total_orders' => (int)$all['total_orders'],
            'total_amount' => (float)$all['total_amount'],
            'pending_orders' => (int)$pending
        ];
    }
}
