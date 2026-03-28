<template>
  <div class="page-container">
    <div class="card">
      <div class="card-title">订单管理</div>
      
      <!-- 搜索 -->
      <div class="search-form">
        <el-input v-model="searchParams.order_no" placeholder="订单号" clearable style="width: 200px;" />
        <el-select v-model="searchParams.order_status" placeholder="订单状态" clearable style="width: 180px;">
          <el-option label="待处理" :value="0" />
          <el-option label="已确认" :value="1" />
          <el-option label="已完成" :value="2" />
          <el-option label="已取消" :value="3" />
        </el-select>
        <el-select v-model="searchParams.payment_status" placeholder="支付状态" clearable style="width: 180px;">
          <el-option label="未支付" :value="0" />
          <el-option label="已支付" :value="1" />
        </el-select>
        <el-select v-model="searchParams.payment_type" placeholder="支付方式" clearable style="width: 180px;">
          <el-option label="亲亲支付" :value="1" />
          <el-option label="普通支付" :value="2" />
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
        <el-table-column prop="order_no" label="订单号" width="180" />
        <el-table-column label="用户" width="120">
          <template #default="{ row }">
            {{ row.nickname || row.username }}
          </template>
        </el-table-column>
        <el-table-column label="菜品" min-width="200">
          <template #default="{ row }">
            <div class="order-items">
              <span v-for="(item, index) in row.items" :key="index">
                {{ item.dish_name }} x{{ item.quantity }}
                <span v-if="index < row.items.length - 1">、</span>
              </span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="total_amount" label="金额" width="100">
          <template #default="{ row }">
            ¥{{ row.total_amount }}
          </template>
        </el-table-column>
        <el-table-column label="支付方式" width="120">
          <template #default="{ row }">
            <el-tag :type="row.payment_type === 1 ? 'danger' : 'info'" size="small">
              {{ row.payment_type === 1 ? '💕 亲亲支付' : '💰 普通支付' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="支付状态" width="100">
          <template #default="{ row }">
            <el-tag :type="row.payment_status === 1 ? 'success' : 'warning'" size="small">
              {{ row.payment_status === 1 ? '已支付' : '未支付' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="订单状态" width="100">
          <template #default="{ row }">
            <el-tag :type="getStatusType(row.order_status)" size="small">
              {{ getStatusText(row.order_status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="下单时间" width="180" />
        <el-table-column label="操作" width="180" fixed="right" align="center">
          <template #default="{ row }">
            <div class="action-buttons action-column">
              <el-button type="primary" link @click="showDetail(row)">详情</el-button>
              <el-dropdown v-if="row.payment_status === 1 && row.order_status < 2" trigger="click">
                <el-button type="warning" link>更新状态</el-button>
                <template #dropdown>
                  <el-dropdown-menu>
                    <el-dropdown-item v-if="row.order_status === 0" @click="updateStatus(row, 1)">确认订单</el-dropdown-item>
                    <el-dropdown-item v-if="row.order_status === 1" @click="updateStatus(row, 2)">完成订单</el-dropdown-item>
                    <el-dropdown-item @click="updateStatus(row, 3)">取消订单</el-dropdown-item>
                  </el-dropdown-menu>
                </template>
              </el-dropdown>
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
    
    <!-- 详情弹窗 -->
    <el-dialog v-model="detailVisible" title="订单详情" width="600px">
      <div v-if="currentOrder" class="order-detail">
        <div class="detail-section">
          <h4>基本信息</h4>
          <div class="detail-row">
            <span class="label">订单号：</span>
            <span>{{ currentOrder.order_no }}</span>
          </div>
          <div class="detail-row">
            <span class="label">用户：</span>
            <span>{{ currentOrder.nickname || currentOrder.username }}</span>
          </div>
          <div class="detail-row">
            <span class="label">下单时间：</span>
            <span>{{ currentOrder.created_at }}</span>
          </div>
          <div class="detail-row">
            <span class="label">备注：</span>
            <span>{{ currentOrder.remark || '无' }}</span>
          </div>
        </div>
        
        <div class="detail-section">
          <h4>菜品明细</h4>
          <el-table :data="currentOrder.items" size="small">
            <el-table-column prop="dish_name" label="菜品" />
            <el-table-column prop="dish_price" label="单价" width="100">
              <template #default="{ row }">¥{{ row.dish_price }}</template>
            </el-table-column>
            <el-table-column prop="quantity" label="数量" width="80" />
            <el-table-column prop="subtotal" label="小计" width="100">
              <template #default="{ row }">¥{{ row.subtotal }}</template>
            </el-table-column>
          </el-table>
        </div>
        
        <div class="detail-section">
          <h4>支付信息</h4>
          <div class="detail-row">
            <span class="label">支付方式：</span>
            <span>{{ currentOrder.payment_type === 1 ? '💕 亲亲支付' : '💰 普通支付' }}</span>
          </div>
          <div class="detail-row">
            <span class="label">支付状态：</span>
            <el-tag :type="currentOrder.payment_status === 1 ? 'success' : 'warning'" size="small">
              {{ currentOrder.payment_status === 1 ? '已支付' : '未支付' }}
            </el-tag>
          </div>
          <div class="detail-row" v-if="currentOrder.paid_at">
            <span class="label">支付时间：</span>
            <span>{{ currentOrder.paid_at }}</span>
          </div>
          <div class="detail-row total">
            <span class="label">订单总额：</span>
            <span class="amount">¥{{ currentOrder.total_amount }}</span>
          </div>
        </div>
      </div>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { ElMessage } from 'element-plus'
import { orderApi } from '@/api'

const loading = ref(false)
const tableData = ref([])
const detailVisible = ref(false)
const currentOrder = ref(null)
const dateRange = ref([])

const searchParams = reactive({
  order_no: '',
  order_status: '',
  payment_status: '',
  payment_type: ''
})

const pagination = reactive({
  page: 1,
  pageSize: 10,
  total: 0
})

const getStatusType = (status) => {
  const types = { 0: 'warning', 1: 'primary', 2: 'success', 3: 'info' }
  return types[status] || 'info'
}

const getStatusText = (status) => {
  const texts = { 0: '待处理', 1: '已确认', 2: '已完成', 3: '已取消' }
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
    const res = await orderApi.list(params)
    tableData.value = res.data.list
    pagination.total = res.data.total
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

const resetSearch = () => {
  searchParams.order_no = ''
  searchParams.order_status = ''
  searchParams.payment_status = ''
  searchParams.payment_type = ''
  dateRange.value = []
  pagination.page = 1
  loadData()
}

const showDetail = (row) => {
  currentOrder.value = row
  detailVisible.value = true
}

const updateStatus = async (row, status) => {
  try {
    await orderApi.updateStatus(row.id, status)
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
.action-buttons {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  height: 100%;
  min-height: 23px;
  margin-bottom: 0;
}

.order-items {
  font-size: 13px;
  color: #606266;
  line-height: 1.6;
}

.order-detail {
  .detail-section {
    margin-bottom: 24px;
    
    h4 {
      margin: 0 0 16px;
      padding-bottom: 8px;
      border-bottom: 1px solid #f0f0f0;
      color: #303133;
    }
  }
  
  .detail-row {
    display: flex;
    margin-bottom: 12px;
    
    .label {
      width: 100px;
      color: #909399;
    }
    
    &.total {
      margin-top: 16px;
      padding-top: 16px;
      border-top: 1px solid #f0f0f0;
      
      .amount {
        font-size: 20px;
        font-weight: 600;
        color: #FF6B9D;
      }
    }
  }
}
</style>
