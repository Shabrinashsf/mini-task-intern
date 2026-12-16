const rupiah = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0,
})

const number = new Intl.NumberFormat('id-ID')

const dateTime = new Intl.DateTimeFormat('id-ID', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
})

export function formatRupiah(value: number): string {
  return rupiah.format(value)
}

export function formatNumber(value: number): string {
  return number.format(value)
}

export function formatDateTime(value: string | null): string {
  return value ? dateTime.format(new Date(value)) : '-'
}
