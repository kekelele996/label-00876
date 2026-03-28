<template>
  <div class="page-container">
    <div class="card">
      <div class="card-title">用户管理</div>
      
      <!-- 搜索和操作 -->
      <div class="search-form">
        <el-input v-model="searchParams.keyword" placeholder="搜索用户名/昵称" clearable style="width: 200px;" @keyup.enter="loadData" />
        <el-select v-model="searchParams.user_type" placeholder="用户类型" clearable style="width: 180px;">
          <el-option label="女朋友" :value="1" />
          <el-option label="访客" :value="2" />
          <el-option label="管理员" :value="3" />
        </el-select>
        <el-select v-model="searchParams.status" placeholder="状态" clearable style="width: 180px;">
          <el-option label="启用" :value="1" />
          <el-option label="禁用" :value="0" />
        </el-select>
        <el-button type="primary" @click="loadData">
          <el-icon><Search /></el-icon>
          搜索
        </el-button>
        <el-button @click="resetSearch">重置</el-button>
        <el-button type="primary" @click="openDialog()">
          <el-icon><Plus /></el-icon>
          新增用户
        </el-button>
      </div>
      
      <!-- 表格 -->
      <el-table :data="tableData" v-loading="loading" style="width: 100%;">
        <el-table-column label="用户" min-width="180">
          <template #default="{ row }">
            <div class="user-info">
              <el-avatar :size="40" class="user-avatar">
                {{ (row.nickname || row.username).charAt(0) }}
              </el-avatar>
              <div class="user-detail">
                <div class="username">{{ row.username }}</div>
                <div class="nickname">{{ row.nickname || '-' }}</div>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="phone" label="手机号" width="130">
          <template #default="{ row }">
            {{ row.phone || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="用户类型" width="120">
          <template #default="{ row }">
            <el-tag :type="getUserTypeTag(row.user_type)" size="small">
              {{ getUserTypeText(row.user_type) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100">
          <template #default="{ row }">
            <el-switch
              v-model="row.status"
              :active-value="1"
              :inactive-value="0"
              :disabled="row.user_type === 3"
              @change="(val) => handleStatusChange(row, val)"
            />
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="注册时间" width="180" />
        <el-table-column label="操作" width="150" fixed="right">
          <template #default="{ row }">
            <div class="action-column">
              <el-button type="primary" link @click="openDialog(row)">编辑</el-button>
              <el-button
                v-if="row.user_type !== 3"
                type="danger"
                link
                @click="handleDelete(row)"
              >删除</el-button>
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
    
    <!-- 新增/编辑弹窗 -->
    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑用户' : '新增用户'"
      width="500px"
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="100px" class="dialog-form">
        <el-form-item label="用户名" prop="username">
          <el-input v-model="form.username" :disabled="isEdit" placeholder="请输入用户名" />
        </el-form-item>
        <el-form-item label="密码" :prop="isEdit ? '' : 'password'">
          <el-input v-model="form.password" type="password" show-password :placeholder="isEdit ? '留空则不修改密码' : '请输入密码'" />
        </el-form-item>
        <el-form-item label="昵称" prop="nickname">
          <el-input v-model="form.nickname" placeholder="请输入昵称" />
        </el-form-item>
        <el-form-item label="手机号" prop="phone">
          <el-input v-model="form.phone" placeholder="请输入手机号" />
        </el-form-item>
        <el-form-item label="用户类型" prop="user_type">
          <el-select v-model="form.user_type" placeholder="请选择用户类型" style="width: 100%;">
            <el-option label="💕 女朋友" :value="1" />
            <el-option label="👤 访客" :value="2" />
            <el-option label="👑 管理员" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">启用</el-radio>
            <el-radio :value="0">禁用</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="handleSubmit">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { userApi } from '@/api'

const loading = ref(false)
const submitting = ref(false)
const dialogVisible = ref(false)
const isEdit = ref(false)
const formRef = ref()
const tableData = ref([])

const searchParams = reactive({
  keyword: '',
  user_type: '',
  status: ''
})

const pagination = reactive({
  page: 1,
  pageSize: 10,
  total: 0
})

const form = reactive({
  id: null,
  username: '',
  password: '',
  nickname: '',
  phone: '',
  user_type: 2,
  status: 1
})

const validatePhone = (rule, value, callback) => {
  if (!value) {
    callback()
  } else if (!/^1[3-9]\d{9}$/.test(value)) {
    callback(new Error('请输入正确的手机号格式'))
  } else {
    callback()
  }
}

const rules = {
  username: [
    { required: true, message: '请输入用户名', trigger: 'blur' },
    { min: 3, max: 20, message: '长度在3到20个字符', trigger: 'blur' }
  ],
  password: [
    { required: true, message: '请输入密码', trigger: 'blur' },
    { min: 6, message: '密码长度至少6个字符', trigger: 'blur' }
  ],
  phone: [
    { validator: validatePhone, trigger: 'blur' }
  ],
  user_type: [{ required: true, message: '请选择用户类型', trigger: 'change' }]
}

const getUserTypeTag = (type) => {
  const tags = { 1: 'danger', 2: '', 3: 'warning' }
  return tags[type] || ''
}

const getUserTypeText = (type) => {
  const texts = { 1: '💕 女朋友', 2: '👤 访客', 3: '👑 管理员' }
  return texts[type] || '未知'
}

const loadData = async () => {
  loading.value = true
  try {
    const res = await userApi.list({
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
  searchParams.keyword = ''
  searchParams.user_type = ''
  searchParams.status = ''
  pagination.page = 1
  loadData()
}

const openDialog = (row = null) => {
  // 先重置表单和验证状态
  resetForm()
  
  isEdit.value = !!row
  if (row) {
    // 使用setTimeout确保表单重置后再赋值
    setTimeout(() => {
      Object.assign(form, {
        id: row.id,
        username: row.username,
        password: '',
        nickname: row.nickname,
        phone: row.phone,
        user_type: row.user_type,
        status: row.status
      })
    }, 0)
  }
  dialogVisible.value = true
}

const resetForm = () => {
  form.id = null
  form.username = ''
  form.password = ''
  form.nickname = ''
  form.phone = ''
  form.user_type = 2
  form.status = 1
  formRef.value?.resetFields()
}

const handleSubmit = async () => {
  if (!formRef.value) return
  
  await formRef.value.validate(async (valid) => {
    if (!valid) return
    
    submitting.value = true
    try {
      const data = { ...form }
      if (isEdit.value && !data.password) {
        delete data.password
      }
      
      if (isEdit.value) {
        await userApi.update(form.id, data)
        ElMessage.success('更新成功')
      } else {
        await userApi.create(data)
        ElMessage.success('创建成功')
      }
      dialogVisible.value = false
      loadData()
    } catch (e) {
      console.error(e)
    } finally {
      submitting.value = false
    }
  })
}

const handleStatusChange = async (row, status) => {
  try {
    await userApi.updateStatus(row.id, status)
    ElMessage.success('状态更新成功')
  } catch (e) {
    row.status = status === 1 ? 0 : 1
    console.error(e)
  }
}

const handleDelete = (row) => {
  ElMessageBox.confirm(`确定要删除用户"${row.username}"吗？`, '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(async () => {
    try {
      await userApi.delete(row.id)
      ElMessage.success('删除成功')
      loadData()
    } catch (e) {
      console.error(e)
    }
  }).catch(() => {})
}

onMounted(() => {
  loadData()
})
</script>

<style lang="scss" scoped>
.user-info {
  display: flex;
  align-items: center;
  gap: 12px;
  
  .user-avatar {
    background: linear-gradient(135deg, #FF6B9D 0%, #FF4081 100%);
    color: white;
  }
  
  .user-detail {
    .username {
      font-weight: 500;
      color: #303133;
    }
    
    .nickname {
      font-size: 12px;
      color: #909399;
    }
  }
}
</style>
