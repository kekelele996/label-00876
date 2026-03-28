<template>
  <div class="install-container">
    <div class="install-card">
      <div class="install-header">
        <div class="logo">💕</div>
        <h1>女朋友点菜系统</h1>
        <p>系统安装配置</p>
      </div>
      
      <el-steps :active="step" align-center class="install-steps">
        <el-step title="数据库配置" />
        <el-step title="管理员设置" />
        <el-step title="完成安装" />
      </el-steps>
      
      <div class="install-content">
        <!-- 步骤1: 数据库配置 -->
        <el-form
          v-if="step === 0"
          ref="dbFormRef"
          :model="dbForm"
          :rules="dbRules"
          label-width="120px"
          class="install-form"
        >
          <el-form-item label="数据库主机" prop="db_host">
            <el-input v-model="dbForm.db_host" placeholder="本地:127.0.0.1 / Docker内:mysql" />
          </el-form-item>
          <el-form-item label="端口" prop="db_port">
            <el-input v-model="dbForm.db_port" placeholder="本地连Docker:3307 / Docker内:3306" />
          </el-form-item>
          <el-form-item label="数据库名" prop="db_database">
            <el-input v-model="dbForm.db_database" placeholder="gf_order_system" />
          </el-form-item>
          <el-form-item label="用户名" prop="db_username">
            <el-input v-model="dbForm.db_username" placeholder="root" />
          </el-form-item>
          <el-form-item label="密码" prop="db_password">
            <el-input v-model="dbForm.db_password" type="password" show-password placeholder="请输入数据库密码" />
          </el-form-item>
          
          <div class="form-actions">
            <el-button type="primary" @click="nextStep">下一步</el-button>
          </div>
        </el-form>
        
        <!-- 步骤2: 管理员设置 -->
        <el-form
          v-if="step === 1"
          ref="adminFormRef"
          :model="adminForm"
          :rules="adminRules"
          label-width="120px"
          class="install-form"
        >
          <el-form-item label="管理员用户名" prop="admin_username">
            <el-input v-model="adminForm.admin_username" placeholder="请输入管理员用户名" />
          </el-form-item>
          <el-form-item label="管理员密码" prop="admin_password">
            <el-input v-model="adminForm.admin_password" type="password" show-password placeholder="请输入管理员密码" />
          </el-form-item>
          <el-form-item label="确认密码" prop="confirm_password">
            <el-input v-model="adminForm.confirm_password" type="password" show-password placeholder="请再次输入密码" />
          </el-form-item>
          
          <div class="form-actions">
            <el-button @click="step = 0">上一步</el-button>
            <el-button type="primary" :loading="installing" @click="doInstall">开始安装</el-button>
          </div>
        </el-form>
        
        <!-- 步骤3: 完成 -->
        <div v-if="step === 2" class="install-complete">
          <el-result icon="success" title="安装成功!" sub-title="系统已成功安装，现在可以开始使用了">
            <template #extra>
              <el-button type="primary" @click="goLogin">进入登录页面</el-button>
            </template>
          </el-result>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { installApi } from '@/api'

const router = useRouter()
const step = ref(0)
const installing = ref(false)
const dbFormRef = ref()
const adminFormRef = ref()

const dbForm = reactive({
  db_host: '127.0.0.1',
  db_port: '3307',
  db_database: 'gf_order_system',
  db_username: 'root',
  db_password: 'root123456'
})

const adminForm = reactive({
  admin_username: 'admin',
  admin_password: 'admin123',
  confirm_password: 'admin123'
})

const dbRules = {
  db_host: [{ required: true, message: '请输入数据库主机', trigger: 'blur' }],
  db_port: [{ required: true, message: '请输入端口', trigger: 'blur' }],
  db_database: [{ required: true, message: '请输入数据库名', trigger: 'blur' }],
  db_username: [{ required: true, message: '请输入用户名', trigger: 'blur' }],
  db_password: [{ required: true, message: '请输入密码', trigger: 'blur' }]
}

const validateConfirmPassword = (rule, value, callback) => {
  if (value !== adminForm.admin_password) {
    callback(new Error('两次输入的密码不一致'))
  } else {
    callback()
  }
}

const adminRules = {
  admin_username: [
    { required: true, message: '请输入管理员用户名', trigger: 'blur' },
    { min: 3, max: 20, message: '长度在3到20个字符', trigger: 'blur' }
  ],
  admin_password: [
    { required: true, message: '请输入管理员密码', trigger: 'blur' },
    { min: 6, message: '密码长度至少6个字符', trigger: 'blur' }
  ],
  confirm_password: [
    { required: true, message: '请再次输入密码', trigger: 'blur' },
    { validator: validateConfirmPassword, trigger: 'blur' }
  ]
}

onMounted(async () => {
  try {
    const res = await installApi.check()
    if (res.data.installed) {
      router.push('/login')
    }
  } catch (e) {
    // 可能是数据库未连接
  }
})

const nextStep = async () => {
  if (!dbFormRef.value) return
  
  await dbFormRef.value.validate((valid) => {
    if (valid) {
      step.value = 1
    }
  })
}

const doInstall = async () => {
  if (!adminFormRef.value) return
  
  await adminFormRef.value.validate(async (valid) => {
    if (!valid) return
    
    installing.value = true
    try {
      await installApi.install({
        ...dbForm,
        ...adminForm
      })
      
      ElMessage.success('安装成功')
      step.value = 2
    } catch (e) {
      // 错误已在拦截器中处理
    } finally {
      installing.value = false
    }
  })
}

const goLogin = () => {
  router.push('/login')
}
</script>

<style lang="scss" scoped>
.install-container {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #FFF5F8 0%, #FFE4EC 100%);
  padding: 40px 20px;
}

.install-card {
  width: 600px;
  background: white;
  border-radius: 16px;
  box-shadow: 0 8px 32px rgba(255, 107, 157, 0.15);
  padding: 48px 40px;
}

.install-header {
  text-align: center;
  margin-bottom: 32px;
  
  .logo {
    font-size: 48px;
    margin-bottom: 16px;
  }
  
  h1 {
    font-size: 24px;
    color: #303133;
    margin: 0 0 8px;
  }
  
  p {
    font-size: 14px;
    color: #909399;
    margin: 0;
  }
}

.install-steps {
  margin-bottom: 40px;
}

.install-form {
  max-width: 400px;
  margin: 0 auto;
  
  .el-input {
    width: 100%;
  }
}

.form-actions {
  display: flex;
  justify-content: center;
  gap: 16px;
  margin-top: 32px;
}

.install-complete {
  text-align: center;
  padding: 20px 0;
}
</style>
