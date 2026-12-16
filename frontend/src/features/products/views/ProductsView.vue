<script setup lang="ts">
import Button from 'primevue/button'
import Column from 'primevue/column'
import DataTable, { type DataTablePageEvent, type DataTableSortEvent } from 'primevue/datatable'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter, type LocationQuery } from 'vue-router'
import { parseApiError, useApiError } from '@/composables/useApiError'
import { useDebouncedRef } from '@/composables/useDebounce'
import { categoriesApi } from '@/features/categories/api'
import { categoryPath, toCategoryOptions } from '@/features/categories/options'
import type { Category } from '@/features/categories/types'
import EmptyState from '@/shared/components/EmptyState.vue'
import ErrorState from '@/shared/components/ErrorState.vue'
import ProductImage from '@/shared/components/ProductImage.vue'
import { formatDateTime, formatNumber, formatRupiah } from '@/shared/format'
import type { PaginationMeta } from '@/shared/types'
import { productsApi, type ProductQuery } from '../api'
import ProductFormDialog from '../components/ProductFormDialog.vue'
import ProductStatusTag from '../components/ProductStatusTag.vue'
import { DEFAULT_SORT, fromSortKey, toSortKey } from '../sorting'
import { PRODUCT_STATUSES, statusOption, type Product, type ProductStatus } from '../types'

const PER_PAGE_OPTIONS = [10, 20, 50]

const route = useRoute()
const router = useRouter()
const confirm = useConfirm()
const toast = useToast()
const { handleError } = useApiError()

function queryString(query: LocationQuery, key: string): string {
  const value = query[key]
  return typeof value === 'string' ? value : ''
}

function queryNumber(query: LocationQuery, key: string, fallback: number): number {
  const value = Number(queryString(query, key))
  return Number.isInteger(value) && value > 0 ? value : fallback
}

const searchInput = ref(queryString(route.query, 'search'))
const search = useDebouncedRef(searchInput, 400)
const categoryId = ref<number | null>(queryNumber(route.query, 'category_id', 0) || null)
const status = ref<ProductStatus | null>(
  PRODUCT_STATUSES.some((option) => option.value === route.query.status) ? (route.query.status as ProductStatus) : null,
)
const sort = ref(queryString(route.query, 'sort') || DEFAULT_SORT)
const page = ref(queryNumber(route.query, 'page', 1))
const perPage = ref(PER_PAGE_OPTIONS.includes(queryNumber(route.query, 'per_page', 10)) ? queryNumber(route.query, 'per_page', 10) : 10)

const products = ref<Product[]>([])
const meta = ref<PaginationMeta | null>(null)
const categories = ref<Category[]>([])
const categoryOptions = computed(() => toCategoryOptions(categories.value))
const loading = ref(true)
const loadError = ref<string | null>(null)
const selected = ref<Product[]>([])
const statusUpdating = ref<number | null>(null)
const bulkUpdating = ref(false)
const dialogVisible = ref(false)
const editing = ref<Product | null>(null)

const sortState = computed(() => fromSortKey(sort.value))
const hasFilters = computed(() => Boolean(search.value || categoryId.value || status.value))
const statusOptions = PRODUCT_STATUSES.map(({ value, label }) => ({ value, label }))

function currentQuery(): ProductQuery {
  return {
    search: search.value.trim() || undefined,
    category_id: categoryId.value ?? undefined,
    status: status.value ?? undefined,
    sort: sort.value !== DEFAULT_SORT ? sort.value : undefined,
    page: page.value > 1 ? page.value : undefined,
    per_page: perPage.value !== 10 ? perPage.value : undefined,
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
    const result = await productsApi.list({ ...currentQuery(), page: page.value, per_page: perPage.value })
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

watch([search, categoryId, status, perPage], () => {
  selected.value = []
  if (page.value !== 1) {
    page.value = 1
    return
  }
  syncUrl()
  load()
})

watch([page, sort], () => {
  selected.value = []
  syncUrl()
  load()
})

function onPage(event: DataTablePageEvent): void {
  if (event.rows !== perPage.value) {
    perPage.value = event.rows
    return
  }
  page.value = event.page + 1
}

function onSort(event: DataTableSortEvent): void {
  sort.value = toSortKey(typeof event.sortField === 'string' ? event.sortField : undefined, event.sortOrder)
}

function resetFilters(): void {
  searchInput.value = ''
  search.value = ''
  categoryId.value = null
  status.value = null
}

function openCreate(): void {
  editing.value = null
  dialogVisible.value = true
}

function openEdit(product: Product): void {
  editing.value = product
  dialogVisible.value = true
}

async function changeStatus(product: Product, next: ProductStatus): Promise<void> {
  if (next === product.status) return
  statusUpdating.value = product.id
  try {
    const updated = await productsApi.updateStatus(product.id, next)
    products.value = products.value.map((item) => (item.id === updated.id ? updated : item))
    toast.add({
      severity: 'success',
      summary: 'Status diperbarui',
      detail: `${updated.name} sekarang ${updated.status_label}.`,
      life: 3000,
    })
    if (status.value && status.value !== next) load()
  } catch (error) {
    handleError(error)
  } finally {
    statusUpdating.value = null
  }
}

function confirmBulk(next: ProductStatus): void {
  const option = statusOption(next)
  const count = selected.value.length
  confirm.require({
    header: `Ubah ${count} produk?`,
    message: `Status ${count} produk terpilih akan diubah menjadi ${option.label}.`,
    icon: 'pi pi-sync',
    acceptProps: { label: `Ubah ke ${option.label}` },
    rejectProps: { label: 'Batal', severity: 'secondary', text: true },
    accept: () => bulkChange(next),
  })
}

async function bulkChange(next: ProductStatus): Promise<void> {
  bulkUpdating.value = true
  try {
    const result = await productsApi.bulkUpdateStatus(
      selected.value.map((product) => product.id),
      next,
    )
    toast.add({ severity: 'success', summary: 'Status massal diperbarui', detail: result.message, life: 3500 })
    selected.value = []
    await load()
  } catch (error) {
    handleError(error)
  } finally {
    bulkUpdating.value = false
  }
}

function confirmDelete(product: Product): void {
  confirm.require({
    header: 'Hapus produk?',
    message: `"${product.name}" dan gambarnya akan dihapus permanen.`,
    icon: 'pi pi-exclamation-triangle',
    acceptProps: { label: 'Hapus', severity: 'danger' },
    rejectProps: { label: 'Batal', severity: 'secondary', text: true },
    accept: () => remove(product),
  })
}

async function remove(product: Product): Promise<void> {
  try {
    await productsApi.remove(product.id)
    toast.add({ severity: 'success', summary: 'Produk dihapus', detail: product.name, life: 3000 })
    selected.value = selected.value.filter((item) => item.id !== product.id)
    if (products.value.length === 1 && page.value > 1) {
      page.value -= 1
    } else {
      await load()
    }
  } catch (error) {
    handleError(error)
  }
}

async function loadCategories(): Promise<void> {
  try {
    categories.value = await categoriesApi.list()
  } catch (error) {
    handleError(error)
  }
}

onMounted(() => {
  loadCategories()
  load()
  if (route.query.create === '1') {
    openCreate()
    syncUrl()
  }
})
</script>

<template>
  <div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold">Daftar Produk</h2>
        <p class="text-sm text-slate-500">Kelola data produk dan atur status publikasinya di katalog.</p>
      </div>
      <Button label="Tambah Produk" icon="pi pi-plus" @click="openCreate" />
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
      <div class="mb-4 grid gap-3 md:grid-cols-[1fr_14rem_12rem_auto]">
        <IconField>
          <InputIcon class="pi pi-search" />
          <InputText v-model="searchInput" placeholder="Cari nama produk" aria-label="Cari nama produk" fluid />
        </IconField>
        <Select
          v-model="categoryId"
          :options="categoryOptions"
          option-label="label"
          option-value="id"
          placeholder="Semua kategori"
          aria-label="Filter kategori"
          show-clear
          fluid
        />
        <Select
          v-model="status"
          :options="statusOptions"
          option-label="label"
          option-value="value"
          placeholder="Semua status"
          aria-label="Filter status"
          show-clear
          fluid
        />
        <Button
          v-if="hasFilters"
          label="Reset"
          icon="pi pi-filter-slash"
          severity="secondary"
          text
          @click="resetFilters"
        />
      </div>

      <div
        v-if="selected.length"
        class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-100 bg-red-50 px-4 py-3"
      >
        <span class="text-sm font-semibold text-slate-800">{{ selected.length }} produk dipilih</span>
        <div class="flex flex-wrap gap-2">
          <Button
            v-for="option in PRODUCT_STATUSES"
            :key="option.value"
            :label="option.label"
            size="small"
            :severity="option.value === 'published' ? undefined : 'secondary'"
            :outlined="option.value !== 'published'"
            :loading="bulkUpdating"
            @click="confirmBulk(option.value)"
          />
          <Button label="Batal pilih" size="small" severity="secondary" text @click="selected = []" />
        </div>
      </div>

      <ErrorState v-if="loadError" :message="loadError" @retry="load" />

      <div v-else-if="loading && !meta" class="flex flex-col gap-3">
        <Skeleton v-for="n in 6" :key="n" height="3.5rem" />
      </div>

      <DataTable
        v-else
        v-model:selection="selected"
        :value="products"
        data-key="id"
        lazy
        paginator
        :loading="loading"
        :rows="perPage"
        :first="(page - 1) * perPage"
        :total-records="meta?.total ?? 0"
        :rows-per-page-options="PER_PAGE_OPTIONS"
        :sort-field="sortState.field"
        :sort-order="sortState.order"
        paginator-template="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown CurrentPageReport"
        current-page-report-template="{first}-{last} dari {totalRecords}"
        size="small"
        class="text-sm"
        @page="onPage"
        @sort="onSort"
      >
        <template #empty>
          <EmptyState
            v-if="hasFilters"
            icon="pi pi-search"
            title="Tidak ada produk yang cocok"
            description="Coba ubah kata kunci atau filter yang dipilih."
          >
            <Button label="Reset filter" icon="pi pi-filter-slash" size="small" text class="mt-2" @click="resetFilters" />
          </EmptyState>
          <EmptyState v-else title="Belum ada produk" description="Tambahkan produk pertama untuk mengisi katalog.">
            <Button label="Tambah Produk" icon="pi pi-plus" size="small" class="mt-2" @click="openCreate" />
          </EmptyState>
        </template>

        <Column selection-mode="multiple" header-style="width: 3rem" />
        <Column field="name" header="Produk" sortable>
          <template #body="{ data }">
            <div class="flex items-center gap-3">
              <div class="h-12 w-12 shrink-0 overflow-hidden rounded-lg border border-slate-200">
                <ProductImage :src="data.image_url" :alt="data.name" icon-size="text-base" />
              </div>
              <div class="min-w-0">
                <p class="truncate font-semibold text-slate-900">{{ data.name }}</p>
                <p class="truncate text-xs text-slate-500">{{ categoryPath(data.category) }}</p>
              </div>
            </div>
          </template>
        </Column>
        <Column field="price" header="Harga" sortable>
          <template #body="{ data }">
            <span class="font-semibold whitespace-nowrap">{{ formatRupiah(data.price) }}</span>
          </template>
        </Column>
        <Column field="stock" header="Stok" sortable>
          <template #body="{ data }">
            <span v-if="data.stock === 0" class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-bold text-red-700">Habis</span>
            <span v-else :class="data.stock <= 5 ? 'font-semibold text-amber-600' : ''">{{ formatNumber(data.stock) }}</span>
          </template>
        </Column>
        <Column header="Status" class="w-48">
          <template #body="{ data }">
            <Select
              :model-value="data.status"
              :options="statusOptions"
              option-label="label"
              option-value="value"
              size="small"
              :loading="statusUpdating === data.id"
              :disabled="statusUpdating === data.id"
              :aria-label="`Status ${data.name}`"
              class="w-40 border-transparent! bg-transparent! shadow-none! hover:border-slate-200! [&_.p-select-label]:overflow-visible!"
              @update:model-value="(value: ProductStatus) => changeStatus(data, value)"
            >
              <template #value="{ value }">
                <ProductStatusTag :status="value" />
              </template>
              <template #option="{ option }">
                <ProductStatusTag :status="option.value" />
              </template>
            </Select>
          </template>
        </Column>
        <Column field="created_at" header="Ditambahkan" sortable class="hidden xl:table-cell">
          <template #body="{ data }">
            <span class="whitespace-nowrap text-slate-500">{{ formatDateTime(data.created_at) }}</span>
          </template>
        </Column>
        <Column header="Aksi" class="w-32">
          <template #body="{ data }">
            <div class="flex justify-end gap-1">
              <RouterLink
                v-if="data.status === 'published'"
                v-slot="{ href }"
                :to="{ name: 'catalog-detail', params: { slug: data.slug } }"
                custom
              >
                <a :href="href" target="_blank" rel="noopener">
                  <Button
                    v-tooltip.top="'Lihat di katalog'"
                    icon="pi pi-external-link"
                    text
                    rounded
                    severity="secondary"
                    aria-label="Lihat di katalog"
                  />
                </a>
              </RouterLink>
              <Button
                v-tooltip.top="'Ubah'"
                icon="pi pi-pencil"
                text
                rounded
                severity="secondary"
                aria-label="Ubah produk"
                @click="openEdit(data)"
              />
              <Button
                v-tooltip.top="'Hapus'"
                icon="pi pi-trash"
                text
                rounded
                severity="secondary"
                class="hover:text-red-600!"
                aria-label="Hapus produk"
                @click="confirmDelete(data)"
              />
            </div>
          </template>
        </Column>
      </DataTable>
    </section>

    <ProductFormDialog v-model:visible="dialogVisible" :product="editing" :categories="categories" @saved="load" />
  </div>
</template>
