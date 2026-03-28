<template>
  <div class="page-container">
    <!-- 顶部问候 -->
    <div class="greeting-card card">
      <div class="greeting-content">
        <h2>亲爱的，今天想吃什么呀？ 💕</h2>
        <p>为你精心准备了美味佳肴~</p>
      </div>
    </div>
    
    <!-- 搜索栏 -->
    <div class="search-bar">
      <el-input v-model="keyword" placeholder="搜索想吃的菜品" prefix-icon="Search" clearable @keyup.enter="loadDishes" @clear="loadDishes" />
    </div>
    
    <!-- 分类 -->
    <div class="category-scroll">
      <div class="category-item" :class="{ active: selectedCategory === null }" @click="selectCategory(null)">
        <span>全部</span>
      </div>
      <div v-for="cat in categories" :key="cat.id" class="category-item" :class="{ active: selectedCategory === cat.id }" @click="selectCategory(cat.id)">
        <span>{{ cat.name }}</span>
      </div>
    </div>
    
    <!-- 菜品列表 -->
    <div class="dish-grid" v-loading="loading">
      <div v-for="dish in dishes" :key="dish.id" class="dish-card" @click="goDetail(dish.id)">
        <el-image :src="getImageUrl(dish.image)" class="dish-image" fit="cover">
          <template #error><div class="image-placeholder">🍽️</div></template>
        </el-image>
        <div class="dish-info">
          <div class="dish-name">{{ dish.name }}</div>
          <div class="dish-desc">{{ dish.description || '美味可口' }}</div>
          <div class="dish-bottom">
            <div class="dish-price"><span class="unit">¥</span>{{ dish.price }}</div>
            <el-button type="primary" size="small" circle @click.stop="addToCart(dish)">
              <el-icon><Plus /></el-icon>
            </el-button>
          </div>
        </div>
      </div>
    </div>
    
    <div v-if="!loading && dishes.length === 0" class="empty-state">
      <el-icon><Bowl /></el-icon>
      <p>暂无菜品</p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { categoryApi, dishApi, cartApi } from '@/api'
import { useUserStore } from '@/stores/user'
import { useCartStore } from '@/stores/cart'

const router = useRouter()
const userStore = useUserStore()
const cartStore = useCartStore()

const loading = ref(false)
const keyword = ref('')
const categories = ref([])
const dishes = ref([])
const selectedCategory = ref(null)

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `http://localhost:8080${path}`
}

const loadCategories = async () => {
  try {
    const res = await categoryApi.list()
    categories.value = res.data
  } catch (e) {}
}

const loadDishes = async () => {
  loading.value = true
  try {
    const params = {}
    if (selectedCategory.value) params.category_id = selectedCategory.value
    if (keyword.value) params.keyword = keyword.value
    const res = await dishApi.list(params)
    dishes.value = res.data
  } catch (e) {} finally { loading.value = false }
}

const selectCategory = (id) => {
  selectedCategory.value = id
  loadDishes()
}

const goDetail = (id) => {
  router.push(`/dish/${id}`)
}

const addToCart = async (dish) => {
  if (!userStore.token) {
    ElMessage.warning('请先登录哦~')
    router.push('/login')
    return
  }
  try {
    const res = await cartApi.add({ dish_id: dish.id, quantity: 1 })
    cartStore.setCount(res.data.cart_count)
    ElMessage.success('已加入购物车 💕')
  } catch (e) {}
}

onMounted(() => {
  loadCategories()
  loadDishes()
})
</script>

<style lang="scss" scoped>
.greeting-card {
  background: linear-gradient(135deg, #FF6B9D 0%, #FF4081 100%);
  color: white;
  
  h2 { font-size: 20px; margin: 0 0 8px; }
  p { font-size: 14px; margin: 0; opacity: 0.9; }
}

.search-bar {
  margin-bottom: 16px;
  
  :deep(.el-input__wrapper) {
    border-radius: 24px;
    padding: 8px 16px;
  }
}

.category-scroll {
  display: flex;
  gap: 12px;
  overflow-x: auto;
  padding-bottom: 12px;
  margin-bottom: 16px;
  
  &::-webkit-scrollbar { display: none; }
  
  .category-item {
    flex-shrink: 0;
    padding: 8px 20px;
    background: white;
    border-radius: 20px;
    font-size: 14px;
    color: #606266;
    cursor: pointer;
    transition: all 0.3s;
    
    &.active, &:hover {
      background: #FF6B9D;
      color: white;
    }
  }
}

.dish-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}

.image-placeholder {
  width: 100%;
  height: 140px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #FFF5F8;
  font-size: 48px;
}
</style>
