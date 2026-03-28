import { createRouter, createWebHistory } from 'vue-router'
import { useUserStore } from '@/stores/user'

const routes = [
  { path: '/login', name: 'Login', component: () => import('@/views/Login.vue') },
  {
    path: '/',
    component: () => import('@/views/Layout.vue'),
    redirect: '/home',
    children: [
      { path: 'home', name: 'Home', component: () => import('@/views/Home.vue') },
      { path: 'cart', name: 'Cart', component: () => import('@/views/Cart.vue'), meta: { auth: true } },
      { path: 'orders', name: 'Orders', component: () => import('@/views/Orders.vue'), meta: { auth: true } },
      { path: 'mine', name: 'Mine', component: () => import('@/views/Mine.vue'), meta: { auth: true } }
    ]
  },
  { path: '/dish/:id', name: 'DishDetail', component: () => import('@/views/DishDetail.vue') },
  { path: '/checkout', name: 'Checkout', component: () => import('@/views/Checkout.vue'), meta: { auth: true } },
  { path: '/pay/:id', name: 'Pay', component: () => import('@/views/Pay.vue'), meta: { auth: true } },
  { path: '/my-reviews', name: 'MyReviews', component: () => import('@/views/MyReviews.vue'), meta: { auth: true } }
]

const router = createRouter({ history: createWebHistory(), routes })

router.beforeEach((to, from, next) => {
  const userStore = useUserStore()
  if (to.meta.auth && !userStore.token) return next('/login')
  next()
})

export default router
