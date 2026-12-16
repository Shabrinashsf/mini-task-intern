import { toValue, watchEffect, type MaybeRefOrGetter } from 'vue'

export const PUBLIC_TITLE = 'Katalog Kencana'
export const ADMIN_TITLE = 'Admin Kencana'

export function buildTitle(title: string | undefined, suffix: string): string {
  return title ? `${title} | ${suffix}` : suffix
}

export function usePageTitle(title: MaybeRefOrGetter<string | undefined>, suffix = PUBLIC_TITLE): void {
  watchEffect(() => {
    const value = toValue(title)
    if (value) {
      document.title = buildTitle(value, suffix)
    }
  })
}
