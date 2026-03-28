<?php
namespace app\controllers;

use app\core\Controller;
use app\models\ReservationModel;
use app\models\DishModel;
use app\exceptions\ApiException;

/**
 * 预约控制器
 */
class ReservationController extends Controller
{
    private ReservationModel $reservationModel;
    private DishModel $dishModel;

    public function __construct()
    {
        parent::__construct();
        $this->reservationModel = new ReservationModel();
        $this->dishModel = new DishModel();
    }

    /**
     * 获取预约列表
     */
    public function list(): array
    {
        $pagination = $this->getPagination();
        
        $result = $this->reservationModel->getUserReservations(
            $this->user['id'],
            $pagination['page'],
            $pagination['pageSize']
        );
        
        return $this->success($result);
    }

    /**
     * 新增预约
     */
    public function create(): array
    {
        $dishId = (int)$this->input('dish_id');
        $reserveDate = $this->input('reserve_date');
        $remark = $this->input('remark', '');
        
        if ($dishId <= 0) {
            throw new ApiException('请选择菜品');
        }
        
        if (!$reserveDate) {
            throw new ApiException('请选择预约日期');
        }
        
        // 验证日期格式和是否是未来日期
        $date = strtotime($reserveDate);
        if (!$date || $date < strtotime(date('Y-m-d'))) {
            throw new ApiException('预约日期必须是今天或之后');
        }
        
        // 检查菜品
        $dish = $this->dishModel->find($dishId);
        if (!$dish) {
            throw new ApiException('菜品不存在');
        }
        
        // 检查是否已预约
        if ($this->reservationModel->hasReserved($this->user['id'], $dishId, $reserveDate)) {
            throw new ApiException('该日期已预约此菜品');
        }
        
        $id = $this->reservationModel->create([
            'user_id' => $this->user['id'],
            'dish_id' => $dishId,
            'reserve_date' => $reserveDate,
            'remark' => $remark,
            'status' => 0
        ]);
        
        $this->log('新增预约', '预约管理', "预约菜品: {$dish['name']}，日期: {$reserveDate}");
        
        return $this->success(['id' => $id], '预约成功');
    }

    /**
     * 取消预约
     */
    public function cancel(array $params): array
    {
        $id = (int)$params['id'];
        
        $reservation = $this->reservationModel->find($id);
        if (!$reservation || $reservation['user_id'] != $this->user['id']) {
            throw new ApiException('预约不存在');
        }
        
        if ($reservation['status'] == 3) {
            throw new ApiException('预约已取消');
        }
        
        if ($reservation['status'] == 2) {
            throw new ApiException('预约已完成，无法取消');
        }
        
        $this->reservationModel->update($id, ['status' => 3]);
        
        $this->log('取消预约', '预约管理', "取消预约ID: {$id}");
        
        return $this->success(null, '预约已取消');
    }

    /**
     * 后台获取预约列表
     */
    public function adminList(): array
    {
        $pagination = $this->getPagination();
        
        $filters = [
            'status' => $this->input('status'),
            'start_date' => $this->input('start_date'),
            'end_date' => $this->input('end_date')
        ];
        
        $result = $this->reservationModel->adminPaginate(
            $pagination['page'],
            $pagination['pageSize'],
            $filters
        );
        
        return $this->success($result);
    }

    /**
     * 后台更新预约状态
     */
    public function updateStatus(array $params): array
    {
        $id = (int)$params['id'];
        $status = (int)$this->input('status');
        
        $reservation = $this->reservationModel->find($id);
        if (!$reservation) {
            throw new ApiException('预约不存在');
        }
        
        if (!in_array($status, [0, 1, 2, 3])) {
            throw new ApiException('无效的状态');
        }
        
        $this->reservationModel->update($id, ['status' => $status]);
        
        $statusNames = ['待确认', '已确认', '已完成', '已取消'];
        
        $this->log('更新预约状态', '预约管理', "预约ID: {$id} 状态更新为: {$statusNames[$status]}");
        
        return $this->success(null, '状态更新成功');
    }
}
