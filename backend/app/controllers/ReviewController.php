<?php
namespace app\controllers;

use app\core\Controller;
use app\models\ReviewModel;
use app\models\ReviewReplyModel;
use app\models\DishModel;
use app\models\OrderModel;
use app\exceptions\ApiException;

/**
 * 评价控制器
 */
class ReviewController extends Controller
{
    private ReviewModel $reviewModel;
    private ReviewReplyModel $replyModel;
    private DishModel $dishModel;
    private OrderModel $orderModel;

    public function __construct()
    {
        parent::__construct();
        $this->reviewModel = new ReviewModel();
        $this->replyModel = new ReviewReplyModel();
        $this->dishModel = new DishModel();
        $this->orderModel = new OrderModel();
    }

    /**
     * 获取菜品评价
     */
    public function dishReviews(array $params): array
    {
        $dishId = (int)$params['id'];
        $pagination = $this->getPagination();
        
        $result = $this->reviewModel->getDishReviews(
            $dishId,
            $pagination['page'],
            $pagination['pageSize']
        );
        
        return $this->success($result);
    }

    /**
     * 新增评价
     */
    public function create(): array
    {
        $dishId = (int)$this->input('dish_id');
        $orderId = $this->input('order_id');
        $rating = (int)$this->input('rating', 5);
        $content = $this->input('content', '');
        $images = $this->input('images', '');
        
        if ($dishId <= 0) {
            throw new ApiException('请选择菜品');
        }
        
        if ($rating < 1 || $rating > 5) {
            throw new ApiException('评分必须在1-5之间');
        }
        
        // 检查菜品
        $dish = $this->dishModel->find($dishId);
        if (!$dish) {
            throw new ApiException('菜品不存在');
        }
        
        // 如果有订单ID，检查订单
        if ($orderId) {
            $order = $this->orderModel->find($orderId);
            if (!$order || $order['user_id'] != $this->user['id']) {
                throw new ApiException('订单不存在');
            }
            if ($order['order_status'] != 2) {
                throw new ApiException('订单未完成，无法评价');
            }
            // 检查是否已评价
            if ($this->reviewModel->hasReviewed($this->user['id'], $dishId, $orderId)) {
                throw new ApiException('您已评价过此菜品');
            }
        }
        
        $id = $this->reviewModel->create([
            'user_id' => $this->user['id'],
            'dish_id' => $dishId,
            'order_id' => $orderId ?: null,
            'rating' => $rating,
            'content' => $content,
            'images' => is_array($images) ? json_encode($images) : $images
        ]);
        
        $this->log('新增评价', '评价管理', "评价菜品: {$dish['name']}，评分: {$rating}");
        
        return $this->success(['id' => $id], '评价成功');
    }

    /**
     * 获取我的评价列表
     */
    public function myReviews(): array
    {
        $result = $this->reviewModel->getUserReviews($this->user['id']);
        return $this->success($result);
    }

    /**
     * 后台获取评价列表
     */
    public function adminList(): array
    {
        $pagination = $this->getPagination();
        
        $filters = [
            'rating' => $this->input('rating'),
            'has_reply' => $this->input('has_reply')
        ];
        
        $result = $this->reviewModel->adminPaginate(
            $pagination['page'],
            $pagination['pageSize'],
            $filters
        );
        
        return $this->success($result);
    }

    /**
     * 回复评价
     */
    public function reply(array $params): array
    {
        $reviewId = (int)$params['id'];
        $content = $this->input('content');
        
        if (!$content) {
            throw new ApiException('回复内容不能为空');
        }
        
        // 检查评价
        $review = $this->reviewModel->find($reviewId);
        if (!$review) {
            throw new ApiException('评价不存在');
        }
        
        // 检查是否已回复
        $existingReply = $this->reviewModel->getReply($reviewId);
        if ($existingReply) {
            // 更新回复
            $this->replyModel->update($existingReply['id'], [
                'content' => $content,
                'admin_id' => $this->user['id']
            ]);
        } else {
            // 新增回复
            $this->replyModel->create([
                'review_id' => $reviewId,
                'admin_id' => $this->user['id'],
                'content' => $content
            ]);
        }
        
        $this->log('回复评价', '评价管理', "回复评价ID: {$reviewId}");
        
        return $this->success(null, '回复成功');
    }
}
