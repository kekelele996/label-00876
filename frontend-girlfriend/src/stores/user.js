import { defineStore } from 'pinia'
import { authApi } from '@/api'

export const useUserStore = defineStore('user', {
  state: () => ({
    token: localStorage.getItem('gf_token') || '',
    user: null
  }),
  
  getters: {
    isLoggedIn: (state) => !!state.token,
    isGirlfriend: (state) => state.user?.user_type === 1
  },
  
  actions: {
    async login(username, password) {
      const res = await authApi.login({ username, password })
      this.token = res.data.token
      this.user = res.data.user
      localStorage.setItem('gf_token', res.data.token)
      return res
    },
    
    async register(data) {
      const res = await authApi.register({ ...data, user_type: 1 })
      this.token = res.data.token
      this.user = res.data.user
      localStorage.setItem('gf_token', res.data.token)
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
      localStorage.removeItem('gf_token')
    }
  }
})
