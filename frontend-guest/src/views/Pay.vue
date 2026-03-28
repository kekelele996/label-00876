<template>
  <div class="pay-page">
    <div v-if="paying" class="pay-animation">
      <div class="icon">💰</div>
      <div class="text">支付处理中...</div>
    </div>
    
    <div v-else-if="paid" class="pay-success">
      <div class="success-icon">✅</div>
      <h2>支付成功!</h2>
      <p>感谢您的惠顾</p>
      <div class="order-info">
        <div class="info-item"><span>订单号</span><span>{{ order.order_no }}</span></div>
        <div class="info-item"><span>支付金额</span><span class="amount">¥{{ order.total_amount }}</span></div>
        <div class="info-item"><span>支付方式</span><span>💰 普通支付</span></div>
      </div>
      <el-button type="primary" size="large" class="back-btn" @click="$router.push('/orders')">查看订单</el-button>
      <el-button size="large" class="back-btn" @click="$router.push('/home')">继续点餐</el-button>
    </div>
    
    <div v-else class="pay-pending">
      <div class="order-card card">
        <div class="order-header"><span>订单号: {{ order.order_no }}</span></div>
        <div class="order-amount"><span class="label">支付金额</span><span class="amount">¥{{ order.total_amount }}</span></div>
      </div>
      <div class="payment-card card">
        <div class="payment-method">
          <div class="method-icon">💰</div>
          <div class="method-info"><div class="method-name">普通支付</div><div class="method-desc">安全便捷的在线支付</div></div>
        </div>
      </div>
      <div class="pay-action"><el-button type="primary" size="large" class="pay-btn" @click="doPay">💰 确认支付</el-button></div>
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

const loadOrder = async () => { try { const res = await orderApi.detail(route.params.id); order.value = res.data; if (res.data.payment_status === 1) paid.value = true } catch (e) { router.push('/orders') } }

const doPay = async () => {
  paying.value = true
  setTimeout(async () => {
    try { await orderApi.pay(order.value.id); paid.value = true; ElMessage.success('支付成功！') } catch (e) {} finally { paying.value = false }
  }, 2000)
}

onMounted(() => { loadOrder() })
</script>

<style lang="scss" scoped>
.pay-page { min-height: 100vh; background: #E3F2FD; }
.pay-animation { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(135deg, #409EFF 0%, #337ecc 100%); display: flex; flex-direction: column; align-items: center; justify-content: center; z-index: 1000; color: white; .icon { font-size: 80px; animation: pulse 1s ease-in-out infinite; } .text { font-size: 24px; margin-top: 20px; } }
@keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.2); } }
.pay-success { display: flex; flex-direction: column; align-items: center; padding: 60px 24px; text-align: center; .success-icon { font-size: 80px; margin-bottom: 16px; } h2 { font-size: 24px; color: #303133; margin: 0 0 8px; } p { font-size: 16px; color: #409EFF; margin: 0 0 32px; }
  .order-info { width: 100%; max-width: 320px; background: white; border-radius: 16px; padding: 20px; margin-bottom: 32px; .info-item { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0; &:last-child { border-bottom: none; } span:first-child { color: #909399; } .amount { font-size: 18px; font-weight: 600; color: #409EFF; } } }
  .back-btn { width: 100%; max-width: 320px; height: 48px; border-radius: 24px; margin-bottom: 12px; }
}
.pay-pending { padding: 16px; }
.order-card { .order-header { font-size: 12px; color: #909399; margin-bottom: 16px; } .order-amount { text-align: center; .label { display: block; font-size: 14px; color: #909399; margin-bottom: 8px; } .amount { font-size: 40px; font-weight: 700; color: #409EFF; } } }
.payment-method { display: flex; align-items: center; gap: 12px; .method-icon { font-size: 40px; } .method-info { flex: 1; .method-name { font-size: 18px; font-weight: 500; color: #303133; } .method-desc { font-size: 13px; color: #909399; } } }
.pay-action { margin-top: 32px; .pay-btn { width: 100%; height: 56px; border-radius: 28px; font-size: 18px; } }
</style>
