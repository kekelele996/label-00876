import { defineStore } from 'pinia'
import { cartApi } from '@/api'

export const useCartStore = defineStore('cart', {
  state: () => ({
    count: 0
  }),
  
  actions: {
    async fetchCount() {
      try {
        const res = await cartApi.count()
        this.count = res.data.count
      } catch (e) {
        this.count = 0
      }
    },
    
    setCount(count) {
      this.count = count
    }
  }
})
