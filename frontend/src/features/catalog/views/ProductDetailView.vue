<script setup lang="ts">
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { parseApiError } from '@/composables/useApiError'
import { usePageTitle } from '@/composables/usePageTitle'
import type { Product } from '@/features/products/types'
import EmptyState from '@/shared/components/EmptyState.vue'
import ErrorState from '@/shared/components/ErrorState.vue'
import ProductImage from '@/shared/components/ProductImage.vue'
import { formatNumber, formatRupiah } from '@/shared/format'
import { catalogApi } from '../api'
import ProductCard from '../components/ProductCard.vue'
import { stockBadge } from '../stock'
import { whatsappLink } from '../whatsapp'

const route = useRoute()

const product = ref<Product | null>(null)
const related = ref<Product[]>([])
const loading = ref(true)
const notFound = ref(false)
const loadError = ref<string | null>(null)

const slug = computed(() => String(route.params.slug ?? ''))
const badge = computed(() => (product.value ? stockBadge(product.value.stock) : null))
const waLink = computed(() => (product.value ? whatsappLink(product.value, window.location.href) : '#'))

usePageTitle(() => (notFound.value ? 'Produk Tidak Ditemukan' : product.value?.name))

async function loadRelated(currentSlug: string): Promise<void> {
  try {
    const items = await catalogApi.related(currentSlug)
    if (currentSlug === slug.value) related.value = items
  } catch {
    related.value = []
  }
}

async function load(): Promise<void> {
  const currentSlug = slug.value
  loading.value = true
  notFound.value = false
  loadError.value = null
  related.value = []
  try {
    const result = await catalogApi.get(currentSlug)
    if (currentSlug !== slug.value) return
    product.value = result
    loadRelated(currentSlug)
  } catch (error) {
    if (currentSlug !== slug.value) return
    const parsed = parseApiError(error)
    product.value = null
    if (parsed.status === 404) notFound.value = true
    else loadError.value = parsed.message
  } finally {
    if (currentSlug === slug.value) loading.value = false
  }
}

watch(slug, load, { immediate: true })
</script>

<template>
  <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6">
    <nav class="mb-6 flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
      <RouterLink :to="{ name: 'catalog' }" class="hover:text-brand">Katalog</RouterLink>
      <template v-if="product?.category">
        <i class="pi pi-angle-right text-xs" />
        <RouterLink :to="{ name: 'catalog', query: { category: product.category.slug } }" class="hover:text-brand">
          {{ product.category.name }}
        </RouterLink>
      </template>
      <template v-if="product">
        <i class="pi pi-angle-right text-xs" />
        <span class="truncate font-semibold text-slate-900">{{ product.name }}</span>
      </template>
    </nav>

    <div v-if="loading" class="grid gap-8 md:grid-cols-2 lg:gap-12">
      <Skeleton class="aspect-square" height="auto" border-radius="1.5rem" />
      <div class="flex flex-col gap-4">
        <Skeleton width="30%" height="1.5rem" border-radius="9999px" />
        <Skeleton width="80%" height="2.5rem" />
        <Skeleton width="40%" height="2rem" />
        <Skeleton height="8rem" />
        <Skeleton width="50%" height="3rem" border-radius="9999px" />
      </div>
    </div>

    <div v-else-if="notFound" class="rounded-3xl border border-dashed border-slate-300 py-6">
      <EmptyState
        icon="pi pi-eye-slash"
        title="Produk tidak ditemukan"
        description="Produk ini tidak tersedia di katalog. Mungkin sudah tidak dipublikasikan atau alamatnya salah."
      >
        <RouterLink :to="{ name: 'catalog' }" class="mt-2">
          <Button label="Kembali ke Katalog" icon="pi pi-arrow-left" size="small" />
        </RouterLink>
      </EmptyState>
    </div>

    <ErrorState v-else-if="loadError" :message="loadError" @retry="load" />

    <template v-else-if="product">
      <article class="grid gap-8 md:grid-cols-2 lg:gap-12">
        <div class="aspect-square overflow-hidden rounded-3xl border border-slate-200 bg-slate-100">
          <ProductImage :src="product.image_url" :alt="product.name" icon-size="text-7xl" />
        </div>

        <div class="flex flex-col">
          <RouterLink
            v-if="product.category"
            :to="{ name: 'catalog', query: { category: product.category.slug } }"
            class="mb-3 self-start rounded-full bg-red-50 px-4 py-1.5 text-xs font-bold tracking-wide text-brand uppercase hover:bg-red-100"
          >
            {{ product.category.name }}
          </RouterLink>
          <h1 class="text-3xl leading-tight font-extrabold sm:text-4xl">{{ product.name }}</h1>
          <p class="mt-4 text-3xl font-extrabold text-brand">{{ formatRupiah(product.price) }}</p>

          <div class="mt-4 flex flex-wrap items-center gap-3">
            <span v-if="badge" class="rounded-full px-3 py-1 text-sm font-bold" :class="badge.classes">{{ badge.label }}</span>
            <span v-if="product.stock > 0" class="text-sm text-slate-500">{{ formatNumber(product.stock) }} unit di gudang</span>
          </div>

          <div class="mt-6 border-t border-slate-200 pt-6">
            <h2 class="mb-2 text-sm font-bold tracking-wide text-slate-900 uppercase">Deskripsi</h2>
            <p class="leading-relaxed whitespace-pre-line text-slate-600">
              {{ product.description || 'Belum ada deskripsi untuk produk ini.' }}
            </p>
          </div>

          <div class="mt-8 flex flex-col gap-3 sm:flex-row">
            <a :href="waLink" target="_blank" rel="noopener" class="sm:flex-1">
              <Button
                :label="product.stock > 0 ? 'Tanya via WhatsApp' : 'Tanya Ketersediaan via WhatsApp'"
                icon="pi pi-whatsapp"
                class="w-full bg-[#25D366]! border-[#25D366]! hover:bg-[#1EBE5A]!"
                size="large"
              />
            </a>
            <RouterLink :to="{ name: 'catalog' }">
              <Button label="Lihat produk lain" severity="secondary" outlined size="large" class="w-full" />
            </RouterLink>
          </div>
        </div>
      </article>

      <section v-if="related.length" class="mt-16">
        <div class="mb-6 flex items-end justify-between gap-4">
          <div>
            <h2 class="text-2xl font-extrabold">Produk Terkait</h2>
            <p class="text-sm text-slate-500">Produk lain di kategori {{ product.category?.name }}</p>
          </div>
          <RouterLink
            v-if="product.category"
            :to="{ name: 'catalog', query: { category: product.category.slug } }"
            class="shrink-0 text-sm font-semibold text-brand hover:underline"
          >
            Lihat semua
          </RouterLink>
        </div>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4 lg:gap-6">
          <ProductCard v-for="item in related" :key="item.id" :product="item" />
        </div>
      </section>
    </template>
  </div>
</template>
