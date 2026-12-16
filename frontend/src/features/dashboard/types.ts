import type { Product, ProductStatus } from '@/features/products/types'

export interface CategoryBreakdown {
  id: number
  name: string
  slug: string
  total: number
  published: number
}

export interface DashboardSummary {
  total_products: number
  total_categories: number
  total_subcategories: number
  out_of_stock_count: number
  low_stock_count: number
  published_inventory_value: number
  products_by_category: CategoryBreakdown[]
  products_by_status: Record<ProductStatus, number>
  latest_products: Product[]
  low_stock_products: Product[]
  low_stock_threshold: number
}
