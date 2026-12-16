<script setup lang="ts">
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import { computed, onMounted, ref } from 'vue'
import { parseApiError } from '@/composables/useApiError'
import ProductStatusTag from '@/features/products/components/ProductStatusTag.vue'
import EmptyState from '@/shared/components/EmptyState.vue'
import ErrorState from '@/shared/components/ErrorState.vue'
import { formatDateTime, formatNumber, formatRupiah } from '@/shared/format'
import { dashboardApi } from '../api'
import StatusChart from '../components/StatusChart.vue'
import type { DashboardSummary } from '../types'

const summary = ref<DashboardSummary | null>(null)
const loading = ref(true)
const error = ref<string | null>(null)

const stats = computed(() => {
  if (!summary.value) return []
  const byStatus = summary.value.products_by_status
  return [
    { label: 'Total Produk', value: summary.value.total_products, icon: 'pi pi-box', tone: 'bg-red-50 text-brand' },
    { label: 'Published', value: byStatus.published, icon: 'pi pi-globe', tone: 'bg-green-50 text-green-600' },
    { label: 'Draft', value: byStatus.draft, icon: 'pi pi-file-edit', tone: 'bg-slate-100 text-slate-500' },
    { label: 'Archived', value: byStatus.archived, icon: 'pi pi-inbox', tone: 'bg-slate-200 text-slate-700' },
    { label: 'Total Kategori', value: summary.value.total_categories, icon: 'pi pi-tags', tone: 'bg-amber-50 text-amber-600' },
  ]
})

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
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold">Ringkasan Produk</h2>
        <p class="text-sm text-slate-500">Pantau kondisi katalog dan status publikasi produk.</p>
      </div>
      <RouterLink :to="{ name: 'admin-products', query: { create: '1' } }">
        <Button label="Tambah Produk" icon="pi pi-plus" />
      </RouterLink>
    </div>

    <ErrorState v-if="error" :message="error" @retry="load" />

    <template v-else>
      <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
        <template v-if="loading">
          <Skeleton v-for="n in 5" :key="n" height="6.5rem" border-radius="1rem" />
        </template>
        <div
          v-for="stat in stats"
          v-else
          :key="stat.label"
          class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5"
        >
          <span class="flex h-9 w-9 items-center justify-center rounded-full" :class="stat.tone">
            <i :class="stat.icon" />
          </span>
          <div>
            <p class="text-2xl font-extrabold text-slate-900">{{ formatNumber(stat.value) }}</p>
            <p class="text-sm text-slate-500">{{ stat.label }}</p>
          </div>
        </div>
      </div>

      <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
          <h3 class="mb-5 font-bold">Status Publikasi</h3>
          <Skeleton v-if="loading" height="11rem" />
          <StatusChart v-else-if="summary" :counts="summary.products_by_status" />
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
          <div class="mb-4 flex items-center justify-between">
            <h3 class="font-bold">Produk Terbaru</h3>
            <RouterLink :to="{ name: 'admin-products' }" class="text-sm font-semibold text-brand hover:underline">
              Lihat semua
            </RouterLink>
          </div>
          <div v-if="loading" class="flex flex-col gap-3">
            <Skeleton v-for="n in 5" :key="n" height="2.75rem" />
          </div>
          <EmptyState
            v-else-if="!summary?.latest_products.length"
            title="Belum ada produk"
            description="Produk yang baru ditambahkan akan muncul di sini."
          />
          <ul v-else class="divide-y divide-slate-100">
            <li
              v-for="product in summary.latest_products"
              :key="product.id"
              class="flex items-center justify-between gap-4 py-3"
            >
              <div class="min-w-0">
                <p class="truncate font-semibold text-slate-900">{{ product.name }}</p>
                <p class="text-xs text-slate-500">
                  {{ product.category?.name }} · {{ formatDateTime(product.created_at) }}
                </p>
              </div>
              <div class="flex shrink-0 items-center gap-3">
                <span class="hidden text-sm font-semibold sm:inline">{{ formatRupiah(product.price) }}</span>
                <ProductStatusTag :status="product.status" />
              </div>
            </li>
          </ul>
        </section>
      </div>

      <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="mb-4">
          <h3 class="font-bold">Stok Menipis</h3>
          <p class="text-sm text-slate-500">
            Produk aktif dengan stok {{ summary?.low_stock_threshold ?? 5 }} atau kurang.
          </p>
        </div>
        <div v-if="loading" class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
          <Skeleton v-for="n in 3" :key="n" height="4rem" />
        </div>
        <EmptyState
          v-else-if="!summary?.low_stock_products.length"
          icon="pi pi-check-circle"
          title="Semua stok aman"
          description="Tidak ada produk aktif yang stoknya menipis."
        />
        <ul v-else class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
          <li
            v-for="product in summary.low_stock_products"
            :key="product.id"
            class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3"
          >
            <div class="min-w-0">
              <p class="truncate text-sm font-semibold text-slate-900">{{ product.name }}</p>
              <ProductStatusTag :status="product.status" class="mt-1" />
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
    </template>
  </div>
</template>
