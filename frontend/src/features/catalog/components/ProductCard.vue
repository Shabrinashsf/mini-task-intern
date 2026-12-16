<script setup lang="ts">
import { computed } from 'vue'
import type { Product } from '@/features/products/types'
import ProductImage from '@/shared/components/ProductImage.vue'
import { formatRupiah } from '@/shared/format'
import { stockBadge } from '../stock'

const props = defineProps<{ product: Product }>()

const badge = computed(() => stockBadge(props.product.stock))
</script>

<template>
  <RouterLink
    :to="{ name: 'catalog-detail', params: { slug: product.slug } }"
    class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition-colors hover:border-red-200 focus-visible:outline-2 focus-visible:outline-brand"
  >
    <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
      <div class="h-full w-full transition-transform duration-300 group-hover:scale-105">
        <ProductImage :src="product.image_url" :alt="product.name" icon-size="text-5xl" />
      </div>
      <span
        class="absolute top-3 left-3 rounded-full px-3 py-1 text-xs font-bold"
        :class="badge.classes"
      >
        {{ badge.label }}
      </span>
    </div>
    <div class="flex flex-1 flex-col gap-1 p-4">
      <p class="text-xs font-semibold tracking-wide text-brand uppercase">{{ product.category?.name }}</p>
      <h3 class="line-clamp-2 font-bold text-slate-900 group-hover:text-brand">{{ product.name }}</h3>
      <p class="mt-auto pt-2 text-lg font-extrabold text-slate-900">{{ formatRupiah(product.price) }}</p>
    </div>
  </RouterLink>
</template>
