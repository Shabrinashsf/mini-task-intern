import { http } from '@/api/http'
import type { Resource } from '@/shared/types'
import type { LoginPayload, LoginResponse, User } from './types'

export const authApi = {
  async login(payload: LoginPayload): Promise<LoginResponse> {
    const { data } = await http.post<LoginResponse>('/auth/login', payload)
    return data
  },

  async me(): Promise<User> {
    const { data } = await http.get<Resource<User>>('/auth/me')
    return data.data
  },

  async logout(): Promise<void> {
    await http.post('/auth/logout')
  },
}
