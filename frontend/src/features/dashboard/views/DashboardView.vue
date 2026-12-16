<script setup lang="ts">
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import { computed, onMounted, ref } from 'vue'
import { parseApiError } from '@/composables/useApiError'
import { categoryPath } from '@/features/categories/options'
import ProductStatusTag from '@/features/products/components/ProductStatusTag.vue'
import EmptyState from '@/shared/components/EmptyState.vue'
import ErrorState from '@/shared/components/ErrorState.vue'
import { formatDateTime, formatNumber, formatRupiah } from '@/shared/format'
import { useAuthStore } from '@/stores/auth'
import { dashboardApi } from '../api'
import StatusChart from '../components/StatusChart.vue'
import type { DashboardSummary } from '../types'

const auth = useAuthStore()
const summary = ref<DashboardSummary | null>(null)
const loading = ref(true)
const error = ref<string | null>(null)

const today = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date())

const greeting = computed(() => {
  const hour = new Date().getHours()
  if (hour < 11) return 'Selamat pagi'
  if (hour < 15) return 'Selamat siang'
  if (hour < 19) return 'Selamat sore'
  return 'Selamat malam'
})

const publishedRate = computed(() => {
  if (!summary.value?.total_products) return 0
  return Math.round((summary.value.products_by_status.published / summary.value.total_products) * 100)
})

const attentionCount = computed(() => (summary.value ? summary.value.out_of_stock_count + summary.value.low_stock_count : 0))

const statusLine = computed(() => {
  if (!summary.value) return ''
  const base = `${summary.value.products_by_status.published} dari ${summary.value.total_products} produk sedang tayang di katalog`
  return attentionCount.value ? `${base}, dan ${attentionCount.value} produk perlu dicek stoknya.` : `${base}, dan semua stok aman.`
})

const maxCategoryTotal = computed(() => Math.max(1, ...(summary.value?.products_by_category.map((item) => item.total) ?? [0])))

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    summary.value = await dashboardApi.summary()
  } catch (err) {
    error.value = parseApiError(err).message
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="flex flex-col gap-6">
    <section class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white px-6 py-7 sm:px-8">
      <div class="relative z-10 flex flex-wrap items-end justify-between gap-6">
        <div>
          <p class="text-sm text-slate-500 capitalize">{{ today }}</p>
          <h2 class="mt-1 text-2xl font-extrabold sm:text-3xl">
            {{ greeting }}, {{ auth.user?.name ?? 'Admin' }}
          </h2>
          <p class="mt-2 max-w-xl text-sm text-slate-500">
            <template v-if="summary">{{ statusLine }}</template>
            <template v-else>Pantau kondisi katalog dan status publikasi produk.</template>
          </p>
        </div>
        <div class="flex flex-wrap gap-2">
          <RouterLink :to="{ name: 'admin-products', query: { create: '1' } }">
            <Button label="Tambah Produk" icon="pi pi-plus" />
          </RouterLink>
          <RouterLink :to="{ name: 'admin-categories' }">
            <Button label="Kelola Kategori" icon="pi pi-tags" severity="secondary" outlined />
          </RouterLink>
          <RouterLink :to="{ name: 'catalog' }" target="_blank">
            <Button label="Lihat Katalog" icon="pi pi-external-link" severity="secondary" text />
          </RouterLink>
        </div>
      </div>
      <div class="absolute inset-y-0 left-0 w-1 bg-brand" />
    </section>

    <ErrorState v-if="error" :message="error" @retry="load" />

    <template v-else>
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <template v-if="loading">
          <Skeleton v-for="n in 4" :key="n" height="8.5rem" border-radius="1rem" />
        </template>
        <template v-else-if="summary">
          <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
              <p class="text-sm font-semibold text-slate-500">Total Produk</p>
              <span class="flex h-9 w-9 items-center justify-center rounded-full bg-red-50 text-brand"><i class="pi pi-box" /></span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900">{{ formatNumber(summary.total_products) }}</p>
            <p class="text-xs text-slate-500">
              {{ summary.total_categories }} kategori · {{ summary.total_subcategories }} subkategori
            </p>
          </div>

          <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
              <p class="text-sm font-semibold text-slate-500">Tayang di Katalog</p>
              <span class="flex h-9 w-9 items-center justify-center rounded-full bg-green-50 text-green-600"><i class="pi pi-globe" /></span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900">
              {{ formatNumber(summary.products_by_status.published) }}
              <span class="text-base font-semibold text-slate-400">{{ publishedRate }}%</span>
            </p>
            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
              <div class="h-full rounded-full bg-emerald-500" :style="{ width: `${publishedRate}%` }" />
            </div>
          </div>

          <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
              <p class="text-sm font-semibold text-slate-500">Nilai Stok Tayang</p>
              <span class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-50 text-blue-600"><i class="pi pi-wallet" /></span>
            </div>
            <p class="text-2xl font-extrabold text-slate-900">{{ formatRupiah(summary.published_inventory_value) }}</p>
            <p class="text-xs text-slate-500">Harga × stok produk Published</p>
          </div>

          <div
            class="flex flex-col gap-3 rounded-2xl border p-5"
            :class="attentionCount ? 'border-amber-200 bg-amber-50/60' : 'border-slate-200 bg-white'"
          >
            <div class="flex items-center justify-between">
              <p class="text-sm font-semibold text-slate-500">Perlu Perhatian</p>
              <span class="flex h-9 w-9 items-center justify-center rounded-full bg-amber-100 text-amber-600"><i class="pi pi-exclamation-triangle" /></span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900">{{ formatNumber(attentionCount) }}</p>
            <p class="text-xs text-slate-600">
              <span class="font-semibold text-red-600">{{ summary.out_of_stock_count }} habis</span> ·
              <span class="font-semibold text-amber-700">{{ summary.low_stock_count }} menipis</span>
            </p>
          </div>
        </template>
      </div>

      <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
          <h3 class="font-bold">Status Publikasi</h3>
          <p class="mb-5 text-sm text-slate-500">Hanya Published yang tampil di katalog.</p>
          <Skeleton v-if="loading" height="11rem" />
          <StatusChart v-else-if="summary" :counts="summary.products_by_status" />
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
          <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
            <div>
              <h3 class="font-bold">Produk per Kategori</h3>
              <p class="text-sm text-slate-500">Termasuk produk di subkategorinya.</p>
            </div>
            <div class="flex items-center gap-4 text-xs text-slate-500">
              <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500" />Published</span>
              <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-slate-300" />Draft / Archived</span>
            </div>
          </div>
          <div v-if="loading" class="flex flex-col gap-4">
            <Skeleton v-for="n in 5" :key="n" height="2.5rem" />
          </div>
          <ul v-else-if="summary" class="flex flex-col gap-4">
            <li v-for="item in summary.products_by_category" :key="item.id">
              <RouterLink
                :to="{ name: 'admin-products', query: { category_id: item.id } }"
                class="group block"
                :aria-label="`Lihat produk ${item.name}`"
              >
                <div class="mb-1.5 flex items-center justify-between text-sm">
                  <span class="font-semibold text-slate-800 group-hover:text-brand">{{ item.name }}</span>
                  <span class="text-slate-500">
                    <span class="font-semibold text-slate-900">{{ item.published }}</span> / {{ item.total }} tayang
                  </span>
                </div>
                <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                  <div class="flex h-full" :style="{ width: `${(item.total / maxCategoryTotal) * 100}%` }">
                    <div class="h-full bg-emerald-500" :style="{ width: item.total ? `${(item.published / item.total) * 100}%` : '0%' }" />
                    <div class="h-full flex-1 bg-slate-300" />
                  </div>
                </div>
              </RouterLink>
            </li>
          </ul>
        </section>
      </div>

      <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
          <div class="mb-4 flex items-center justify-between">
            <h3 class="font-bold">Produk Terbaru</h3>
            <RouterLink :to="{ name: 'admin-products' }" class="text-sm font-semibold text-brand hover:underline">
              Lihat semua
            </RouterLink>
          </div>
          <div v-if="loading" class="flex flex-col gap-3">
            <Skeleton v-for="n in 5" :key="n" height="3.25rem" />
          </div>
          <EmptyState
            v-else-if="!summary?.latest_products.length"
            title="Belum ada produk"
            description="Produk yang baru ditambahkan akan muncul di sini."
          />
          <ul v-else class="divide-y divide-slate-100">
            <li v-for="product in summary.latest_products" :key="product.id" class="flex items-center gap-4 py-3">
              <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100">
                <img v-if="product.image_url" :src="product.image_url" :alt="product.name" class="h-full w-full object-cover" />
                <i v-else class="pi pi-image text-slate-400" />
              </div>
              <div class="min-w-0 flex-1">
                <p class="truncate font-semibold text-slate-900">{{ product.name }}</p>
                <p class="truncate text-xs text-slate-500">
                  {{ categoryPath(product.category) }} · {{ formatDateTime(product.created_at) }}
                </p>
              </div>
              <span class="hidden shrink-0 text-sm font-semibold sm:inline">{{ formatRupiah(product.price) }}</span>
              <ProductStatusTag :status="product.status" class="shrink-0" />
            </li>
          </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6">
          <div class="mb-4">
            <h3 class="font-bold">Stok Menipis</h3>
            <p class="text-sm text-slate-500">
              Produk aktif dengan stok {{ summary?.low_stock_threshold ?? 5 }} atau kurang.
            </p>
          </div>
          <div v-if="loading" class="flex flex-col gap-3">
            <Skeleton v-for="n in 4" :key="n" height="3.5rem" />
          </div>
          <EmptyState
            v-else-if="!summary?.low_stock_products.length"
            icon="pi pi-check-circle"
            title="Semua stok aman"
            description="Tidak ada produk aktif yang stoknya menipis."
          />
          <ul v-else class="flex flex-col gap-2">
            <li
              v-for="product in summary.low_stock_products"
              :key="product.id"
              class="flex items-center justify-between gap-3 rounded-xl px-3 py-2.5"
              :class="product.stock === 0 ? 'bg-red-50' : 'bg-amber-50/70'"
            >
              <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-900">{{ product.name }}</p>
                <p class="text-xs text-slate-500">{{ product.category?.name }}</p>
              </div>
              <span
                class="shrink-0 rounded-full px-3 py-1 text-xs font-bold"
                :class="product.stock === 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700'"
              >
                {{ product.stock === 0 ? 'Habis' : `Sisa ${product.stock}` }}
              </span>
            </li>
          </ul>
        </section>
      </div>
    </template>
  </div>
</template>
