import { http } from '@/api/http'
import type { Paginated, Resource } from '@/shared/types'
import type { Product, ProductStatus } from './types'

export interface ProductQuery {
  search?: string
  category_id?: number
  status?: ProductStatus
  sort?: string
  page?: number
  per_page?: number
}

export interface BulkStatusResult {
  message: string
  updated: number
}

export const productsApi = {
  async list(params: ProductQuery): Promise<Paginated<Product>> {
    const { data } = await http.get<Paginated<Product>>('/admin/products', { params })
    return data
  },

  async create(payload: FormData): Promise<Product> {
    const { data } = await http.post<Resource<Product>>('/admin/products', payload)
    return data.data
  },

  async update(id: number, payload: FormData): Promise<Product> {
    payload.append('_method', 'PUT')
    const { data } = await http.post<Resource<Product>>(`/admin/products/${id}`, payload)
    return data.data
  },

  async updateStatus(id: number, status: ProductStatus): Promise<Product> {
    const { data } = await http.patch<Resource<Product>>(`/admin/products/${id}/status`, { status })
    return data.data
  },

  async bulkUpdateStatus(ids: number[], status: ProductStatus): Promise<BulkStatusResult> {
    const { data } = await http.patch<BulkStatusResult>('/admin/products/status', { ids, status })
    return data
  },

  async remove(id: number): Promise<void> {
    await http.delete(`/admin/products/${id}`)
  },
}
