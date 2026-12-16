import type { Category } from '@/features/categories/types'

export type ProductStatus = 'draft' | 'published' | 'archived'

export interface Product {
  id: number
  name: string
  slug: string
  description: string | null
  price: number
  stock: number
  status: ProductStatus
  status_label: string
  image_url: string | null
  category_id: number
  category?: Category
  created_at: string | null
  updated_at: string | null
}

export interface StatusOption {
  value: ProductStatus
  label: string
  severity: 'secondary' | 'success' | 'contrast'
  color: string
}

export const PRODUCT_STATUSES: StatusOption[] = [
  { value: 'draft', label: 'Draft', severity: 'secondary', color: '#94A3B8' },
  { value: 'published', label: 'Published', severity: 'success', color: '#16A34A' },
  { value: 'archived', label: 'Archived', severity: 'contrast', color: '#334155' },
]

export function statusOption(status: ProductStatus): StatusOption {
  return PRODUCT_STATUSES.find((option) => option.value === status) ?? PRODUCT_STATUSES[0]!
}
