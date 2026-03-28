import { createRouter, createWebHistory } from 'vue-router'
import { useUserStore } from '@/stores/user'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/Login.vue')
  },
  {
    path: '/',
    component: () => import('@/views/Layout.vue'),
    redirect: '/home',
    children: [
      { path: 'home', name: 'Home', component: () => import('@/views/Home.vue'), meta: { title: '首页' } },
      { path: 'cart', name: 'Cart', component: () => import('@/views/Cart.vue'), meta: { title: '购物车', auth: true } },
      { path: 'orders', name: 'Orders', component: () => import('@/views/Orders.vue'), meta: { title: '订单', auth: true } },
      { path: 'mine', name: 'Mine', component: () => import('@/views/Mine.vue'), meta: { title: '我的', auth: true } }
    ]
  },
  {
    path: '/dish/:id',
    name: 'DishDetail',
    component: () => import('@/views/DishDetail.vue')
  },
  {
    path: '/reservations',
    name: 'Reservations',
    component: () => import('@/views/Reservations.vue'),
    meta: { auth: true }
  },
  {
    path: '/checkout',
    name: 'Checkout',
    component: () => import('@/views/Checkout.vue'),
    meta: { auth: true }
  },
  {
    path: '/pay/:id',
    name: 'Pay',
    component: () => import('@/views/Pay.vue'),
    meta: { auth: true }
  },
  {
    path: '/my-reviews',
    name: 'MyReviews',
    component: () => import('@/views/MyReviews.vue'),
    meta: { auth: true }
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to, from, next) => {
  const userStore = useUserStore()
  if (to.meta.auth && !userStore.token) {
    return next('/login')
  }
  next()
})

export default router
