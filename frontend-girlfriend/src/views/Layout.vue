<template>
  <div class="layout">
    <header class="top-header">
      <div class="header-title">💕 浪漫餐厅</div>
    </header>
    <router-view />
    
    <nav class="bottom-nav">
      <router-link to="/home" class="nav-item" :class="{ active: $route.path === '/home' }">
        <el-icon><HomeFilled /></el-icon>
        <span>首页</span>
      </router-link>
      <router-link to="/cart" class="nav-item" :class="{ active: $route.path === '/cart' }">
        <el-badge :value="cartStore.count" :hidden="cartStore.count === 0" :max="99">
          <el-icon><ShoppingCart /></el-icon>
        </el-badge>
        <span>购物车</span>
      </router-link>
      <router-link to="/orders" class="nav-item" :class="{ active: $route.path === '/orders' }">
        <el-icon><List /></el-icon>
        <span>订单</span>
      </router-link>
      <router-link to="/mine" class="nav-item" :class="{ active: $route.path === '/mine' }">
        <el-icon><User /></el-icon>
        <span>我的</span>
      </router-link>
    </nav>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { useUserStore } from '@/stores/user'
import { useCartStore } from '@/stores/cart'

const userStore = useUserStore()
const cartStore = useCartStore()

onMounted(async () => {
  if (userStore.token) {
    try {
      await userStore.getInfo()
      await cartStore.fetchCount()
    } catch (e) {}
  }
})
</script>

<style lang="scss" scoped>
.layout {
  min-height: 100vh;
  padding-top: 50px;
  padding-bottom: 60px;
}
</style>
