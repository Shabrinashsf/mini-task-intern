import axios from 'axios'
import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authApi } from '@/features/auth/api'
import type { LoginPayload, User } from '@/features/auth/types'

const TOKEN_KEY = 'kencana_admin_token'

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem(TOKEN_KEY))
  const user = ref<User | null>(null)
  const isAuthenticated = computed(() => token.value !== null)

  let pendingCheck: Promise<boolean> | null = null

  function setSession(newToken: string, newUser: User): void {
    token.value = newToken
    user.value = newUser
    localStorage.setItem(TOKEN_KEY, newToken)
  }

  function clearSession(): void {
    token.value = null
    user.value = null
    localStorage.removeItem(TOKEN_KEY)
  }

  async function login(payload: LoginPayload): Promise<void> {
    const response = await authApi.login(payload)
    setSession(response.token, response.user)
  }

  async function logout(): Promise<void> {
    await authApi.logout().catch(() => undefined)
    clearSession()
  }

  function ensureSession(): Promise<boolean> {
    if (!token.value) {
      return Promise.resolve(false)
    }

    if (user.value) {
      return Promise.resolve(true)
    }

    pendingCheck ??= authApi
      .me()
      .then((me) => {
        user.value = me
        return true
      })
      .catch((error: unknown) => {
        if (axios.isAxiosError(error) && error.response?.status === 401) {
          clearSession()
          return false
        }
        return true
      })
      .finally(() => {
        pendingCheck = null
      })

    return pendingCheck
  }

  return { token, user, isAuthenticated, login, logout, clearSession, ensureSession }
})
