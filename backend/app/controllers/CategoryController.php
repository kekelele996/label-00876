<?php
namespace app\controllers;

use app\core\Controller;
use app\models\CategoryModel;
use app\exceptions\ApiException;

/**
 * 分类控制器
 */
class CategoryController extends Controller
{
    private CategoryModel $categoryModel;

    public function __construct()
    {
        parent::__construct();
        $this->categoryModel = new CategoryModel();
    }

    /**
     * 获取分类列表(前台)
     */
    public function list(): array
    {
        $categories = $this->categoryModel->getEnabled();
        return $this->success($categories);
    }

    /**
     * 获取分类列表(后台)
     */
    public function adminList(): array
    {
        $pagination = $this->getPagination();
        $keyword = $this->input('keyword');
        $status = $this->input('status');
        
        $conditions = [];
        if ($keyword) {
            $conditions['name'] = ['like' => $keyword];
        }
        if ($status !== null && $status !== '') {
            $conditions['status'] = $status;
        }
        
        $result = $this->categoryModel->paginate(
            $pagination['page'],
            $pagination['pageSize'],
            $conditions,
            'sort_order ASC, id ASC'
        );
        
        return $this->success($result);
    }

    /**
     * 获取全部分类(下拉选择用)
     */
    public function all(): array
    {
        $categories = $this->categoryModel->all([], 'sort_order ASC, id ASC');
        return $this->success($categories);
    }

    /**
     * 新增分类
     */
    public function create(): array
    {
        $name = $this->input('name');
        $icon = $this->input('icon', '');
        $sortOrder = (int)$this->input('sort_order', 0);
        $status = (int)$this->input('status', 1);
        
        if (!$name) {
            throw new ApiException('分类名称不能为空');
        }
        
        if ($this->categoryModel->nameExists($name)) {
            throw new ApiException('分类名称已存在');
        }
        
        $id = $this->categoryModel->create([
            'name' => $name,
            'icon' => $icon,
            'sort_order' => $sortOrder,
            'status' => $status
        ]);
        
        $category = $this->categoryModel->find($id);
        
        $this->log('新增', '分类管理', "新增分类: {$name}");
        
        return $this->success($category, '新增成功');
    }

    /**
     * 更新分类
     */
    public function update(array $params): array
    {
        $id = (int)$params['id'];
        
        $category = $this->categoryModel->find($id);
        if (!$category) {
            throw new ApiException('分类不存在');
        }
        
        $data = [];
        
        $name = $this->input('name');
        if ($name !== null) {
            if ($this->categoryModel->nameExists($name, $id)) {
                throw new ApiException('分类名称已存在');
            }
            $data['name'] = $name;
        }
        
        $icon = $this->input('icon');
        if ($icon !== null) {
            $data['icon'] = $icon;
        }
        
        $sortOrder = $this->input('sort_order');
        if ($sortOrder !== null) {
            $data['sort_order'] = (int)$sortOrder;
        }
        
        $status = $this->input('status');
        if ($status !== null) {
            $data['status'] = (int)$status;
        }
        
        if (empty($data)) {
            throw new ApiException('没有要更新的数据');
        }
        
        $this->categoryModel->update($id, $data);
        
        $category = $this->categoryModel->find($id);
        
        $this->log('更新', '分类管理', "更新分类: {$category['name']}");
        
        return $this->success($category, '更新成功');
    }

    /**
     * 删除分类
     */
    public function delete(array $params): array
    {
        $id = (int)$params['id'];
        
        $category = $this->categoryModel->find($id);
        if (!$category) {
            throw new ApiException('分类不存在');
        }
        
        // 检查是否有菜品使用此分类
        $dishModel = new \app\models\DishModel();
        $count = $dishModel->count(['category_id' => $id]);
        if ($count > 0) {
            throw new ApiException('该分类下有菜品，无法删除');
        }
        
        $this->categoryModel->delete($id);
        
        $this->log('删除', '分类管理', "删除分类: {$category['name']}");
        
        return $this->success(null, '删除成功');
    }
}
