import type { Product } from '@/features/products/types'
import { formatRupiah } from '@/shared/format'

const DEFAULT_NUMBER = '6281234567890'

export function whatsappLink(product: Product, pageUrl: string): string {
  const number = (import.meta.env.VITE_WHATSAPP_NUMBER || DEFAULT_NUMBER).replace(/\D/g, '')
  const message = [
    'Halo KENCANA,',
    `saya tertarik dengan produk *${product.name}* (${formatRupiah(product.price)}).`,
    'Apakah produk ini tersedia?',
    pageUrl,
  ].join('\n')

  return `https://wa.me/${number}?text=${encodeURIComponent(message)}`
}
