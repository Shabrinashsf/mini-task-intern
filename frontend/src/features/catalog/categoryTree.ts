import { ref } from 'vue'
import type { Category } from '@/features/categories/types'
import { catalogApi } from './api'

const tree = ref<Category[]>([])
const loaded = ref(false)
const loading = ref(false)
let pending: Promise<void> | null = null

async function load(): Promise<void> {
  if (loaded.value) return
  if (pending) return pending
  loading.value = true
  pending = catalogApi
    .categories()
    .then((data) => {
      tree.value = data
      loaded.value = true
    })
    .catch(() => {
      tree.value = []
    })
    .finally(() => {
      loading.value = false
      pending = null
    })
  return pending
}

export function useCategoryTree() {
  load()
  return { tree, loading, reload: () => { loaded.value = false; return load() } }
}
