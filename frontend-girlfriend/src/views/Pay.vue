<template>
  <div class="pay-page">
    <!-- 支付动画 -->
    <div v-if="paying" class="love-pay-animation">
      <div class="heart">💕</div>
      <div class="text">亲亲支付中...</div>
    </div>
    
    <!-- 支付成功 -->
    <div v-else-if="paid" class="pay-success">
      <div class="success-icon">✨</div>
      <h2>支付成功!</h2>
      <p>亲亲~ 支付成功啦！💕</p>
      <div class="order-info">
        <div class="info-item">
          <span>订单号</span>
          <span>{{ order.order_no }}</span>
        </div>
        <div class="info-item">
          <span>支付金额</span>
          <span class="amount">¥{{ order.total_amount }}</span>
        </div>
        <div class="info-item">
          <span>支付方式</span>
          <span>💕 亲亲支付</span>
        </div>
      </div>
      <el-button type="primary" size="large" class="back-btn" @click="$router.push('/orders')">查看订单</el-button>
      <el-button size="large" class="back-btn" @click="$router.push('/home')">继续点菜</el-button>
    </div>
    
    <!-- 待支付 -->
    <div v-else class="pay-pending">
      <div class="order-card card">
        <div class="order-header">
          <span>订单号: {{ order.order_no }}</span>
        </div>
        <div class="order-amount">
          <span class="label">支付金额</span>
          <span class="amount">¥{{ order.total_amount }}</span>
        </div>
      </div>
      
      <div class="payment-card card">
        <div class="payment-method">
          <div class="method-icon">💕</div>
          <div class="method-info">
            <div class="method-name">亲亲支付</div>
            <div class="method-desc">给心爱的人一个亲亲就能支付哦~</div>
          </div>
        </div>
      </div>
      
      <div class="pay-action">
        <el-button type="primary" size="large" class="pay-btn" @click="doPay">
          💕 亲亲支付
        </el-button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { orderApi } from '@/api'

const route = useRoute()
const router = useRouter()
const order = ref({})
const paying = ref(false)
const paid = ref(false)

const loadOrder = async () => {
  try {
    const res = await orderApi.detail(route.params.id)
    order.value = res.data
    if (res.data.payment_status === 1) {
      paid.value = true
    }
  } catch (e) { router.push('/orders') }
}

const doPay = async () => {
  paying.value = true
  
  // 模拟支付动画
  setTimeout(async () => {
    try {
      await orderApi.pay(order.value.id)
      paid.value = true
      ElMessage.success('亲亲~ 支付成功啦！💕')
    } catch (e) {} finally { paying.value = false }
  }, 2000)
}

onMounted(() => {
  loadOrder()
})
</script>

<style lang="scss" scoped>
.pay-page { min-height: 100vh; background: #FFF5F8; }

.love-pay-animation {
  position: fixed; top: 0; left: 0; right: 0; bottom: 0;
  background: linear-gradient(135deg, #FF6B9D 0%, #FF4081 100%);
  display: flex; flex-direction: column; align-items: center; justify-content: center; z-index: 1000; color: white;
  .heart { font-size: 80px; animation: heartbeat 1s ease-in-out infinite; }
  .text { font-size: 24px; margin-top: 20px; }
}

@keyframes heartbeat { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.3); } }

.pay-success {
  display: flex; flex-direction: column; align-items: center; padding: 60px 24px; text-align: center;
  .success-icon { font-size: 80px; margin-bottom: 16px; }
  h2 { font-size: 24px; color: #303133; margin: 0 0 8px; }
  p { font-size: 16px; color: #FF6B9D; margin: 0 0 32px; }
  .order-info { width: 100%; max-width: 320px; background: white; border-radius: 16px; padding: 20px; margin-bottom: 32px;
    .info-item { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0; &:last-child { border-bottom: none; }
      span:first-child { color: #909399; } .amount { font-size: 18px; font-weight: 600; color: #FF6B9D; }
    }
  }
  .back-btn { width: 100%; max-width: 320px; height: 48px; border-radius: 24px; margin-bottom: 12px; }
}

.pay-pending { padding: 16px; }

.order-card {
  .order-header { font-size: 12px; color: #909399; margin-bottom: 16px; }
  .order-amount { text-align: center; .label { display: block; font-size: 14px; color: #909399; margin-bottom: 8px; } .amount { font-size: 40px; font-weight: 700; color: #FF6B9D; } }
}

.payment-method { display: flex; align-items: center; gap: 12px;
  .method-icon { font-size: 40px; }
  .method-info { flex: 1; .method-name { font-size: 18px; font-weight: 500; color: #303133; } .method-desc { font-size: 13px; color: #909399; } }
}

.pay-action { margin-top: 32px;
  .pay-btn { width: 100%; height: 56px; border-radius: 28px; font-size: 18px; background: linear-gradient(135deg, #FF6B9D 0%, #FF4081 100%); border: none; }
}
</style>
