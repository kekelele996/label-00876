<template>
  <div class="detail-page">
    <div class="detail-header">
      <el-button class="back-btn" circle @click="$router.back()">
        <el-icon><ArrowLeft /></el-icon>
      </el-button>
    </div>
    
    <el-image :src="getImageUrl(dish.image)" class="dish-image" fit="cover">
      <template #error><div class="image-placeholder">🍽️</div></template>
    </el-image>
    
    <div class="detail-content">
      <div class="dish-info card">
        <h1 class="dish-name">{{ dish.name }}</h1>
        <div class="dish-meta">
          <el-rate v-model="dish.rating" disabled show-score />
          <span class="sales">月售 {{ dish.sales }} 份</span>
        </div>
        <div class="dish-price">
          <span class="unit">¥</span>{{ dish.price }}
        </div>
        <p class="dish-desc">{{ dish.description || '美味可口，值得品尝~' }}</p>
      </div>
      
      <div class="action-card card">
        <el-button type="primary" size="large" class="action-btn" @click="addToCart">
          <el-icon><ShoppingCart /></el-icon>
          加入购物车
        </el-button>
        <el-button size="large" class="action-btn reserve-btn" @click="showReserveDialog = true">
          <el-icon><Calendar /></el-icon>
          预约想吃
        </el-button>
      </div>
      
      <div class="review-section card">
        <div class="section-title">💬 用户评价</div>
        <div v-if="reviews.length > 0" class="review-list">
          <div v-for="review in reviews" :key="review.id" class="review-item">
            <div class="review-header">
              <div class="review-info">
                <span class="name">{{ review.nickname || '用户' }}</span>
                <el-rate v-model="review.rating" disabled size="small" />
              </div>
              <span class="time">{{ review.created_at?.slice(0, 10) }}</span>
            </div>
            <p class="review-content">{{ review.content || '好吃！' }}</p>
            <div v-if="review.reply" class="review-reply">
              <span class="reply-label">商家回复：</span>{{ review.reply.content }}
            </div>
          </div>
        </div>
        <div v-else class="empty-reviews">暂无评价，快来尝尝吧~</div>
      </div>
    </div>
    
    <!-- 评价弹窗 -->
    <el-dialog v-model="showReviewDialog" title="发表评价 💬" width="90%">
      <el-form :model="reviewForm" label-position="top">
        <el-form-item label="评分">
          <el-rate v-model="reviewForm.rating" :colors="['#FF6B9D', '#FF6B9D', '#FF6B9D']" size="large" />
        </el-form-item>
        <el-form-item label="评价内容">
          <el-input v-model="reviewForm.content" type="textarea" :rows="4" placeholder="说说你的用餐感受吧~" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="showReviewDialog = false">取消</el-button>
        <el-button type="primary" @click="submitReview">提交评价</el-button>
      </template>
    </el-dialog>
    
    <!-- 预约弹窗 -->
    <el-dialog v-model="showReserveDialog" title="预约想吃" width="90%">
      <el-form :model="reserveForm" label-position="top">
        <el-form-item label="预约日期">
          <el-date-picker v-model="reserveForm.reserve_date" type="date" placeholder="选择日期" value-format="YYYY-MM-DD" :disabled-date="disabledDate" style="width: 100%;" />
        </el-form-item>
        <el-form-item label="备注">
          <el-input v-model="reserveForm.remark" type="textarea" placeholder="想说点什么~" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="showReserveDialog = false">取消</el-button>
        <el-button type="primary" @click="submitReserve">确定预约</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { dishApi, cartApi, reservationApi, reviewApi } from '@/api'
import { useUserStore } from '@/stores/user'
import { useCartStore } from '@/stores/cart'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()
const cartStore = useCartStore()

const dish = ref({})
const reviews = ref([])
const showReserveDialog = ref(false)
const showReviewDialog = ref(false)
const reserveForm = reactive({ reserve_date: '', remark: '' })
const reviewForm = reactive({ rating: 5, content: '' })

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `http://localhost:8080${path}`
}

const disabledDate = (date) => {
  return date < new Date(new Date().setHours(0, 0, 0, 0))
}

const loadDish = async () => {
  try {
    const res = await dishApi.detail(route.params.id)
    dish.value = res.data
    reviews.value = res.data.reviews?.list || []
  } catch (e) { router.back() }
}

const addToCart = async () => {
  if (!userStore.token) {
    ElMessage.warning('请先登录哦~')
    router.push('/login')
    return
  }
  try {
    const res = await cartApi.add({ dish_id: dish.value.id, quantity: 1 })
    cartStore.setCount(res.data.cart_count)
    ElMessage.success('已加入购物车 💕')
  } catch (e) {}
}

const submitReserve = async () => {
  if (!userStore.token) {
    ElMessage.warning('请先登录哦~')
    router.push('/login')
    return
  }
  if (!reserveForm.reserve_date) {
    ElMessage.warning('请选择预约日期')
    return
  }
  try {
    await reservationApi.create({ dish_id: dish.value.id, ...reserveForm })
    ElMessage.success('预约成功，等你来吃哦~ 💕')
    showReserveDialog.value = false
    reserveForm.reserve_date = ''
    reserveForm.remark = ''
  } catch (e) {}
}

const submitReview = async () => {
  if (!userStore.token) {
    ElMessage.warning('请先登录哦~')
    router.push('/login')
    return
  }
  if (!reviewForm.rating) {
    ElMessage.warning('请选择评分')
    return
  }
  if (!reviewForm.content || !reviewForm.content.trim()) {
    ElMessage.warning('请填写评价内容')
    return
  }
  try {
    await reviewApi.create({
      dish_id: dish.value.id,
      order_id: route.query.order_id,
      rating: reviewForm.rating,
      content: reviewForm.content
    })
    ElMessage.success('评价成功，谢谢你的反馈~ 💕')
    showReviewDialog.value = false
    reviewForm.rating = 5
    reviewForm.content = ''
    loadDish() // 重新加载评价列表
  } catch (e) {}
}

onMounted(() => {
  loadDish()
  // 检查是否需要显示评价弹窗
  if (route.query.review === '1') {
    showReviewDialog.value = true
  }
})
</script>

<style lang="scss" scoped>
.detail-page { min-height: 100vh; background: #FFF5F8; padding-bottom: 20px; }

.detail-header { position: absolute; top: 16px; left: 16px; z-index: 10; .back-btn { background: rgba(255,255,255,0.9); } }

.dish-image { width: 100%; height: 280px; }

.image-placeholder { width: 100%; height: 280px; display: flex; align-items: center; justify-content: center; background: #FFF5F8; font-size: 80px; }

.detail-content { padding: 16px; margin-top: -40px; position: relative; }

.dish-info {
  .dish-name { font-size: 22px; font-weight: 600; color: #303133; margin: 0 0 8px; }
  .dish-meta { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; .sales { font-size: 12px; color: #909399; } }
  .dish-price { font-size: 28px; font-weight: 700; color: #FF6B9D; margin-bottom: 12px; .unit { font-size: 16px; } }
  .dish-desc { font-size: 14px; color: #606266; line-height: 1.6; margin: 0; }
}

.action-card { display: flex; gap: 12px; .action-btn { flex: 1; height: 48px; border-radius: 24px; } .reserve-btn { background: white; color: #FF6B9D; border-color: #FF6B9D; } }

.review-section {
  .review-list { .review-item { padding: 12px 0; border-bottom: 1px solid #f0f0f0; &:last-child { border-bottom: none; } } }
  .review-header { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; .review-info { flex: 1; .name { font-size: 14px; color: #303133; display: block; } } .time { font-size: 12px; color: #909399; } }
  .review-content { font-size: 14px; color: #606266; margin: 0 0 8px; line-height: 1.6; }
  .review-reply { font-size: 13px; color: #909399; background: #f9f9f9; padding: 8px 12px; border-radius: 6px; .reply-label { color: #FF6B9D; } }
  .empty-reviews { text-align: center; color: #909399; padding: 20px; }
}
</style>
