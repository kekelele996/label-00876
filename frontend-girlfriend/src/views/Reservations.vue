<template>
  <div class="reservations-page">
    <div class="page-header">
      <el-button class="back-btn" link @click="$router.back()">
        <el-icon><ArrowLeft /></el-icon>
      </el-button>
      <h2>我的预约</h2>
    </div>
    
    <div class="page-content" v-loading="loading">
      <div v-for="item in reservations" :key="item.id" class="reservation-card card">
        <div class="reservation-header">
          <el-tag :type="getStatusType(item.status)" size="small">{{ getStatusText(item.status) }}</el-tag>
          <span class="date">预约日期: {{ item.reserve_date }}</span>
        </div>
        <div class="reservation-body">
          <el-image :src="getImageUrl(item.dish_image)" class="dish-image" fit="cover">
            <template #error><div class="image-placeholder">🍽️</div></template>
          </el-image>
          <div class="dish-info">
            <div class="dish-name">{{ item.dish_name }}</div>
            <div class="dish-price">¥{{ item.dish_price }}</div>
            <div class="remark" v-if="item.remark">{{ item.remark }}</div>
          </div>
        </div>
        <div class="reservation-footer" v-if="item.status === 0 || item.status === 1">
          <el-button type="danger" size="small" @click="cancelReservation(item)">取消预约</el-button>
        </div>
      </div>
      
      <div v-if="!loading && reservations.length === 0" class="empty-state">
        <el-icon><Calendar /></el-icon>
        <p>暂无预约</p>
        <el-button type="primary" @click="$router.push('/home')">去预约</el-button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { reservationApi } from '@/api'

const loading = ref(false)
const reservations = ref([])

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `http://localhost:8080${path}`
}

const getStatusType = (status) => {
  const types = { 0: 'warning', 1: 'primary', 2: 'success', 3: 'info' }
  return types[status] || 'info'
}

const getStatusText = (status) => {
  const texts = { 0: '待确认', 1: '已确认', 2: '已完成', 3: '已取消' }
  return texts[status] || '未知'
}

const loadReservations = async () => {
  loading.value = true
  try {
    const res = await reservationApi.list({ page: 1, pageSize: 50 })
    reservations.value = res.data.list
  } catch (e) {} finally { loading.value = false }
}

const cancelReservation = (item) => {
  ElMessageBox.confirm('确定要取消这个预约吗？', '提示').then(async () => {
    try {
      await reservationApi.cancel(item.id)
      ElMessage.success('已取消')
      loadReservations()
    } catch (e) {}
  }).catch(() => {})
}

onMounted(() => {
  loadReservations()
})
</script>

<style lang="scss" scoped>
.reservations-page { min-height: 100vh; background: #FFF5F8; }

.page-header { display: flex; align-items: center; padding: 16px; background: white; .back-btn { margin-right: 8px; } h2 { font-size: 18px; margin: 0; } }

.page-content { padding: 16px; }

.reservation-card {
  .reservation-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; .date { font-size: 12px; color: #909399; } }
  .reservation-body { display: flex; gap: 12px;
    .dish-image { width: 80px; height: 80px; border-radius: 8px; flex-shrink: 0; }
    .dish-info { flex: 1; .dish-name { font-size: 15px; font-weight: 500; color: #303133; margin-bottom: 4px; } .dish-price { font-size: 14px; color: #FF6B9D; margin-bottom: 4px; } .remark { font-size: 12px; color: #909399; } }
  }
  .reservation-footer { margin-top: 12px; padding-top: 12px; border-top: 1px solid #f0f0f0; text-align: right; }
}

.image-placeholder { width: 80px; height: 80px; display: flex; align-items: center; justify-content: center; background: #FFF5F8; font-size: 32px; border-radius: 8px; }
</style>
