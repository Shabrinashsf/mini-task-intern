export type SortField = 'name' | 'price' | 'stock' | 'created_at'

const SORT_KEYS: Record<SortField, [asc: string, desc: string]> = {
  name: ['name', 'name_desc'],
  price: ['price_asc', 'price_desc'],
  stock: ['stock_asc', 'stock_desc'],
  created_at: ['oldest', 'latest'],
}

export const DEFAULT_SORT = 'latest'

export function toSortKey(field: string | undefined, order: number | null | undefined): string {
  const keys = SORT_KEYS[field as SortField]
  if (!keys || !order) return DEFAULT_SORT
  return order > 0 ? keys[0] : keys[1]
}

export function fromSortKey(key: string): { field: SortField; order: 1 | -1 } {
  for (const [field, [asc, desc]] of Object.entries(SORT_KEYS) as [SortField, [string, string]][]) {
    if (key === asc) return { field, order: 1 }
    if (key === desc) return { field, order: -1 }
  }
  return { field: 'created_at', order: -1 }
}
