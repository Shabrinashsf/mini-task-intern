import axios, { type AxiosError } from 'axios'
import type { Router } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

export const http = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api',
  headers: { Accept: 'application/json' },
  timeout: 15000,
})

export function setupHttpInterceptors(router: Router): void {
  http.interceptors.request.use((config) => {
    const auth = useAuthStore()

    if (auth.token) {
      config.headers.Authorization = `Bearer ${auth.token}`
    }

    return config
  })

  http.interceptors.response.use(
    (response) => response,
    (error: AxiosError) => {
      const auth = useAuthStore()
      const isLoginRequest = error.config?.url?.includes('/auth/login') ?? false

      if (error.response?.status === 401 && auth.token && !isLoginRequest) {
        auth.clearSession()

        const current = router.currentRoute.value
        if (current.matched.some((record) => record.meta.requiresAuth)) {
          router.replace({ name: 'login', query: { redirect: current.fullPath, expired: '1' } })
        }
      }

      return Promise.reject(error)
    },
  )
}
