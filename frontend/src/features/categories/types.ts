export interface CategoryRef {
  id: number
  name: string
  slug: string
}

export interface Category {
  id: number
  parent_id: number | null
  name: string
  slug: string
  description: string | null
  sort_order: number
  products_count?: number
  children_count?: number
  parent?: CategoryRef | null
  children?: Category[]
  created_at: string | null
  updated_at: string | null
}

export interface CategoryPayload {
  name: string
  description: string | null
  parent_id: number | null
}
