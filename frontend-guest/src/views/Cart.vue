<template>
  <div class="page-container">
    <div class="page-header"><h2>🛒 购物车</h2></div>
    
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
            <el-button type="danger" link @click="removeItem(item)"><el-icon><Delete /></el-icon></el-button>
          </div>
        </div>
        <div class="item-subtotal">¥{{ (item.dish_price * item.quantity).toFixed(2) }}</div>
      </div>
    </div>
    
    <div v-else class="empty-state">
      <el-icon><ShoppingCart /></el-icon><p>购物车是空的</p>
      <el-button type="primary" @click="$router.push('/home')">去逛逛</el-button>
    </div>
    
    <div v-if="cartItems.length > 0" class="checkout-bar">
      <div class="total-info"><span>合计：</span><span class="total-amount">¥{{ totalAmount.toFixed(2) }}</span></div>
      <el-button type="primary" size="large" class="checkout-btn" @click="$router.push('/checkout')">去结算 ({{ totalCount }})</el-button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { cartApi } from '@/api'
import { useCartStore } from '@/stores/cart'

const cartStore = useCartStore()
const cartItems = ref([])

const getImageUrl = (path) => path ? (path.startsWith('http') ? path : `http://localhost:8080${path}`) : ''
const totalAmount = computed(() => cartItems.value.reduce((sum, item) => sum + item.dish_price * item.quantity, 0))
const totalCount = computed(() => cartItems.value.reduce((sum, item) => sum + item.quantity, 0))

const loadCart = async () => { try { const res = await cartApi.list(); cartItems.value = res.data.items; cartStore.setCount(res.data.total_count) } catch (e) {} }
const updateQuantity = async (item) => { try { await cartApi.update(item.id, item.quantity); cartStore.setCount(totalCount.value) } catch (e) { loadCart() } }
const removeItem = async (item) => {
  ElMessageBox.confirm('确定要移除吗？', '提示').then(async () => {
    try { await cartApi.remove(item.id); ElMessage.success('已移除'); loadCart() } catch (e) {}
  }).catch(() => {})
}

onMounted(() => { loadCart() })
</script>

<style lang="scss" scoped>
.page-header { margin-bottom: 16px; h2 { font-size: 20px; color: #303133; margin: 0; } }
.cart-item { display: flex; align-items: center; gap: 12px; padding: 16px;
  .item-image { width: 80px; height: 80px; border-radius: 8px; flex-shrink: 0; }
  .item-info { flex: 1; .item-name { font-size: 15px; font-weight: 500; color: #303133; margin-bottom: 4px; } .item-price { font-size: 14px; color: #409EFF; margin-bottom: 8px; } .item-actions { display: flex; align-items: center; gap: 12px; } }
  .item-subtotal { font-size: 16px; font-weight: 600; color: #409EFF; }
}
.image-placeholder { width: 80px; height: 80px; display: flex; align-items: center; justify-content: center; background: #E3F2FD; font-size: 32px; border-radius: 8px; }
.checkout-bar { position: fixed; bottom: 60px; left: 0; right: 0; background: white; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 -2px 12px rgba(0, 0, 0, 0.08);
  .total-info { font-size: 14px; color: #606266; .total-amount { font-size: 24px; font-weight: 600; color: #409EFF; } }
  .checkout-btn { border-radius: 24px; padding: 12px 32px; }
}
</style>
