import axios from 'axios'
import { ElMessage } from 'element-plus'
import { useUserStore } from '@/stores/user'
import router from '@/router'

const request = axios.create({
  baseURL: '/api',
  timeout: 30000,
  headers: { 'Content-Type': 'application/json', 'X-Platform': 'girlfriend' }
})

request.interceptors.request.use(config => {
  const userStore = useUserStore()
  if (userStore.token) {
    config.headers.Authorization = `Bearer ${userStore.token}`
  }
  return config
})

request.interceptors.response.use(
  response => {
    const res = response.data
    if (res.code !== 0) {
      ElMessage.error(res.message || '操作失败')
      if (res.code === 401) {
        const userStore = useUserStore()
        userStore.logout()
        router.push('/login')
      }
      return Promise.reject(new Error(res.message))
    }
    return res
  },
  error => {
    ElMessage.error('网络错误，请稍后重试')
    return Promise.reject(error)
  }
)

export const authApi = {
  login: (data) => request.post('/auth/login', data),
  register: (data) => request.post('/auth/register', data),
  getInfo: () => request.get('/auth/info')
}

export const categoryApi = {
  list: () => request.get('/categories')
}

export const dishApi = {
  list: (params) => request.get('/dishes', { params }),
  detail: (id) => request.get(`/dishes/${id}`),
  reviews: (id, params) => request.get(`/dishes/${id}/reviews`, { params })
}

export const cartApi = {
  list: () => request.get('/cart'),
  add: (data) => request.post('/cart', data),
  update: (id, quantity) => request.put(`/cart/${id}`, { quantity }),
  remove: (id) => request.delete(`/cart/${id}`),
  clear: () => request.delete('/cart'),
  count: () => request.get('/cart/count')
}

export const orderApi = {
  list: (params) => request.get('/orders', { params }),
  detail: (id) => request.get(`/orders/${id}`),
  create: (data) => request.post('/orders', data),
  pay: (id) => request.post(`/orders/${id}/pay`),
  cancel: (id) => request.post(`/orders/${id}/cancel`)
}

export const reservationApi = {
  list: (params) => request.get('/reservations', { params }),
  create: (data) => request.post('/reservations', data),
  cancel: (id) => request.post(`/reservations/${id}/cancel`)
}

export const reviewApi = {
  create: (data) => request.post('/reviews', data),
  myList: () => request.get('/reviews/my')
}
