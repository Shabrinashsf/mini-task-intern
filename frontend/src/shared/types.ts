export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export interface Paginated<T> {
  data: T[]
  meta: PaginationMeta
}

export interface Resource<T> {
  data: T
}

export interface ApiErrorBody {
  message?: string
  errors?: Record<string, string[]>
}

export type FieldErrors = Record<string, string>
