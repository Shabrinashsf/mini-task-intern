export interface StockBadge {
  label: string
  classes: string
}

export const LOW_STOCK_THRESHOLD = 5

export function stockBadge(stock: number): StockBadge {
  if (stock <= 0) return { label: 'Stok habis', classes: 'bg-red-100 text-red-700' }
  if (stock <= LOW_STOCK_THRESHOLD) return { label: `Sisa ${stock}`, classes: 'bg-amber-100 text-amber-700' }
  return { label: 'Stok tersedia', classes: 'bg-green-100 text-green-700' }
}
