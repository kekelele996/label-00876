<?php
namespace app\controllers;

use app\core\Controller;
use app\models\DishModel;
use app\models\DishVisibilityModel;
use app\models\ReviewModel;
use app\exceptions\ApiException;

/**
 * 菜品控制器
 */
class DishController extends Controller
{
    private DishModel $dishModel;
    private DishVisibilityModel $visibilityModel;

    public function __construct()
    {
        parent::__construct();
        $this->dishModel = new DishModel();
        $this->visibilityModel = new DishVisibilityModel();
    }

    /**
     * 获取菜品列表(前台)
     */
    public function list(): array
    {
        $platform = $this->getPlatform();
        $categoryId = $this->input('category_id');
        $keyword = $this->input('keyword');
        
        $dishes = $this->dishModel->getVisibleDishes(
            $platform,
            $categoryId ? (int)$categoryId : null,
            $keyword
        );
        
        // 获取评分
        $reviewModel = new ReviewModel();
        foreach ($dishes as &$dish) {
            $dish['rating'] = $reviewModel->getDishAverageRating($dish['id']);
        }
        
        return $this->success($dishes);
    }

    /**
     * 获取菜品详情
     */
    public function detail(array $params): array
    {
        $id = (int)$params['id'];
        
        $dish = $this->dishModel->getWithVisibility($id);
        if (!$dish) {
            throw new ApiException('菜品不存在');
        }
        
        // 获取评分和评价
        $reviewModel = new ReviewModel();
        $dish['rating'] = $reviewModel->getDishAverageRating($id);
        $dish['reviews'] = $reviewModel->getDishReviews($id, 1, 5);
        
        return $this->success($dish);
    }

    /**
     * 后台获取菜品列表
     */
    public function adminList(): array
    {
        $pagination = $this->getPagination();
        
        $filters = [
            'category_id' => $this->input('category_id'),
            'status' => $this->input('status'),
            'keyword' => $this->input('keyword')
        ];
        
        $result = $this->dishModel->adminPaginate(
            $pagination['page'],
            $pagination['pageSize'],
            $filters
        );
        
        return $this->success($result);
    }

    /**
     * 新增菜品
     */
    public function create(): array
    {
        $name = $this->input('name');
        $categoryId = (int)$this->input('category_id');
        $description = $this->input('description', '');
        $price = (float)$this->input('price', 0);
        $image = $this->input('image', '');
        $stock = (int)$this->input('stock', 999);
        $status = (int)$this->input('status', 1);
        $girlfriendVisible = (int)$this->input('girlfriend_visible', 1);
        $guestVisible = (int)$this->input('guest_visible', 1);
        
        if (!$name) {
            throw new ApiException('菜品名称不能为空');
        }
        
        if ($categoryId <= 0) {
            throw new ApiException('请选择分类');
        }
        
        if ($price < 0) {
            throw new ApiException('价格不能为负数');
        }
        
        $id = $this->dishModel->create([
            'name' => $name,
            'category_id' => $categoryId,
            'description' => $description,
            'price' => $price,
            'image' => $image,
            'stock' => $stock,
            'status' => $status
        ]);
        
        // 设置可见性
        $this->visibilityModel->setVisibility($id, 1, $girlfriendVisible);
        $this->visibilityModel->setVisibility($id, 2, $guestVisible);
        
        $dish = $this->dishModel->getWithVisibility($id);
        
        $this->log('新增', '菜品管理', "新增菜品: {$name}");
        
        return $this->success($dish, '新增成功');
    }

    /**
     * 更新菜品
     */
    public function update(array $params): array
    {
        $id = (int)$params['id'];
        
        $dish = $this->dishModel->find($id);
        if (!$dish) {
            throw new ApiException('菜品不存在');
        }
        
        $data = [];
        
        $name = $this->input('name');
        if ($name !== null) {
            $data['name'] = $name;
        }
        
        $categoryId = $this->input('category_id');
        if ($categoryId !== null) {
            $data['category_id'] = (int)$categoryId;
        }
        
        $description = $this->input('description');
        if ($description !== null) {
            $data['description'] = $description;
        }
        
        $price = $this->input('price');
        if ($price !== null) {
            $data['price'] = (float)$price;
        }
        
        $image = $this->input('image');
        if ($image !== null) {
            $data['image'] = $image;
        }
        
        $stock = $this->input('stock');
        if ($stock !== null) {
            $data['stock'] = (int)$stock;
        }
        
        $status = $this->input('status');
        if ($status !== null) {
            $data['status'] = (int)$status;
        }
        
        if (!empty($data)) {
            $this->dishModel->update($id, $data);
        }
        
        // 更新可见性
        $girlfriendVisible = $this->input('girlfriend_visible');
        if ($girlfriendVisible !== null) {
            $this->visibilityModel->setVisibility($id, 1, (int)$girlfriendVisible);
        }
        
        $guestVisible = $this->input('guest_visible');
        if ($guestVisible !== null) {
            $this->visibilityModel->setVisibility($id, 2, (int)$guestVisible);
        }
        
        $dish = $this->dishModel->getWithVisibility($id);
        
        $this->log('更新', '菜品管理', "更新菜品: {$dish['name']}");
        
        return $this->success($dish, '更新成功');
    }

    /**
     * 删除菜品
     */
    public function delete(array $params): array
    {
        $id = (int)$params['id'];
        
        $dish = $this->dishModel->find($id);
        if (!$dish) {
            throw new ApiException('菜品不存在');
        }
        
        // 删除可见性记录
        $this->visibilityModel->deleteByDishId($id);
        
        // 删除菜品
        $this->dishModel->delete($id);
        
        $this->log('删除', '菜品管理', "删除菜品: {$dish['name']}");
        
        return $this->success(null, '删除成功');
    }

    /**
     * 设置可见性
     */
    public function setVisibility(array $params): array
    {
        $id = (int)$params['id'];
        
        $dish = $this->dishModel->find($id);
        if (!$dish) {
            throw new ApiException('菜品不存在');
        }
        
        $platform = (int)$this->input('platform');
        $isVisible = (int)$this->input('is_visible');
        
        if (!in_array($platform, [1, 2])) {
            throw new ApiException('无效的平台');
        }
        
        $this->visibilityModel->setVisibility($id, $platform, $isVisible);
        
        $platformName = $platform == 1 ? '女朋友端' : '访客端';
        $visibleName = $isVisible ? '显示' : '隐藏';
        
        $this->log('设置可见性', '菜品管理', "设置菜品 {$dish['name']} 在{$platformName}{$visibleName}");
        
        return $this->success(null, '设置成功');
    }
}
