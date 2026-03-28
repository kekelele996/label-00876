<?php
namespace app\controllers;

use app\core\Controller;
use app\models\OrderModel;
use app\models\OrderItemModel;
use app\models\CartModel;
use app\models\DishModel;
use app\exceptions\ApiException;

/**
 * 订单控制器
 */
class OrderController extends Controller
{
    private OrderModel $orderModel;
    private OrderItemModel $orderItemModel;
    private CartModel $cartModel;
    private DishModel $dishModel;

    public function __construct()
    {
        parent::__construct();
        $this->orderModel = new OrderModel();
        $this->orderItemModel = new OrderItemModel();
        $this->cartModel = new CartModel();
        $this->dishModel = new DishModel();
    }

    /**
     * 获取订单列表
     */
    public function list(): array
    {
        $pagination = $this->getPagination();
        $orderStatus = $this->input('order_status');
        $paymentStatus = $this->input('payment_status');
        
        $filters = [];
        if ($orderStatus !== null && $orderStatus !== '') {
            $filters['order_status'] = (int)$orderStatus;
        }
        if ($paymentStatus !== null && $paymentStatus !== '') {
            $filters['payment_status'] = (int)$paymentStatus;
        }
        
        $result = $this->orderModel->getUserOrders(
            $this->user['id'],
            $pagination['page'],
            $pagination['pageSize'],
            $filters
        );
        
        return $this->success($result);
    }

    /**
     * 获取订单详情
     */
    public function detail(array $params): array
    {
        $id = (int)$params['id'];
        
        $order = $this->orderModel->find($id);
        if (!$order || $order['user_id'] != $this->user['id']) {
            throw new ApiException('订单不存在');
        }
        
        $order['items'] = $this->orderModel->getOrderItems($id);
        
        return $this->success($order);
    }

    /**
     * 创建订单
     */
    public function create(): array
    {
        $remark = $this->input('remark', '');
        
        // 根据请求来源平台判断支付方式：女友端使用亲亲支付，访客端使用普通支付
        $platform = $this->getPlatform();
        $paymentType = $platform === 1 ? 1 : 2; // 1=亲亲支付, 2=普通支付
        
        // 获取购物车
        $cartItems = $this->cartModel->getUserCart($this->user['id']);
        
        if (empty($cartItems)) {
            throw new ApiException('购物车为空');
        }
        
        // 检查并计算
        $totalAmount = 0;
        $orderItems = [];
        
        foreach ($cartItems as $item) {
            // 检查菜品
            $dish = $this->dishModel->find($item['dish_id']);
            if (!$dish || $dish['status'] != 1) {
                throw new ApiException("菜品 {$item['dish_name']} 已下架");
            }
            if ($dish['stock'] < $item['quantity']) {
                throw new ApiException("菜品 {$item['dish_name']} 库存不足");
            }
            
            $subtotal = $dish['price'] * $item['quantity'];
            $totalAmount += $subtotal;
            
            $orderItems[] = [
                'dish_id' => $dish['id'],
                'dish_name' => $dish['name'],
                'dish_price' => $dish['price'],
                'dish_image' => $dish['image'],
                'quantity' => $item['quantity'],
                'subtotal' => $subtotal
            ];
        }
        
        // 创建订单
        $orderId = $this->orderModel->create([
            'order_no' => $this->orderModel->generateOrderNo(),
            'user_id' => $this->user['id'],
            'total_amount' => $totalAmount,
            'payment_type' => $paymentType,
            'payment_status' => 0,
            'order_status' => 0,
            'remark' => $remark
        ]);
        
        // 创建订单详情
        $this->orderItemModel->createBatch($orderId, $orderItems);
        
        // 更新库存和销量
        foreach ($cartItems as $item) {
            $this->dishModel->increaseSales($item['dish_id'], $item['quantity']);
        }
        
        // 清空购物车
        $this->cartModel->clearCart($this->user['id']);
        
        $order = $this->orderModel->find($orderId);
        $order['items'] = $this->orderModel->getOrderItems($orderId);
        
        $this->log('创建订单', '订单管理', "创建订单: {$order['order_no']}");
        
        return $this->success($order, '订单创建成功');
    }

    /**
     * 支付订单(仿真)
     */
    public function pay(array $params): array
    {
        $id = (int)$params['id'];
        
        $order = $this->orderModel->find($id);
        if (!$order || $order['user_id'] != $this->user['id']) {
            throw new ApiException('订单不存在');
        }
        
        if ($order['payment_status'] == 1) {
            throw new ApiException('订单已支付');
        }
        
        if ($order['order_status'] == 3) {
            throw new ApiException('订单已取消');
        }
        
        // 仿真支付
        $this->orderModel->update($id, [
            'payment_status' => 1,
            'paid_at' => date('Y-m-d H:i:s')
        ]);
        
        $paymentTypeName = $order['payment_type'] == 1 ? '亲亲支付' : '普通支付';
        
        $this->log('支付订单', '订单管理', "使用{$paymentTypeName}支付订单: {$order['order_no']}");
        
        return $this->success([
            'payment_type' => $order['payment_type'],
            'payment_type_name' => $paymentTypeName,
            'message' => $order['payment_type'] == 1 ? '亲亲~支付成功啦！' : '支付成功！'
        ], '支付成功');
    }

    /**
     * 取消订单
     */
    public function cancel(array $params): array
    {
        $id = (int)$params['id'];
        
        $order = $this->orderModel->find($id);
        if (!$order || $order['user_id'] != $this->user['id']) {
            throw new ApiException('订单不存在');
        }
        
        if ($order['payment_status'] == 1) {
            throw new ApiException('订单已支付，无法取消');
        }
        
        if ($order['order_status'] == 3) {
            throw new ApiException('订单已取消');
        }
        
        $this->orderModel->update($id, [
            'order_status' => 3
        ]);
        
        $this->log('取消订单', '订单管理', "取消订单: {$order['order_no']}");
        
        return $this->success(null, '订单已取消');
    }

    /**
     * 后台获取订单列表
     */
    public function adminList(): array
    {
        $pagination = $this->getPagination();
        
        $filters = [
            'order_status' => $this->input('order_status'),
            'payment_status' => $this->input('payment_status'),
            'payment_type' => $this->input('payment_type'),
            'order_no' => $this->input('order_no'),
            'start_date' => $this->input('start_date'),
            'end_date' => $this->input('end_date')
        ];
        
        $result = $this->orderModel->adminPaginate(
            $pagination['page'],
            $pagination['pageSize'],
            $filters
        );
        
        return $this->success($result);
    }

    /**
     * 后台更新订单状态
     */
    public function updateStatus(array $params): array
    {
        $id = (int)$params['id'];
        $status = (int)$this->input('status');
        
        $order = $this->orderModel->find($id);
        if (!$order) {
            throw new ApiException('订单不存在');
        }
        
        if (!in_array($status, [0, 1, 2, 3])) {
            throw new ApiException('无效的状态');
        }
        
        $this->orderModel->update($id, [
            'order_status' => $status
        ]);
        
        $statusNames = ['待处理', '已确认', '已完成', '已取消'];
        
        $this->log('更新订单状态', '订单管理', "订单 {$order['order_no']} 状态更新为: {$statusNames[$status]}");
        
        return $this->success(null, '状态更新成功');
    }
}
