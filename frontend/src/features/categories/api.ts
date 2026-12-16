import { http } from '@/api/http'
import type { Resource } from '@/shared/types'
import type { Category, CategoryPayload } from './types'

export const categoriesApi = {
  async list(): Promise<Category[]> {
    const { data } = await http.get<Resource<Category[]>>('/admin/categories')
    return data.data
  },

  async create(payload: CategoryPayload): Promise<Category> {
    const { data } = await http.post<Resource<Category>>('/admin/categories', payload)
    return data.data
  },

  async update(id: number, payload: CategoryPayload): Promise<Category> {
    const { data } = await http.put<Resource<Category>>(`/admin/categories/${id}`, payload)
    return data.data
  },

  async remove(id: number): Promise<void> {
    await http.delete(`/admin/categories/${id}`)
  },
}
