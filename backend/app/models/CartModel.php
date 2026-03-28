<?php
namespace app\models;

use app\core\Model;

/**
 * 购物车模型
 */
class CartModel extends Model
{
    protected string $table = 'cart_items';

    /**
     * 获取用户购物车
     */
    public function getUserCart(int $userId): array
    {
        $sql = "SELECT c.*, d.name as dish_name, d.price as dish_price, d.image as dish_image, 
                       d.stock as dish_stock, d.status as dish_status
                FROM {$this->table} c
                LEFT JOIN dishes d ON c.dish_id = d.id
                WHERE c.user_id = ?
                ORDER BY c.created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * 添加到购物车
     */
    public function addToCart(int $userId, int $dishId, int $quantity = 1): int
    {
        $existing = $this->findBy(['user_id' => $userId, 'dish_id' => $dishId]);
        
        if ($existing) {
            $newQuantity = $existing['quantity'] + $quantity;
            $this->update($existing['id'], ['quantity' => $newQuantity]);
            return $existing['id'];
        } else {
            return $this->create([
                'user_id' => $userId,
                'dish_id' => $dishId,
                'quantity' => $quantity
            ]);
        }
    }

    /**
     * 更新数量
     */
    public function updateQuantity(int $id, int $userId, int $quantity): bool
    {
        $sql = "UPDATE {$this->table} SET quantity = ? WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$quantity, $id, $userId]);
    }

    /**
     * 删除购物车项
     */
    public function removeItem(int $id, int $userId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id, $userId]);
    }

    /**
     * 清空用户购物车
     */
    public function clearCart(int $userId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE user_id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$userId]);
    }

    /**
     * 获取购物车数量
     */
    public function getCartCount(int $userId): int
    {
        $sql = "SELECT COALESCE(SUM(quantity), 0) as count FROM {$this->table} WHERE user_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        return (int)$stmt->fetch()['count'];
    }
}
