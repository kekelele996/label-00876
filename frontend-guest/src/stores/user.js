import { defineStore } from 'pinia'
import { authApi } from '@/api'

export const useUserStore = defineStore('user', {
  state: () => ({
    token: localStorage.getItem('guest_token') || '',
    user: null
  }),
  
  getters: {
    isLoggedIn: (state) => !!state.token
  },
  
  actions: {
    async login(username, password) {
      const res = await authApi.login({ username, password })
      this.token = res.data.token
      this.user = res.data.user
      localStorage.setItem('guest_token', res.data.token)
      return res
    },
    
    async register(data) {
      const res = await authApi.register({ ...data, user_type: 2 })
      this.token = res.data.token
      this.user = res.data.user
      localStorage.setItem('guest_token', res.data.token)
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
      localStorage.removeItem('guest_token')
    }
  }
})
