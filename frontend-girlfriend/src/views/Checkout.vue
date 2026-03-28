<template>
  <div class="checkout-page">
    <div class="page-header">
      <el-button class="back-btn" link @click="$router.back()">
        <el-icon><ArrowLeft /></el-icon>
      </el-button>
      <h2>确认订单</h2>
    </div>
    
    <div class="checkout-content">
      <div class="order-items card">
        <div class="section-title">💕 订单菜品</div>
        <div v-for="item in cartItems" :key="item.id" class="order-item">
          <el-image :src="getImageUrl(item.dish_image)" class="item-image" fit="cover">
            <template #error><div class="image-placeholder">🍽️</div></template>
          </el-image>
          <div class="item-info">
            <div class="item-name">{{ item.dish_name }}</div>
            <div class="item-price">¥{{ item.dish_price }} x {{ item.quantity }}</div>
          </div>
          <div class="item-subtotal">¥{{ (item.dish_price * item.quantity).toFixed(2) }}</div>
        </div>
      </div>
      
      <div class="remark-card card">
        <div class="section-title">📝 备注</div>
        <el-input v-model="remark" type="textarea" :rows="2" placeholder="有什么想说的吗~" />
      </div>
      
      <div class="payment-card card">
        <div class="section-title">💕 支付方式</div>
        <div class="payment-method active">
          <div class="method-icon">💕</div>
          <div class="method-info">
            <div class="method-name">亲亲支付</div>
            <div class="method-desc">女朋友专属支付方式</div>
          </div>
          <el-icon><Select /></el-icon>
        </div>
      </div>
    </div>
    
    <div class="checkout-footer">
      <div class="total-info">
        <span>合计：</span>
        <span class="total-amount">¥{{ totalAmount.toFixed(2) }}</span>
      </div>
      <el-button type="primary" size="large" class="submit-btn" :loading="submitting" @click="submitOrder">
        提交订单
      </el-button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { cartApi, orderApi } from '@/api'

const router = useRouter()
const cartItems = ref([])
const remark = ref('')
const submitting = ref(false)

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `http://localhost:8080${path}`
}

const totalAmount = computed(() => {
  return cartItems.value.reduce((sum, item) => sum + item.dish_price * item.quantity, 0)
})

const loadCart = async () => {
  try {
    const res = await cartApi.list()
    cartItems.value = res.data.items
    if (cartItems.value.length === 0) {
      ElMessage.warning('购物车是空的')
      router.push('/cart')
    }
  } catch (e) { router.push('/cart') }
}

const submitOrder = async () => {
  submitting.value = true
  try {
    const res = await orderApi.create({ remark: remark.value, payment_type: 1 })
    ElMessage.success('订单创建成功')
    router.push(`/pay/${res.data.id}`)
  } catch (e) {} finally { submitting.value = false }
}

onMounted(() => {
  loadCart()
})
</script>

<style lang="scss" scoped>
.checkout-page { min-height: 100vh; background: #FFF5F8; padding-bottom: 100px; }

.page-header { display: flex; align-items: center; padding: 16px; background: white; .back-btn { margin-right: 8px; } h2 { font-size: 18px; margin: 0; } }

.checkout-content { padding: 16px; }

.order-item { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f0f0f0; &:last-child { border-bottom: none; }
  .item-image { width: 60px; height: 60px; border-radius: 6px; flex-shrink: 0; }
  .item-info { flex: 1; .item-name { font-size: 14px; color: #303133; } .item-price { font-size: 12px; color: #909399; } }
  .item-subtotal { font-size: 14px; color: #FF6B9D; font-weight: 500; }
}

.image-placeholder { width: 60px; height: 60px; display: flex; align-items: center; justify-content: center; background: #FFF5F8; font-size: 24px; border-radius: 6px; }

.payment-method { display: flex; align-items: center; gap: 12px; padding: 16px; background: #FFF5F8; border-radius: 12px; border: 2px solid #FF6B9D;
  .method-icon { font-size: 32px; }
  .method-info { flex: 1; .method-name { font-size: 16px; font-weight: 500; color: #303133; } .method-desc { font-size: 12px; color: #909399; } }
  .el-icon { color: #FF6B9D; font-size: 20px; }
}

.checkout-footer { position: fixed; bottom: 0; left: 0; right: 0; background: white; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 -2px 12px rgba(0, 0, 0, 0.08);
  .total-info { font-size: 14px; color: #606266; .total-amount { font-size: 24px; font-weight: 600; color: #FF6B9D; } }
  .submit-btn { border-radius: 24px; padding: 12px 32px; background: linear-gradient(135deg, #FF6B9D 0%, #FF4081 100%); border: none; }
}
</style>
