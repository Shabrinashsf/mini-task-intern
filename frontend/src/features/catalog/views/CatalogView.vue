<script setup lang="ts">
import Button from 'primevue/button'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Paginator, { type PageState } from 'primevue/paginator'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { parseApiError } from '@/composables/useApiError'
import { useDebouncedRef } from '@/composables/useDebounce'
import { useCategoryTree } from '../categoryTree'
import type { Product } from '@/features/products/types'
import EmptyState from '@/shared/components/EmptyState.vue'
import ErrorState from '@/shared/components/ErrorState.vue'
import type { PaginationMeta } from '@/shared/types'
import { catalogApi, type CatalogQuery } from '../api'
import ProductCard from '../components/ProductCard.vue'
import ProductCardSkeleton from '../components/ProductCardSkeleton.vue'

const SORT_OPTIONS = [
  { value: 'latest', label: 'Terbaru' },
  { value: 'price_asc', label: 'Harga terendah' },
  { value: 'price_desc', label: 'Harga tertinggi' },
  { value: 'name', label: 'Nama A-Z' },
]

const route = useRoute()
const router = useRouter()

function queryValue(key: string): string {
  const value = route.query[key]
  return typeof value === 'string' ? value : ''
}

const searchInput = ref(queryValue('search'))
const search = useDebouncedRef(searchInput, 400)
const category = ref(queryValue('category'))
const sort = ref(SORT_OPTIONS.some((option) => option.value === queryValue('sort')) ? queryValue('sort') : 'latest')
const page = ref(Math.max(1, Number.parseInt(queryValue('page'), 10) || 1))

const products = ref<Product[]>([])
const meta = ref<PaginationMeta | null>(null)
const { tree: categories, loading: categoriesLoading } = useCategoryTree()
const loading = ref(true)
const loadError = ref<string | null>(null)
const gridTop = ref<HTMLElement | null>(null)

const activeRoot = computed(() => categories.value.find((root) => root.slug === category.value || root.children?.some((child) => child.slug === category.value)) ?? null)
const activeCategory = computed(() => activeRoot.value?.slug === category.value ? activeRoot.value : (activeRoot.value?.children?.find((child) => child.slug === category.value) ?? null))
const totalPublished = computed(() => categories.value.reduce((sum, item) => sum + (item.products_count ?? 0), 0))
const hasFilters = computed(() => Boolean(search.value || category.value))

function currentQuery(): CatalogQuery {
  return {
    search: search.value.trim() || undefined,
    category: category.value || undefined,
    sort: sort.value !== 'latest' ? sort.value : undefined,
    page: page.value > 1 ? page.value : undefined,
  }
}

function syncUrl(): void {
  const query: Record<string, string> = {}
  for (const [key, value] of Object.entries(currentQuery())) {
    if (value !== undefined) query[key] = String(value)
  }
  router.replace({ query })
}

let requestId = 0

async function load(): Promise<void> {
  const id = ++requestId
  loading.value = true
  loadError.value = null
  try {
    const result = await catalogApi.list({ ...currentQuery(), page: page.value })
    if (id !== requestId) return
    if (result.data.length === 0 && page.value > 1 && result.meta.last_page < page.value) {
      page.value = result.meta.last_page
      return
    }
    products.value = result.data
    meta.value = result.meta
  } catch (error) {
    if (id === requestId) loadError.value = parseApiError(error).message
  } finally {
    if (id === requestId) loading.value = false
  }
}

watch([search, category, sort], () => {
  if (page.value !== 1) {
    page.value = 1
    return
  }
  syncUrl()
  load()
})

watch(page, () => {
  syncUrl()
  load()
  gridTop.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
})

function selectCategory(slug: string): void {
  category.value = slug
}

function onPage(event: PageState): void {
  page.value = event.page + 1
}

function resetFilters(): void {
  searchInput.value = ''
  search.value = ''
  category.value = ''
}

onMounted(load)
</script>

<template>
  <div>
    <section class="mx-auto max-w-7xl px-4 pt-6 sm:px-6">
      <div class="relative overflow-hidden rounded-3xl bg-brand px-6 py-10 text-white sm:px-10 sm:py-14">
        <div class="relative z-10 max-w-2xl">
          <p class="mb-2 text-sm font-semibold tracking-widest text-red-100 uppercase">Produk Kencana</p>
          <h1 class="text-3xl leading-tight font-extrabold text-white sm:text-5xl">Katalog Produk</h1>
          <p class="mt-3 text-red-50 sm:text-lg">
            Atap, rangka baja ringan, dan perlengkapan konstruksi berkualitas untuk rumah, gudang, hingga green house.
          </p>
        </div>
        <div class="absolute -top-16 -right-16 h-64 w-64 rounded-full bg-white/10" />
        <div class="absolute right-24 -bottom-20 h-48 w-48 rounded-full bg-white/10" />
      </div>
    </section>

    <section ref="gridTop" class="mx-auto max-w-7xl scroll-mt-20 px-4 pt-8 sm:px-6">
      <div class="flex flex-col gap-4">
        <div>
          <p class="mb-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">Kategori</p>
          <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" role="tablist" aria-label="Kategori">
            <template v-if="categoriesLoading">
              <Skeleton v-for="n in 5" :key="n" width="9rem" height="2.5rem" border-radius="9999px" />
            </template>
            <template v-else>
              <button
                type="button"
                role="tab"
                :aria-selected="!category"
                class="shrink-0 rounded-full border px-5 py-2 text-sm font-bold whitespace-nowrap transition-colors"
                :class="!category ? 'border-brand bg-brand text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-brand hover:text-brand'"
                @click="category = ''"
              >
                Semua Produk <span class="ml-1 opacity-70">{{ totalPublished }}</span>
              </button>
              <button
                v-for="item in categories"
                :key="item.id"
                type="button"
                role="tab"
                :aria-selected="activeRoot?.id === item.id"
                class="shrink-0 rounded-full border px-5 py-2 text-sm font-bold whitespace-nowrap transition-colors"
                :class="activeRoot?.id === item.id ? 'border-brand bg-brand text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-brand hover:text-brand'"
                @click="selectCategory(item.slug)"
              >
                {{ item.name }} <span class="ml-1 opacity-70">{{ item.products_count ?? 0 }}</span>
              </button>
            </template>
          </div>
        </div>

        <div
          v-if="activeRoot?.children?.length"
          class="flex flex-col gap-2 rounded-2xl bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:gap-4"
        >
          <p class="shrink-0 text-xs font-semibold tracking-wider text-slate-500 uppercase">Subkategori</p>
          <div class="-mx-4 flex gap-1 overflow-x-auto px-4 sm:mx-0 sm:px-0" role="tablist" :aria-label="`Subkategori ${activeRoot.name}`">
            <button
              type="button"
              role="tab"
              :aria-selected="category === activeRoot.slug"
              class="shrink-0 border-b-2 px-3 py-1.5 text-sm font-semibold whitespace-nowrap transition-colors"
              :class="category === activeRoot.slug ? 'border-brand text-brand' : 'border-transparent text-slate-600 hover:text-brand'"
              @click="selectCategory(activeRoot.slug)"
            >
              Semua <span class="ml-1 opacity-60">{{ activeRoot.products_count ?? 0 }}</span>
            </button>
            <button
              v-for="child in activeRoot.children"
              :key="child.id"
              type="button"
              role="tab"
              :aria-selected="category === child.slug"
              class="shrink-0 border-b-2 px-3 py-1.5 text-sm font-semibold whitespace-nowrap transition-colors"
              :class="[
                category === child.slug ? 'border-brand text-brand' : 'border-transparent hover:text-brand',
                child.products_count ? 'text-slate-600' : 'text-slate-400',
              ]"
              @click="selectCategory(child.slug)"
            >
              {{ child.name }} <span class="ml-1 opacity-60">{{ child.products_count ?? 0 }}</span>
            </button>
          </div>
        </div>

        <div class="flex gap-3 sm:max-w-xl">
          <IconField class="flex-1">
            <InputIcon class="pi pi-search" />
            <InputText
              v-model="searchInput"
              type="search"
              placeholder="Cari produk"
              aria-label="Cari produk"
              class="rounded-full!"
              fluid
            />
          </IconField>
          <Select
            v-model="sort"
            :options="SORT_OPTIONS"
            option-label="label"
            option-value="value"
            aria-label="Urutkan"
            class="w-44 shrink-0 rounded-full!"
          />
        </div>
      </div>

      <p class="mt-6 text-sm text-slate-500">
        <template v-if="loading && !meta">Memuat produk...</template>
        <template v-else-if="meta">
          Menampilkan <span class="font-semibold text-slate-900">{{ meta.total }}</span> produk
          <template v-if="activeCategory"> di kategori <span class="font-semibold text-slate-900">{{ activeCategory.name }}</span></template>
          <template v-if="search"> untuk "<span class="font-semibold text-slate-900">{{ search }}</span>"</template>
        </template>
      </p>

      <ErrorState v-if="loadError" class="mt-4" :message="loadError" @retry="load" />

      <div v-else-if="loading && !products.length" class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
        <ProductCardSkeleton v-for="n in 8" :key="n" />
      </div>

      <div v-else-if="!products.length" class="mt-4 rounded-2xl border border-dashed border-slate-300">
        <EmptyState
          icon="pi pi-search"
          :title="hasFilters ? 'Produk tidak ditemukan' : 'Belum ada produk'"
          :description="hasFilters ? 'Coba kata kunci lain atau pilih kategori yang berbeda.' : 'Produk yang dipublikasikan akan tampil di sini.'"
        >
          <Button v-if="hasFilters" label="Tampilkan semua produk" size="small" class="mt-2" @click="resetFilters" />
        </EmptyState>
      </div>

      <div
        v-else
        class="mt-4 grid grid-cols-2 gap-4 transition-opacity md:grid-cols-3 lg:grid-cols-4 lg:gap-6"
        :class="loading ? 'opacity-60' : ''"
        :aria-busy="loading"
      >
        <ProductCard v-for="product in products" :key="product.id" :product="product" />
      </div>

      <Paginator
        v-if="meta && meta.last_page > 1"
        class="mt-8"
        :rows="meta.per_page"
        :total-records="meta.total"
        :first="(meta.current_page - 1) * meta.per_page"
        template="PrevPageLink PageLinks NextPageLink"
        @page="onPage"
      />
    </section>
  </div>
</template>
