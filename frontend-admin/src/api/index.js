import request from './request'

// 认证相关
export const authApi = {
  login: (data) => request.post('/auth/login', data),
  register: (data) => request.post('/auth/register', data),
  getInfo: () => request.get('/auth/info'),
  logout: () => request.post('/auth/logout'),
  changePassword: (data) => request.post('/auth/change-password', data)
}

// 安装相关
export const installApi = {
  check: () => request.get('/install/check'),
  install: (data) => request.post('/install', data)
}

// 仪表盘
export const dashboardApi = {
  getData: () => request.get('/admin/dashboard')
}

// 分类管理
export const categoryApi = {
  list: (params) => request.get('/admin/categories', { params }),
  all: () => request.get('/admin/categories/all'),
  create: (data) => request.post('/admin/categories', data),
  update: (id, data) => request.put(`/admin/categories/${id}`, data),
  delete: (id) => request.delete(`/admin/categories/${id}`)
}

// 菜品管理
export const dishApi = {
  list: (params) => request.get('/admin/dishes', { params }),
  create: (data) => request.post('/admin/dishes', data),
  update: (id, data) => request.put(`/admin/dishes/${id}`, data),
  delete: (id) => request.delete(`/admin/dishes/${id}`),
  setVisibility: (id, data) => request.put(`/admin/dishes/${id}/visibility`, data)
}

// 订单管理
export const orderApi = {
  list: (params) => request.get('/admin/orders', { params }),
  updateStatus: (id, status) => request.put(`/admin/orders/${id}/status`, { status })
}

// 预约管理
export const reservationApi = {
  list: (params) => request.get('/admin/reservations', { params }),
  updateStatus: (id, status) => request.put(`/admin/reservations/${id}/status`, { status })
}

// 评价管理
export const reviewApi = {
  list: (params) => request.get('/admin/reviews', { params }),
  reply: (id, content) => request.post(`/admin/reviews/${id}/reply`, { content })
}

// 用户管理
export const userApi = {
  list: (params) => request.get('/admin/users', { params }),
  create: (data) => request.post('/admin/users', data),
  update: (id, data) => request.put(`/admin/users/${id}`, data),
  updateStatus: (id, status) => request.put(`/admin/users/${id}/status`, { status }),
  delete: (id) => request.delete(`/admin/users/${id}`)
}

// 操作日志
export const logApi = {
  list: (params) => request.get('/admin/logs', { params })
}

// 文件上传
export const uploadApi = {
  image: (file) => {
    const formData = new FormData()
    formData.append('file', file)
    return request.post('/upload/image', formData)
  }
}
