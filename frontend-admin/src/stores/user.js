import { defineStore } from 'pinia'
import { authApi } from '@/api'

export const useUserStore = defineStore('user', {
  state: () => ({
    token: localStorage.getItem('admin_token') || '',
    user: null
  }),
  
  getters: {
    isLoggedIn: (state) => !!state.token,
    isAdmin: (state) => state.user?.user_type === 3
  },
  
  actions: {
    async login(username, password) {
      const res = await authApi.login({ username, password })
      this.token = res.data.token
      this.user = res.data.user
      localStorage.setItem('admin_token', res.data.token)
      return res
    },
    
    async getInfo() {
      const res = await authApi.getInfo()
      this.user = res.data
      return res
    },
    
    logout() {
      this.token = ''
      this.user = null
      localStorage.removeItem('admin_token')
    }
  }
})
