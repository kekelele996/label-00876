<template>
  <div class="page-container">
    <div class="card">
      <div class="card-title">菜品管理</div>
      
      <!-- 搜索和操作 -->
      <div class="search-form">
        <el-input v-model="searchParams.keyword" placeholder="搜索菜品名称" clearable style="width: 200px;" @keyup.enter="loadData" />
        <el-select v-model="searchParams.category_id" placeholder="选择分类" clearable style="width: 200px;">
          <el-option v-for="cat in categories" :key="cat.id" :label="cat.name" :value="cat.id" />
        </el-select>
        <el-select v-model="searchParams.status" placeholder="状态" clearable style="width: 180px;">
          <el-option label="上架" :value="1" />
          <el-option label="下架" :value="0" />
        </el-select>
        <el-button type="primary" @click="loadData">
          <el-icon><Search /></el-icon>
          搜索
        </el-button>
        <el-button @click="resetSearch">重置</el-button>
        <el-button type="primary" @click="openDialog()">
          <el-icon><Plus /></el-icon>
          新增菜品
        </el-button>
      </div>
      
      <!-- 表格 -->
      <el-table :data="tableData" v-loading="loading" style="width: 100%;">
        <el-table-column label="图片" width="100">
          <template #default="{ row }">
            <el-image
              v-if="row.image"
              :src="getImageUrl(row.image)"
              :preview-src-list="[getImageUrl(row.image)]"
              fit="cover"
              class="image-preview"
            />
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column prop="name" label="菜品名称" min-width="150" />
        <el-table-column prop="category_name" label="分类" width="120" />
        <el-table-column prop="price" label="价格" width="100">
          <template #default="{ row }">
            ¥{{ row.price }}
          </template>
        </el-table-column>
        <el-table-column prop="stock" label="库存" width="80" />
        <el-table-column prop="sales" label="销量" width="80" />
        <el-table-column label="可见性" width="180">
          <template #default="{ row }">
            <div class="visibility-tags">
              <el-tag :type="row.girlfriend_visible === 1 ? 'danger' : 'info'" size="small">
                💕 {{ row.girlfriend_visible === 1 ? '显示' : '隐藏' }}
              </el-tag>
              <el-tag :type="row.guest_visible === 1 ? 'success' : 'info'" size="small">
                👤 {{ row.guest_visible === 1 ? '显示' : '隐藏' }}
              </el-tag>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="status" label="状态" width="100">
          <template #default="{ row }">
            <el-tag :type="row.status === 1 ? 'success' : 'info'">
              {{ row.status === 1 ? '上架' : '下架' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="200" fixed="right">
          <template #default="{ row }">
            <div class="action-column">
              <el-button type="primary" link @click="openDialog(row)">编辑</el-button>
              <el-button type="warning" link @click="openVisibilityDialog(row)">可见性</el-button>
              <el-button type="danger" link @click="handleDelete(row)">删除</el-button>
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
      :title="isEdit ? '编辑菜品' : '新增菜品'"
      width="600px"
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="100px" class="dialog-form">
        <el-form-item label="菜品名称" prop="name">
          <el-input v-model="form.name" placeholder="请输入菜品名称" />
        </el-form-item>
        <el-form-item label="所属分类" prop="category_id">
          <el-select v-model="form.category_id" placeholder="请选择分类" style="width: 100%;">
            <el-option v-for="cat in categories" :key="cat.id" :label="cat.name" :value="cat.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="价格" prop="price">
          <el-input-number v-model="form.price" :min="0" :precision="2" style="width: 100%;" />
        </el-form-item>
        <el-form-item label="库存" prop="stock">
          <el-input-number v-model="form.stock" :min="0" style="width: 100%;" />
        </el-form-item>
        <el-form-item label="描述" prop="description">
          <el-input v-model="form.description" type="textarea" :rows="3" placeholder="请输入菜品描述" />
        </el-form-item>
        <el-form-item label="图片" prop="image">
          <el-upload
            class="image-uploader"
            :show-file-list="false"
            :http-request="handleUpload"
            accept="image/*"
          >
            <el-image v-if="form.image" :src="getImageUrl(form.image)" fit="cover" class="uploaded-image" />
            <el-icon v-else class="upload-icon"><Plus /></el-icon>
          </el-upload>
        </el-form-item>
        <el-form-item label="女朋友端" prop="girlfriend_visible">
          <el-switch v-model="form.girlfriend_visible" :active-value="1" :inactive-value="0" active-text="显示" inactive-text="隐藏" />
        </el-form-item>
        <el-form-item label="访客端" prop="guest_visible">
          <el-switch v-model="form.guest_visible" :active-value="1" :inactive-value="0" active-text="显示" inactive-text="隐藏" />
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">上架</el-radio>
            <el-radio :value="0">下架</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="handleSubmit">确定</el-button>
      </template>
    </el-dialog>
    
    <!-- 可见性设置弹窗 -->
    <el-dialog v-model="visibilityDialogVisible" title="设置可见性" width="400px">
      <div class="visibility-settings">
        <div class="visibility-item">
          <span class="label">💕 女朋友端</span>
          <el-switch
            v-model="visibilityForm.girlfriend_visible"
            :active-value="1"
            :inactive-value="0"
            @change="(val) => handleVisibilityChange(1, val)"
          />
        </div>
        <div class="visibility-item">
          <span class="label">👤 访客端</span>
          <el-switch
            v-model="visibilityForm.guest_visible"
            :active-value="1"
            :inactive-value="0"
            @change="(val) => handleVisibilityChange(2, val)"
          />
        </div>
      </div>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { dishApi, categoryApi, uploadApi } from '@/api'

const loading = ref(false)
const submitting = ref(false)
const dialogVisible = ref(false)
const visibilityDialogVisible = ref(false)
const isEdit = ref(false)
const formRef = ref()
const tableData = ref([])
const categories = ref([])
const currentDish = ref(null)

const searchParams = reactive({
  keyword: '',
  category_id: '',
  status: ''
})

const pagination = reactive({
  page: 1,
  pageSize: 10,
  total: 0
})

const form = reactive({
  id: null,
  name: '',
  category_id: '',
  price: 0,
  stock: 999,
  description: '',
  image: '',
  girlfriend_visible: 1,
  guest_visible: 1,
  status: 1
})

const visibilityForm = reactive({
  girlfriend_visible: 1,
  guest_visible: 1
})

const rules = {
  name: [{ required: true, message: '请输入菜品名称', trigger: 'blur' }],
  category_id: [{ required: true, message: '请选择分类', trigger: 'change' }],
  price: [{ required: true, message: '请输入价格', trigger: 'blur' }]
}

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `http://localhost:8080${path}`
}

const loadCategories = async () => {
  try {
    const res = await categoryApi.all()
    categories.value = res.data
  } catch (e) {
    console.error(e)
  }
}

const loadData = async () => {
  loading.value = true
  try {
    const res = await dishApi.list({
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
  searchParams.category_id = ''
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
        name: row.name,
        category_id: row.category_id,
        price: parseFloat(row.price),
        stock: row.stock,
        description: row.description,
        image: row.image,
        girlfriend_visible: row.girlfriend_visible ?? 1,
        guest_visible: row.guest_visible ?? 1,
        status: row.status
      })
    }, 0)
  }
  dialogVisible.value = true
}

const resetForm = () => {
  form.id = null
  form.name = ''
  form.category_id = ''
  form.price = 0
  form.stock = 999
  form.description = ''
  form.image = ''
  form.girlfriend_visible = 1
  form.guest_visible = 1
  form.status = 1
  formRef.value?.resetFields()
}

// 上传限制（与后端保持一致）
const MAX_FILE_SIZE = 5 * 1024 * 1024 // 5MB
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp']

const handleUpload = async ({ file }) => {
  // 检查文件类型
  if (!ALLOWED_TYPES.includes(file.type)) {
    ElMessage.error('不支持的文件类型，仅支持 JPG、PNG、GIF、WEBP 格式')
    return
  }
  
  // 检查文件大小
  if (file.size > MAX_FILE_SIZE) {
    ElMessage.error('文件大小不能超过 5MB')
    return
  }
  
  try {
    const res = await uploadApi.image(file)
    form.image = res.data.url
    ElMessage.success('上传成功')
  } catch (e) {
    console.error(e)
  }
}

const handleSubmit = async () => {
  if (!formRef.value) return
  
  await formRef.value.validate(async (valid) => {
    if (!valid) return
    
    submitting.value = true
    try {
      if (isEdit.value) {
        await dishApi.update(form.id, form)
        ElMessage.success('更新成功')
      } else {
        await dishApi.create(form)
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

const handleDelete = (row) => {
  ElMessageBox.confirm(`确定要删除菜品"${row.name}"吗？`, '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(async () => {
    try {
      await dishApi.delete(row.id)
      ElMessage.success('删除成功')
      loadData()
    } catch (e) {
      console.error(e)
    }
  }).catch(() => {})
}

const openVisibilityDialog = (row) => {
  currentDish.value = row
  visibilityForm.girlfriend_visible = row.girlfriend_visible ?? 1
  visibilityForm.guest_visible = row.guest_visible ?? 1
  visibilityDialogVisible.value = true
}

const handleVisibilityChange = async (platform, isVisible) => {
  try {
    await dishApi.setVisibility(currentDish.value.id, { platform, is_visible: isVisible })
    ElMessage.success('设置成功')
    loadData()
  } catch (e) {
    console.error(e)
  }
}

onMounted(() => {
  loadCategories()
  loadData()
})
</script>

<style lang="scss" scoped>
.visibility-tags {
  display: flex;
  gap: 4px;
}

.image-uploader {
  :deep(.el-upload) {
    width: 100px;
    height: 100px;
    border: 1px dashed #d9d9d9;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    
    &:hover {
      border-color: #FF6B9D;
    }
  }
  
  .upload-icon {
    font-size: 28px;
    color: #909399;
  }
  
  .uploaded-image {
    width: 100px;
    height: 100px;
    border-radius: 8px;
  }
}

.visibility-settings {
  .visibility-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 0;
    border-bottom: 1px solid #f0f0f0;
    
    &:last-child {
      border-bottom: none;
    }
    
    .label {
      font-size: 16px;
    }
  }
}
</style>
