import type { Product, ProductStatus } from '@/features/products/types'

export interface DashboardSummary {
  total_products: number
  total_categories: number
  products_by_status: Record<ProductStatus, number>
  latest_products: Product[]
  low_stock_products: Product[]
  low_stock_threshold: number
}
