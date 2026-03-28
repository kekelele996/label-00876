<?php
namespace app\models;

use app\core\Model;

/**
 * 操作日志模型
 */
class LogModel extends Model
{
    protected string $table = 'operation_logs';

    /**
     * 分页获取日志
     */
    public function getLogs(int $page, int $pageSize, array $filters = []): array
    {
        $offset = ($page - 1) * $pageSize;
        
        $where = "1=1";
        $params = [];
        
        if (isset($filters['module']) && $filters['module']) {
            $where .= " AND module = ?";
            $params[] = $filters['module'];
        }
        
        if (isset($filters['action']) && $filters['action']) {
            $where .= " AND action = ?";
            $params[] = $filters['action'];
        }
        
        if (isset($filters['username']) && $filters['username']) {
            $where .= " AND username LIKE ?";
            $params[] = "%{$filters['username']}%";
        }
        
        if (isset($filters['start_date']) && $filters['start_date']) {
            $where .= " AND created_at >= ?";
            $params[] = $filters['start_date'] . ' 00:00:00';
        }
        
        if (isset($filters['end_date']) && $filters['end_date']) {
            $where .= " AND created_at <= ?";
            $params[] = $filters['end_date'] . ' 23:59:59';
        }
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} WHERE {$where}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];
        
        // 获取数据
        $sql = "SELECT * FROM {$this->table} WHERE {$where} ORDER BY created_at DESC LIMIT {$offset}, {$pageSize}";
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
}
