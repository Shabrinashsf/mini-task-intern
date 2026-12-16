import type { Category } from './types'

export interface CategoryOption {
  id: number
  label: string
  isChild: boolean
}

export function categoryPath(category: { name: string; parent?: { name: string } | null } | null | undefined): string {
  if (!category) return ''
  return category.parent ? `${category.parent.name} › ${category.name}` : category.name
}

export function toCategoryOptions(categories: Category[]): CategoryOption[] {
  const names = new Map(categories.map((category) => [category.id, category.name]))
  return categories.map((category) => ({
    id: category.id,
    isChild: category.parent_id !== null,
    label: category.parent_id !== null ? `${names.get(category.parent_id) ?? category.parent?.name ?? ''} › ${category.name}` : category.name,
  }))
}
