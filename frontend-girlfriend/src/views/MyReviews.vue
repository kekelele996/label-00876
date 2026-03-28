<template>
  <div class="page-container">
    <div class="page-header">
      <el-button class="back-btn" circle @click="$router.back()">
        <el-icon><ArrowLeft /></el-icon>
      </el-button>
      <h2>💬 我的评价</h2>
    </div>
    
    <div v-loading="loading" class="review-list">
      <div v-for="review in reviews" :key="review.id" class="review-card card">
        <div class="review-dish">
          <el-image :src="getImageUrl(review.dish_image)" class="dish-image" fit="cover">
            <template #error><div class="image-placeholder">🍽️</div></template>
          </el-image>
          <div class="dish-info">
            <div class="dish-name">{{ review.dish_name }}</div>
            <el-rate v-model="review.rating" disabled size="small" />
          </div>
          <span class="review-time">{{ review.created_at?.slice(0, 10) }}</span>
        </div>
        
        <div class="review-content">{{ review.content }}</div>
        
        <div v-if="review.reply" class="review-reply">
          <div class="reply-header">
            <span class="reply-label">💕 商家回复</span>
            <span class="reply-time">{{ review.reply.created_at?.slice(0, 10) }}</span>
          </div>
          <div class="reply-content">{{ review.reply.content }}</div>
        </div>
        
        <div v-else class="no-reply">暂无回复</div>
      </div>
    </div>
    
    <div v-if="!loading && reviews.length === 0" class="empty-state">
      <el-icon><ChatLineSquare /></el-icon>
      <p>暂无评价记录</p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { reviewApi } from '@/api'

const loading = ref(false)
const reviews = ref([])

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `http://localhost:8080${path}`
}

const loadReviews = async () => {
  loading.value = true
  try {
    const res = await reviewApi.myList()
    reviews.value = res.data.list || res.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadReviews()
})
</script>

<style lang="scss" scoped>
.page-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
  
  .back-btn { flex-shrink: 0; }
  h2 { font-size: 20px; color: #303133; margin: 0; }
}

.review-card {
  .review-dish {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f0f0f0;
    
    .dish-image { width: 50px; height: 50px; border-radius: 6px; flex-shrink: 0; }
    .dish-info { flex: 1; .dish-name { font-size: 14px; color: #303133; font-weight: 500; margin-bottom: 4px; } }
    .review-time { font-size: 12px; color: #909399; }
  }
  
  .review-content {
    font-size: 14px;
    color: #606266;
    line-height: 1.6;
    margin-bottom: 12px;
  }
  
  .review-reply {
    background: linear-gradient(135deg, #FFF5F8 0%, #FFE4EC 100%);
    padding: 12px;
    border-radius: 8px;
    
    .reply-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 8px;
      
      .reply-label { font-size: 13px; color: #FF6B9D; font-weight: 500; }
      .reply-time { font-size: 12px; color: #909399; }
    }
    
    .reply-content { font-size: 14px; color: #606266; line-height: 1.6; }
  }
  
  .no-reply {
    font-size: 13px;
    color: #c0c4cc;
    text-align: center;
    padding: 8px;
  }
}

.image-placeholder {
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #FFF5F8;
  font-size: 24px;
  border-radius: 6px;
}
</style>
