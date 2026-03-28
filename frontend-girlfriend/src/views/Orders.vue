<template>
  <div class="page-container">
    <div class="page-header">
      <h2>💕 我的订单</h2>
    </div>
    
    <el-tabs v-model="activeTab" @tab-change="loadOrders">
      <el-tab-pane label="全部" name="all" />
      <el-tab-pane label="待支付" name="pending_pay" />
      <el-tab-pane label="待处理" name="pending_process" />
      <el-tab-pane label="已完成" name="completed" />
    </el-tabs>
    
    <div v-loading="loading" class="order-list">
      <div v-for="order in orders" :key="order.id" class="order-card card">
        <div class="order-header">
          <span class="order-no">订单号: {{ order.order_no }}</span>
          <el-tag :type="getStatusType(order)" size="small">{{ getStatusText(order) }}</el-tag>
        </div>
        
        <div class="order-items">
          <div v-for="item in order.items" :key="item.id" class="order-item">
            <el-image :src="getImageUrl(item.dish_image)" class="item-image" fit="cover">
              <template #error><div class="image-placeholder">🍽️</div></template>
            </el-image>
            <div class="item-info">
              <div class="item-name">{{ item.dish_name }}</div>
              <div class="item-meta">¥{{ item.dish_price }} x {{ item.quantity }}</div>
            </div>
            <div class="item-subtotal">¥{{ item.subtotal }}</div>
          </div>
        </div>
        
        <div class="order-footer">
          <div class="order-total">
            <span>{{ order.payment_type === 1 ? '💕 亲亲支付' : '💰 普通支付' }}</span>
            <span class="amount">共 ¥{{ order.total_amount }}</span>
          </div>
          <div class="order-actions">
            <el-button v-if="order.payment_status === 0 && order.order_status !== 3" type="primary" size="small" @click="goPay(order)">去支付</el-button>
            <el-button v-if="order.payment_status === 0 && order.order_status !== 3" size="small" @click="cancelOrder(order)">取消</el-button>
            <el-button v-if="order.order_status === 2 && !order.is_reviewed" type="primary" size="small" @click="goReview(order)">去评价</el-button>
            <span v-if="order.order_status === 2 && order.is_reviewed" class="reviewed-tag">💕 已评价</span>
          </div>
        </div>
      </div>
    </div>
    
    <div v-if="!loading && orders.length === 0" class="empty-state">
      <el-icon><List /></el-icon>
      <p>暂无订单</p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { orderApi } from '@/api'

const router = useRouter()
const loading = ref(false)
const activeTab = ref('all')
const orders = ref([])

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `http://localhost:8080${path}`
}

const getStatusType = (order) => {
  if (order.order_status === 3) return 'info'
  if (order.payment_status === 0) return 'warning'
  if (order.order_status === 2) return 'success'
  return 'primary'
}

const getStatusText = (order) => {
  if (order.order_status === 3) return '已取消'
  if (order.payment_status === 0) return '待支付'
  const texts = { 0: '待处理', 1: '已确认', 2: '已完成' }
  return texts[order.order_status] || '未知'
}

const loadOrders = async () => {
  loading.value = true
  try {
    const params = { page: 1, pageSize: 50 }
    if (activeTab.value === 'pending_pay') {
      // 待支付：payment_status=0
      params.payment_status = 0
    } else if (activeTab.value === 'pending_process') {
      // 待处理：已支付(payment_status=1) 且 order_status=0
      params.payment_status = 1
      params.order_status = 0
    } else if (activeTab.value === 'completed') {
      // 已完成：order_status=2
      params.order_status = 2
    }
    const res = await orderApi.list(params)
    orders.value = res.data.list
  } catch (e) {} finally { loading.value = false }
}

const goPay = (order) => {
  router.push(`/pay/${order.id}`)
}

const cancelOrder = (order) => {
  ElMessageBox.confirm('确定要取消这个订单吗？', '提示').then(async () => {
    try {
      await orderApi.cancel(order.id)
      ElMessage.success('订单已取消')
      loadOrders()
    } catch (e) {}
  }).catch(() => {})
}

const goReview = (order) => {
  router.push(`/dish/${order.items[0].dish_id}?review=1&order_id=${order.id}`)
}

onMounted(() => {
  loadOrders()
})
</script>

<style lang="scss" scoped>
.page-header { margin-bottom: 16px; h2 { font-size: 20px; color: #303133; margin: 0; } }

.order-card {
  .order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f0f0f0;
    
    .order-no { font-size: 12px; color: #909399; }
  }
  
  .order-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 0;
    
    .item-image { width: 60px; height: 60px; border-radius: 6px; flex-shrink: 0; }
    .item-info { flex: 1; .item-name { font-size: 14px; color: #303133; } .item-meta { font-size: 12px; color: #909399; } }
    .item-subtotal { font-size: 14px; color: #FF6B9D; font-weight: 500; }
  }
  
  .order-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid #f0f0f0;
    
    .order-total { font-size: 12px; color: #909399; .amount { font-size: 16px; font-weight: 600; color: #FF6B9D; margin-left: 8px; } }
    .order-actions { display: flex; gap: 8px; align-items: center; .reviewed-tag { font-size: 12px; color: #67C23A; } }
  }
}

.image-placeholder { width: 60px; height: 60px; display: flex; align-items: center; justify-content: center; background: #FFF5F8; font-size: 24px; border-radius: 6px; }
</style>
