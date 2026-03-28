<?php
namespace app\models;

use app\core\Model;

/**
 * 菜品可见性模型
 */
class DishVisibilityModel extends Model
{
    protected string $table = 'dish_visibility';

    /**
     * 设置可见性
     */
    public function setVisibility(int $dishId, int $platform, int $isVisible): bool
    {
        $existing = $this->findBy(['dish_id' => $dishId, 'platform' => $platform]);
        
        if ($existing) {
            return $this->update($existing['id'], ['is_visible' => $isVisible]);
        } else {
            $this->create([
                'dish_id' => $dishId,
                'platform' => $platform,
                'is_visible' => $isVisible
            ]);
            return true;
        }
    }

    /**
     * 初始化菜品可见性
     */
    public function initVisibility(int $dishId): void
    {
        // 女朋友端
        $this->create([
            'dish_id' => $dishId,
            'platform' => 1,
            'is_visible' => 1
        ]);
        // 访客端
        $this->create([
            'dish_id' => $dishId,
            'platform' => 2,
            'is_visible' => 1
        ]);
    }

    /**
     * 删除菜品可见性
     */
    public function deleteByDishId(int $dishId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE dish_id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$dishId]);
    }
}
