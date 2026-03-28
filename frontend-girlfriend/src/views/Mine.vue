<template>
  <div class="page-container">
    <div class="user-card card">
      <div class="user-info">
        <div class="user-detail">
          <div class="user-name">{{ userStore.user?.nickname || userStore.user?.username || '未登录' }}</div>
          <div class="user-type">💕 女朋友专属</div>
        </div>
      </div>
    </div>
    
    <div class="menu-card card">
      <div class="menu-item" @click="$router.push('/reservations')">
        <el-icon><Calendar /></el-icon>
        <span>我的预约</span>
        <el-icon class="arrow"><ArrowRight /></el-icon>
      </div>
      <div class="menu-item" @click="$router.push('/orders')">
        <el-icon><List /></el-icon>
        <span>我的订单</span>
        <el-icon class="arrow"><ArrowRight /></el-icon>
      </div>
      <div class="menu-item" @click="$router.push('/my-reviews')">
        <el-icon><ChatLineSquare /></el-icon>
        <span>我的评价</span>
        <el-icon class="arrow"><ArrowRight /></el-icon>
      </div>
    </div>
    
    <div class="menu-card card">
      <div class="menu-item" @click="handleLogout">
        <el-icon><SwitchButton /></el-icon>
        <span>退出登录</span>
        <el-icon class="arrow"><ArrowRight /></el-icon>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { ElMessageBox } from 'element-plus'
import { useUserStore } from '@/stores/user'

const router = useRouter()
const userStore = useUserStore()

const handleLogout = () => {
  ElMessageBox.confirm('确定要退出登录吗？', '提示').then(() => {
    userStore.logout()
    router.push('/login')
  }).catch(() => {})
}
</script>

<style lang="scss" scoped>
.user-card {
  background: linear-gradient(135deg, #FF6B9D 0%, #FF4081 100%);
  color: white;
  
  .user-info {
    display: flex;
    align-items: center;
    gap: 16px;
    
    .user-detail { .user-name { font-size: 20px; font-weight: 600; margin-bottom: 4px; } .user-type { font-size: 14px; opacity: 0.9; } }
  }
}

.menu-card {
  padding: 0;
  
  .menu-item {
    display: flex;
    align-items: center;
    padding: 16px 20px;
    border-bottom: 1px solid #f5f5f5;
    cursor: pointer;
    transition: background 0.3s;
    
    &:last-child { border-bottom: none; }
    &:hover { background: #FFF5F8; }
    
    .el-icon { font-size: 20px; color: #FF6B9D; margin-right: 12px; }
    span { flex: 1; font-size: 15px; color: #303133; }
    .arrow { color: #c0c4cc; margin-right: 0; }
  }
}
</style>
