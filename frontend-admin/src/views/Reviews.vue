<template>
  <div class="page-container">
    <div class="card">
      <div class="card-title">评价管理</div>
      
      <!-- 搜索 -->
      <div class="search-form">
        <el-select v-model="searchParams.rating" placeholder="评分" clearable style="width: 180px;">
          <el-option label="5星" :value="5" />
          <el-option label="4星" :value="4" />
          <el-option label="3星" :value="3" />
          <el-option label="2星" :value="2" />
          <el-option label="1星" :value="1" />
        </el-select>
        <el-select v-model="searchParams.has_reply" placeholder="回复状态" clearable style="width: 180px;">
          <el-option label="已回复" :value="1" />
          <el-option label="未回复" :value="0" />
        </el-select>
        <el-button type="primary" @click="loadData">
          <el-icon><Search /></el-icon>
          搜索
        </el-button>
        <el-button @click="resetSearch">重置</el-button>
      </div>
      
      <!-- 表格 -->
      <el-table :data="tableData" v-loading="loading" style="width: 100%;">
        <el-table-column prop="nickname" label="用户" width="120">
          <template #default="{ row }">
            <span>{{ row.nickname || '用户' }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="dish_name" label="菜品" width="150" />
        <el-table-column label="评分" width="150">
          <template #default="{ row }">
            <el-rate v-model="row.rating" disabled />
          </template>
        </el-table-column>
        <el-table-column prop="content" label="评价内容" min-width="200">
          <template #default="{ row }">
            <div class="review-content">{{ row.content || '用户未填写评价内容' }}</div>
          </template>
        </el-table-column>
        <el-table-column label="回复状态" width="100">
          <template #default="{ row }">
            <el-tag :type="row.reply ? 'success' : 'info'" size="small">
              {{ row.reply ? '已回复' : '未回复' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="评价时间" width="180" />
        <el-table-column label="操作" width="120" fixed="right">
          <template #default="{ row }">
            <div class="action-column">
              <el-button type="primary" link @click="openReplyDialog(row)">
                {{ row.reply ? '查看/编辑' : '回复' }}
              </el-button>
            </div>
          </template>
        </el-table-column>
      </el-table>
      
      <!-- 分页 -->
      <div class="pagination-container">
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.pageSize"
          :total="pagination.total"
          :page-sizes="[10, 20, 50]"
          layout="total, sizes, prev, pager, next, jumper"
          @size-change="loadData"
          @current-change="loadData"
        />
      </div>
    </div>
    
    <!-- 回复弹窗 -->
    <el-dialog v-model="replyDialogVisible" title="回复评价" width="500px">
      <div v-if="currentReview" class="review-detail">
        <div class="review-header">
          <el-avatar :size="40" class="user-avatar">
            {{ (currentReview.nickname || 'U').charAt(0) }}
          </el-avatar>
          <div class="review-info">
            <div class="user-name">{{ currentReview.nickname || '用户' }}</div>
            <div class="review-meta">
              <el-rate v-model="currentReview.rating" disabled size="small" />
              <span class="time">{{ currentReview.created_at }}</span>
            </div>
          </div>
        </div>
        <div class="review-body">
          <p class="dish-name">菜品：{{ currentReview.dish_name }}</p>
          <p class="content">{{ currentReview.content || '用户未填写评价内容' }}</p>
        </div>
        <div class="reply-form">
          <el-input
            v-model="replyContent"
            type="textarea"
            :rows="4"
            placeholder="请输入回复内容"
          />
        </div>
      </div>
      <template #footer>
        <el-button @click="replyDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="submitReply">提交回复</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { reviewApi } from '@/api'

const loading = ref(false)
const submitting = ref(false)
const tableData = ref([])
const replyDialogVisible = ref(false)
const currentReview = ref(null)
const replyContent = ref('')

const searchParams = reactive({
  rating: '',
  has_reply: ''
})

const pagination = reactive({
  page: 1,
  pageSize: 10,
  total: 0
})

const loadData = async () => {
  loading.value = true
  try {
    const res = await reviewApi.list({
      page: pagination.page,
      pageSize: pagination.pageSize,
      ...searchParams
    })
    tableData.value = res.data.list
    pagination.total = res.data.total
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

const resetSearch = () => {
  searchParams.rating = ''
  searchParams.has_reply = ''
  pagination.page = 1
  loadData()
}

const openReplyDialog = (row) => {
  currentReview.value = row
  replyContent.value = row.reply?.content || ''
  replyDialogVisible.value = true
}

const submitReply = async () => {
  if (!replyContent.value.trim()) {
    ElMessage.warning('请输入回复内容')
    return
  }
  
  submitting.value = true
  try {
    await reviewApi.reply(currentReview.value.id, replyContent.value)
    ElMessage.success('回复成功')
    replyDialogVisible.value = false
    loadData()
  } catch (e) {
    console.error(e)
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  loadData()
})
</script>

<style lang="scss" scoped>
.review-content {
  color: #606266;
  line-height: 1.6;
  max-width: 300px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.review-detail {
  .review-header {
    display: flex;
    gap: 12px;
    margin-bottom: 16px;
    
    .user-avatar {
      background: linear-gradient(135deg, #FF6B9D 0%, #FF4081 100%);
      color: white;
    }
    
    .review-info {
      .user-name {
        font-weight: 500;
        color: #303133;
      }
      
      .review-meta {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-top: 4px;
        
        .time {
          font-size: 12px;
          color: #909399;
        }
      }
    }
  }
  
  .review-body {
    background: #f9f9f9;
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 16px;
    
    .dish-name {
      font-size: 13px;
      color: #909399;
      margin: 0 0 8px;
    }
    
    .content {
      margin: 0;
      color: #303133;
      line-height: 1.6;
    }
  }
  
  .reply-form {
    margin-top: 16px;
  }
}
</style>
