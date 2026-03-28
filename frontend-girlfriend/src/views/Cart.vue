<template>
  <div class="page-container">
    <div class="page-header">
      <h2>💕 我的购物车</h2>
    </div>
    
    <div v-if="cartItems.length > 0" class="cart-list">
      <div v-for="item in cartItems" :key="item.id" class="cart-item card">
        <el-image :src="getImageUrl(item.dish_image)" class="item-image" fit="cover">
          <template #error><div class="image-placeholder">🍽️</div></template>
        </el-image>
        <div class="item-info">
          <div class="item-name">{{ item.dish_name }}</div>
          <div class="item-price">¥{{ item.dish_price }}</div>
          <div class="item-actions">
            <el-input-number v-model="item.quantity" :min="1" :max="99" size="small" @change="updateQuantity(item)" />
            <el-button type="danger" link @click="removeItem(item)">
              <el-icon><Delete /></el-icon>
            </el-button>
          </div>
        </div>
        <div class="item-subtotal">¥{{ (item.dish_price * item.quantity).toFixed(2) }}</div>
      </div>
    </div>
    
    <div v-else class="empty-state">
      <el-icon><ShoppingCart /></el-icon>
      <p>购物车是空的哦~</p>
      <el-button type="primary" @click="$router.push('/home')">去逛逛</el-button>
    </div>
    
    <!-- 底部结算栏 -->
    <div v-if="cartItems.length > 0" class="checkout-bar">
      <div class="total-info">
        <span>合计：</span>
        <span class="total-amount">¥{{ totalAmount.toFixed(2) }}</span>
      </div>
      <el-button type="primary" size="large" class="checkout-btn" @click="goCheckout">
        去结算 ({{ totalCount }})
      </el-button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { cartApi } from '@/api'
import { useCartStore } from '@/stores/cart'

const router = useRouter()
const cartStore = useCartStore()
const cartItems = ref([])
const loading = ref(false)

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `http://localhost:8080${path}`
}

const totalAmount = computed(() => {
  return cartItems.value.reduce((sum, item) => sum + item.dish_price * item.quantity, 0)
})

const totalCount = computed(() => {
  return cartItems.value.reduce((sum, item) => sum + item.quantity, 0)
})

const loadCart = async () => {
  loading.value = true
  try {
    const res = await cartApi.list()
    cartItems.value = res.data.items
    cartStore.setCount(res.data.total_count)
  } catch (e) {} finally { loading.value = false }
}

const updateQuantity = async (item) => {
  try {
    await cartApi.update(item.id, item.quantity)
    cartStore.setCount(totalCount.value)
  } catch (e) { loadCart() }
}

const removeItem = async (item) => {
  ElMessageBox.confirm('确定要移除这道菜吗？', '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消'
  }).then(async () => {
    try {
      await cartApi.remove(item.id)
      ElMessage.success('已移除')
      loadCart()
    } catch (e) {}
  }).catch(() => {})
}

const goCheckout = () => {
  router.push('/checkout')
}

onMounted(() => {
  loadCart()
})
</script>

<style lang="scss" scoped>
.page-header {
  margin-bottom: 16px;
  h2 { font-size: 20px; color: #303133; margin: 0; }
}

.cart-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px;
  
  .item-image {
    width: 80px;
    height: 80px;
    border-radius: 8px;
    flex-shrink: 0;
  }
  
  .item-info {
    flex: 1;
    
    .item-name {
      font-size: 15px;
      font-weight: 500;
      color: #303133;
      margin-bottom: 4px;
    }
    
    .item-price {
      font-size: 14px;
      color: #FF6B9D;
      margin-bottom: 8px;
    }
    
    .item-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }
  }
  
  .item-subtotal {
    font-size: 16px;
    font-weight: 600;
    color: #FF6B9D;
  }
}

.image-placeholder {
  width: 80px;
  height: 80px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #FFF5F8;
  font-size: 32px;
  border-radius: 8px;
}

.checkout-bar {
  position: fixed;
  bottom: 60px;
  left: 0;
  right: 0;
  background: white;
  padding: 12px 16px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 -2px 12px rgba(0, 0, 0, 0.08);
  
  .total-info {
    font-size: 14px;
    color: #606266;
    
    .total-amount {
      font-size: 24px;
      font-weight: 600;
      color: #FF6B9D;
    }
  }
  
  .checkout-btn {
    border-radius: 24px;
    padding: 12px 32px;
    background: linear-gradient(135deg, #FF6B9D 0%, #FF4081 100%);
    border: none;
  }
}
</style>
