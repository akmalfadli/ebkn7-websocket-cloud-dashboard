import { createRouter, createWebHistory } from 'vue-router'

const routes = [
  {
    path: '/',
    name: 'Dashboard',
    component: () => import('@/views/Dashboard.vue')
  },
  {
    path: '/devices',
    name: 'Devices',
    component: () => import('@/views/Devices.vue')
  },
  {
    path: '/devices/:session',
    name: 'DeviceDetail',
    component: () => import('@/views/DeviceDetail.vue'),
    props: true
  },
  {
    path: '/users/:session',
    name: 'UserManagement',
    component: () => import('@/views/UserManagement.vue'),
    props: true
  },
  {
    path: '/events',
    name: 'Events',
    component: () => import('@/views/Events.vue')
  },
  {
    path: '/timelogs/:session',
    name: 'TimeLogs',
    component: () => import('@/views/TimeLogs.vue'),
    props: true
  },
  {
    path: '/webhooks',
    name: 'Webhooks',
    component: () => import('@/views/Webhooks.vue')
  },
  {
    path: '/settings',
    name: 'Settings',
    component: () => import('@/views/Settings.vue')
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

export default router
