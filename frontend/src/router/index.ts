import { createRouter, createWebHistory } from 'vue-router'
import { ADMIN_TITLE, PUBLIC_TITLE, buildTitle } from '@/composables/usePageTitle'
import { useAuthStore } from '@/stores/auth'
import { safeRedirect } from './redirect'

declare module 'vue-router' {
  interface RouteMeta {
    title?: string
    requiresAuth?: boolean
    guestOnly?: boolean
  }
}

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', redirect: { name: 'catalog' } },
    {
      path: '/catalog',
      component: () => import('@/layouts/PublicLayout.vue'),
      children: [
        {
          path: '',
          name: 'catalog',
          component: () => import('@/features/catalog/views/CatalogView.vue'),
          meta: { title: 'Katalog Produk' },
        },
        {
          path: ':slug',
          name: 'catalog-detail',
          component: () => import('@/features/catalog/views/ProductDetailView.vue'),
          meta: { title: 'Detail Produk' },
        },
      ],
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/features/auth/views/LoginView.vue'),
      meta: { title: 'Masuk Admin', guestOnly: true },
    },
    {
      path: '/admin',
      component: () => import('@/layouts/AdminLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          name: 'admin-dashboard',
          component: () => import('@/features/dashboard/views/DashboardView.vue'),
          meta: { title: 'Dashboard' },
        },
        {
          path: 'products',
          name: 'admin-products',
          component: () => import('@/features/products/views/ProductsView.vue'),
          meta: { title: 'Produk' },
        },
        {
          path: 'categories',
          name: 'admin-categories',
          component: () => import('@/features/categories/views/CategoriesView.vue'),
          meta: { title: 'Kategori' },
        },
      ],
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/shared/views/NotFoundView.vue'),
      meta: { title: 'Halaman Tidak Ditemukan' },
    },
  ],
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    if (to.path !== from.path) return { top: 0 }
    return false
  },
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (to.matched.some((record) => record.meta.requiresAuth)) {
    const hasSession = await auth.ensureSession()
    if (!hasSession) {
      return { name: 'login', query: { redirect: to.fullPath } }
    }
  }

  if (to.meta.guestOnly && auth.isAuthenticated && (await auth.ensureSession())) {
    return safeRedirect(to.query.redirect)
  }

  return true
})

router.afterEach((to) => {
  const isAdmin = to.matched.some((record) => record.meta.requiresAuth)
  document.title = buildTitle(to.meta.title, isAdmin ? ADMIN_TITLE : PUBLIC_TITLE)
})

export default router
