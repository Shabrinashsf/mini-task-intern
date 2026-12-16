export interface Category {
  id: number
  name: string
  slug: string
  description: string | null
  products_count?: number
  created_at: string | null
  updated_at: string | null
}

export interface CategoryPayload {
  name: string
  description: string | null
}
