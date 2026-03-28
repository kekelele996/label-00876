<template>
  <div class="page-container">
    <div class="card">
      <div class="card-title">预约管理</div>
      
      <!-- 搜索 -->
      <div class="search-form">
        <el-select v-model="searchParams.status" placeholder="状态" clearable style="width: 180px;">
          <el-option label="待确认" :value="0" />
          <el-option label="已确认" :value="1" />
          <el-option label="已完成" :value="2" />
          <el-option label="已取消" :value="3" />
        </el-select>
        <el-date-picker
          v-model="dateRange"
          type="daterange"
          range-separator="至"
          start-placeholder="开始日期"
          end-placeholder="结束日期"
          value-format="YYYY-MM-DD"
          style="width: 260px;"
        />
        <el-button type="primary" @click="loadData">
          <el-icon><Search /></el-icon>
          搜索
        </el-button>
        <el-button @click="resetSearch">重置</el-button>
      </div>
      
      <!-- 表格 -->
      <el-table :data="tableData" v-loading="loading" style="width: 100%;">
        <el-table-column label="用户" width="150">
          <template #default="{ row }">
            {{ row.nickname || row.username }}
          </template>
        </el-table-column>
        <el-table-column label="菜品" min-width="200">
          <template #default="{ row }">
            <div class="dish-info">
              <el-image
                v-if="row.dish_image"
                :src="getImageUrl(row.dish_image)"
                fit="cover"
                class="dish-image"
              />
              <div class="dish-detail">
                <div class="dish-name">{{ row.dish_name }}</div>
                <div class="dish-price">¥{{ row.dish_price }}</div>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="reserve_date" label="预约日期" width="120" />
        <el-table-column prop="remark" label="备注" min-width="150">
          <template #default="{ row }">
            {{ row.remark || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100">
          <template #default="{ row }">
            <el-tag :type="getStatusType(row.status)" size="small">
              {{ getStatusText(row.status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="创建时间" width="180" />
        <el-table-column label="操作" width="200" fixed="right">
          <template #default="{ row }">
            <div class="action-column">
              <template v-if="row.status === 0">
                <el-button type="success" link @click="updateStatus(row, 1)">确认</el-button>
                <el-button type="danger" link @click="updateStatus(row, 3)">取消</el-button>
              </template>
              <template v-else-if="row.status === 1">
                <el-button type="primary" link @click="updateStatus(row, 2)">完成</el-button>
                <el-button type="danger" link @click="updateStatus(row, 3)">取消</el-button>
              </template>
              <span v-else class="text-muted">-</span>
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
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { reservationApi } from '@/api'

const loading = ref(false)
const tableData = ref([])
const dateRange = ref([])

const searchParams = reactive({
  status: ''
})

const pagination = reactive({
  page: 1,
  pageSize: 10,
  total: 0
})

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `http://localhost:8080${path}`
}

const getStatusType = (status) => {
  const types = { 0: 'warning', 1: 'primary', 2: 'success', 3: 'info' }
  return types[status] || 'info'
}

const getStatusText = (status) => {
  const texts = { 0: '待确认', 1: '已确认', 2: '已完成', 3: '已取消' }
  return texts[status] || '未知'
}

const loadData = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.page,
      pageSize: pagination.pageSize,
      ...searchParams
    }
    if (dateRange.value && dateRange.value.length === 2) {
      params.start_date = dateRange.value[0]
      params.end_date = dateRange.value[1]
    }
    const res = await reservationApi.list(params)
    tableData.value = res.data.list
    pagination.total = res.data.total
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

const resetSearch = () => {
  searchParams.status = ''
  dateRange.value = []
  pagination.page = 1
  loadData()
}

const updateStatus = async (row, status) => {
  try {
    await reservationApi.updateStatus(row.id, status)
    ElMessage.success('状态更新成功')
    loadData()
  } catch (e) {
    console.error(e)
  }
}

onMounted(() => {
  loadData()
})
</script>

<style lang="scss" scoped>
.dish-info {
  display: flex;
  align-items: center;
  gap: 12px;
  
  .dish-image {
    width: 50px;
    height: 50px;
    border-radius: 6px;
  }
  
  .dish-detail {
    .dish-name {
      font-weight: 500;
      color: #303133;
    }
    
    .dish-price {
      font-size: 12px;
      color: #FF6B9D;
    }
  }
}

.text-muted {
  color: #909399;
}
</style>
