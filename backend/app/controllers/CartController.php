<?php
namespace app\controllers;

use app\core\Controller;
use app\models\CartModel;
use app\models\DishModel;
use app\exceptions\ApiException;

/**
 * 购物车控制器
 */
class CartController extends Controller
{
    private CartModel $cartModel;
    private DishModel $dishModel;

    public function __construct()
    {
        parent::__construct();
        $this->cartModel = new CartModel();
        $this->dishModel = new DishModel();
    }

    /**
     * 获取购物车
     */
    public function list(): array
    {
        $cartItems = $this->cartModel->getUserCart($this->user['id']);
        
        $totalAmount = 0;
        $totalCount = 0;
        
        foreach ($cartItems as &$item) {
            $item['subtotal'] = $item['dish_price'] * $item['quantity'];
            $totalAmount += $item['subtotal'];
            $totalCount += $item['quantity'];
            
            // 检查菜品状态
            $item['available'] = $item['dish_status'] == 1 && $item['dish_stock'] >= $item['quantity'];
        }
        
        return $this->success([
            'items' => $cartItems,
            'total_amount' => $totalAmount,
            'total_count' => $totalCount
        ]);
    }

    /**
     * 加入购物车
     */
    public function add(): array
    {
        $dishId = (int)$this->input('dish_id');
        $quantity = (int)$this->input('quantity', 1);
        
        if ($dishId <= 0) {
            throw new ApiException('请选择菜品');
        }
        
        if ($quantity <= 0) {
            throw new ApiException('数量必须大于0');
        }
        
        // 检查菜品
        $dish = $this->dishModel->find($dishId);
        if (!$dish) {
            throw new ApiException('菜品不存在');
        }
        
        if ($dish['status'] != 1) {
            throw new ApiException('菜品已下架');
        }
        
        if ($dish['stock'] < $quantity) {
            throw new ApiException('库存不足');
        }
        
        $this->cartModel->addToCart($this->user['id'], $dishId, $quantity);
        
        // 获取购物车数量
        $count = $this->cartModel->getCartCount($this->user['id']);
        
        return $this->success([
            'cart_count' => $count
        ], '已加入购物车');
    }

    /**
     * 更新数量
     */
    public function update(array $params): array
    {
        $id = (int)$params['id'];
        $quantity = (int)$this->input('quantity');
        
        if ($quantity <= 0) {
            throw new ApiException('数量必须大于0');
        }
        
        // 检查购物车项
        $cartItem = $this->cartModel->find($id);
        if (!$cartItem || $cartItem['user_id'] != $this->user['id']) {
            throw new ApiException('购物车项不存在');
        }
        
        // 检查库存
        $dish = $this->dishModel->find($cartItem['dish_id']);
        if ($dish['stock'] < $quantity) {
            throw new ApiException('库存不足');
        }
        
        $this->cartModel->updateQuantity($id, $this->user['id'], $quantity);
        
        return $this->success(null, '更新成功');
    }

    /**
     * 删除购物车项
     */
    public function delete(array $params): array
    {
        $id = (int)$params['id'];
        
        $this->cartModel->removeItem($id, $this->user['id']);
        
        return $this->success(null, '删除成功');
    }

    /**
     * 清空购物车
     */
    public function clear(): array
    {
        $this->cartModel->clearCart($this->user['id']);
        
        return $this->success(null, '购物车已清空');
    }

    /**
     * 获取购物车数量
     */
    public function count(): array
    {
        $count = $this->cartModel->getCartCount($this->user['id']);
        
        return $this->success([
            'count' => $count
        ]);
    }
}
