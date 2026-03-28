<template>
  <div class="page-container">
    <div class="dashboard-header">
      <h2>欢迎回来，{{ userStore.user?.nickname || '管理员' }} 💕</h2>
      <p>今天也要好好经营我们的小厨房哦~</p>
    </div>
    
    <!-- 统计卡片 -->
    <el-row :gutter="24" class="stat-row">
      <el-col :span="6">
        <div class="stat-card" style="background: linear-gradient(135deg, #FF6B9D 0%, #FF4081 100%);">
          <div class="stat-content">
            <div class="stat-title">今日订单</div>
            <div class="stat-value">{{ stats.orders?.today_orders || 0 }}</div>
          </div>
          <el-icon class="stat-icon"><List /></el-icon>
        </div>
      </el-col>
      <el-col :span="6">
        <div class="stat-card" style="background: linear-gradient(135deg, #67C23A 0%, #529b2e 100%);">
          <div class="stat-content">
            <div class="stat-title">今日收入</div>
            <div class="stat-value">¥{{ (stats.orders?.today_amount || 0).toFixed(2) }}</div>
          </div>
          <el-icon class="stat-icon"><Money /></el-icon>
        </div>
      </el-col>
      <el-col :span="6">
        <div class="stat-card" style="background: linear-gradient(135deg, #E6A23C 0%, #cf9236 100%);">
          <div class="stat-content">
            <div class="stat-title">待处理订单</div>
            <div class="stat-value">{{ stats.orders?.pending_orders || 0 }}</div>
          </div>
          <el-icon class="stat-icon"><Bell /></el-icon>
        </div>
      </el-col>
      <el-col :span="6">
        <div class="stat-card" style="background: linear-gradient(135deg, #409EFF 0%, #337ecc 100%);">
          <div class="stat-content">
            <div class="stat-title">总用户数</div>
            <div class="stat-value">{{ stats.users?.total || 0 }}</div>
          </div>
          <el-icon class="stat-icon"><User /></el-icon>
        </div>
      </el-col>
    </el-row>
    
    <el-row :gutter="24">
      <!-- 数据概览 -->
      <el-col :span="12">
        <div class="card">
          <div class="card-title">数据概览</div>
          <div class="overview-list">
            <div class="overview-item">
              <span class="label">累计订单</span>
              <span class="value">{{ stats.orders?.total_orders || 0 }} 单</span>
            </div>
            <div class="overview-item">
              <span class="label">累计收入</span>
              <span class="value">¥{{ (stats.orders?.total_amount || 0).toFixed(2) }}</span>
            </div>
            <div class="overview-item">
              <span class="label">女朋友用户</span>
              <span class="value">{{ stats.users?.girlfriend || 0 }} 人</span>
            </div>
            <div class="overview-item">
              <span class="label">访客用户</span>
              <span class="value">{{ stats.users?.guest || 0 }} 人</span>
            </div>
            <div class="overview-item">
              <span class="label">上架菜品</span>
              <span class="value">{{ stats.dishes?.active || 0 }} / {{ stats.dishes?.total || 0 }} 道</span>
            </div>
            <div class="overview-item">
              <span class="label">累计评价</span>
              <span class="value">{{ stats.reviews?.total || 0 }} 条</span>
            </div>
          </div>
        </div>
      </el-col>
      
      <!-- 温馨提示 -->
      <el-col :span="12">
        <div class="card">
          <div class="card-title">💡 温馨提示</div>
          <ul class="tips-list">
            <li>记得及时处理待处理的订单哦~</li>
            <li>女朋友的预约要优先安排呢~</li>
            <li>收到差评要及时回复沟通~</li>
            <li>定期更新菜品，给她惊喜~</li>
          </ul>
        </div>
      </el-col>
    </el-row>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { dashboardApi } from '@/api'
import { useUserStore } from '@/stores/user'

const userStore = useUserStore()
const stats = ref({})

const loadData = async () => {
  try {
    const res = await dashboardApi.getData()
    stats.value = res.data
  } catch (e) {
    console.error(e)
  }
}

onMounted(() => {
  loadData()
})
</script>

<style lang="scss" scoped>
.dashboard-header {
  margin-bottom: 24px;
  
  h2 {
    font-size: 24px;
    color: #303133;
    margin: 0 0 8px;
  }
  
  p {
    font-size: 14px;
    color: #909399;
    margin: 0;
  }
}

.stat-row {
  margin-bottom: 24px;
}

.stat-card {
  border-radius: 12px;
  padding: 24px;
  color: white;
  position: relative;
  overflow: hidden;
  
  .stat-content {
    position: relative;
    z-index: 1;
  }
  
  .stat-title {
    font-size: 14px;
    opacity: 0.9;
    margin-bottom: 8px;
  }
  
  .stat-value {
    font-size: 28px;
    font-weight: 700;
  }
  
  .stat-icon {
    position: absolute;
    right: 20px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 64px;
    opacity: 0.2;
  }
}

.overview-list {
  .overview-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
    
    &:last-child {
      border-bottom: none;
    }
    
    .label {
      color: #606266;
    }
    
    .value {
      font-weight: 600;
      color: #FF6B9D;
    }
  }
}

.tips-list {
  margin: 0;
  padding-left: 20px;
  
  li {
    color: #606266;
    line-height: 2;
  }
}
</style>
