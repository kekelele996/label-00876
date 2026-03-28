<template>
  <div class="page-container">
    <div class="card">
      <div class="card-title">操作日志</div>
      
      <!-- 搜索 -->
      <div class="search-form">
        <el-input v-model="searchParams.username" placeholder="操作用户" clearable style="width: 180px;" />
        <el-select v-model="searchParams.module" placeholder="模块" clearable style="width: 180px;">
          <el-option label="认证" value="认证" />
          <el-option label="分类管理" value="分类管理" />
          <el-option label="菜品管理" value="菜品管理" />
          <el-option label="订单管理" value="订单管理" />
          <el-option label="预约管理" value="预约管理" />
          <el-option label="评价管理" value="评价管理" />
          <el-option label="用户管理" value="用户管理" />
        </el-select>
        <el-select v-model="searchParams.action" placeholder="操作类型" clearable style="width: 180px;">
          <el-option label="登录" value="登录" />
          <el-option label="退出" value="退出" />
          <el-option label="新增" value="新增" />
          <el-option label="更新" value="更新" />
          <el-option label="删除" value="删除" />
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
        <el-table-column prop="username" label="操作用户" width="120">
          <template #default="{ row }">
            {{ row.username || '系统' }}
          </template>
        </el-table-column>
        <el-table-column prop="module" label="模块" width="120">
          <template #default="{ row }">
            <el-tag size="small">{{ row.module }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="action" label="操作" width="100">
          <template #default="{ row }">
            <el-tag :type="getActionType(row.action)" size="small">{{ row.action }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="detail" label="详情" min-width="250">
          <template #default="{ row }">
            <span class="log-detail">{{ row.detail || '-' }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="ip" label="IP地址" width="140" />
        <el-table-column prop="created_at" label="操作时间" width="180" />
      </el-table>
      
      <!-- 分页 -->
      <div class="pagination-container">
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.pageSize"
          :total="pagination.total"
          :page-sizes="[10, 20, 50, 100]"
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
import { logApi } from '@/api'

const loading = ref(false)
const tableData = ref([])
const dateRange = ref([])

const searchParams = reactive({
  username: '',
  module: '',
  action: ''
})

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0
})

const getActionType = (action) => {
  const types = {
    '登录': 'success',
    '退出': 'info',
    '新增': 'primary',
    '更新': 'warning',
    '删除': 'danger'
  }
  return types[action] || ''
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
    const res = await logApi.list(params)
    tableData.value = res.data.list
    pagination.total = res.data.total
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

const resetSearch = () => {
  searchParams.username = ''
  searchParams.module = ''
  searchParams.action = ''
  dateRange.value = []
  pagination.page = 1
  loadData()
}

onMounted(() => {
  loadData()
})
</script>

<style lang="scss" scoped>
.log-detail {
  color: #606266;
}
</style>
