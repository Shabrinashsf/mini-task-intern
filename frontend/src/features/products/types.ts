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
  pill: string
  color: string
}

export const PRODUCT_STATUSES: StatusOption[] = [
  { value: 'draft', label: 'Draft', pill: 'bg-amber-50 text-amber-700 ring-amber-200', color: '#F59E0B' },
  { value: 'published', label: 'Published', pill: 'bg-emerald-50 text-emerald-700 ring-emerald-200', color: '#10B981' },
  { value: 'archived', label: 'Archived', pill: 'bg-slate-100 text-slate-600 ring-slate-200', color: '#94A3B8' },
]

export function statusOption(status: ProductStatus): StatusOption {
  return PRODUCT_STATUSES.find((option) => option.value === status) ?? PRODUCT_STATUSES[0]!
}
