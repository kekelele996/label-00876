<?php
namespace app\models;

use app\core\Model;

/**
 * 订单详情模型
 */
class OrderItemModel extends Model
{
    protected string $table = 'order_items';

    /**
     * 批量创建订单详情
     */
    public function createBatch(int $orderId, array $items): void
    {
        foreach ($items as $item) {
            $this->create([
                'order_id' => $orderId,
                'dish_id' => $item['dish_id'],
                'dish_name' => $item['dish_name'],
                'dish_price' => $item['dish_price'],
                'dish_image' => $item['dish_image'] ?? '',
                'quantity' => $item['quantity'],
                'subtotal' => $item['subtotal']
            ]);
        }
    }
}
