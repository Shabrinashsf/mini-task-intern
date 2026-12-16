import { http } from '@/api/http'
import type { Category } from '@/features/categories/types'
import type { Product } from '@/features/products/types'
import type { Paginated, Resource } from '@/shared/types'

export interface CatalogQuery {
  search?: string
  category?: string
  sort?: string
  page?: number
}

export const catalogApi = {
  async categories(): Promise<Category[]> {
    const { data } = await http.get<Resource<Category[]>>('/catalog/categories')
    return data.data
  },

  async list(params: CatalogQuery): Promise<Paginated<Product>> {
    const { data } = await http.get<Paginated<Product>>('/catalog/products', { params })
    return data
  },

  async get(slug: string): Promise<Product> {
    const { data } = await http.get<Resource<Product>>(`/catalog/products/${encodeURIComponent(slug)}`)
    return data.data
  },

  async related(slug: string): Promise<Product[]> {
    const { data } = await http.get<Resource<Product[]>>(`/catalog/products/${encodeURIComponent(slug)}/related`)
    return data.data
  },
}
