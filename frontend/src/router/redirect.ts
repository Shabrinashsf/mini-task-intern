import type { LocationQueryValue } from 'vue-router'

export const ADMIN_HOME = '/admin'

export function safeRedirect(value: LocationQueryValue | LocationQueryValue[] | undefined): string {
  const target = Array.isArray(value) ? value[0] : value

  if (typeof target === 'string' && target.startsWith('/admin') && !target.startsWith('//')) {
    return target
  }

  return ADMIN_HOME
}
