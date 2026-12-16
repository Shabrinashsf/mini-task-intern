<script setup lang="ts">
import Chart from 'primevue/chart'
import { computed } from 'vue'
import { PRODUCT_STATUSES, type ProductStatus } from '@/features/products/types'

const props = defineProps<{ counts: Record<ProductStatus, number> }>()

const total = computed(() => PRODUCT_STATUSES.reduce((sum, option) => sum + (props.counts[option.value] ?? 0), 0))

const chartData = computed(() => ({
  labels: PRODUCT_STATUSES.map((option) => option.label),
  datasets: [
    {
      data: PRODUCT_STATUSES.map((option) => props.counts[option.value] ?? 0),
      backgroundColor: PRODUCT_STATUSES.map((option) => option.color),
      hoverBackgroundColor: PRODUCT_STATUSES.map((option) => option.color),
      borderWidth: 2,
      borderColor: '#ffffff',
    },
  ],
}))

const chartOptions = {
  cutout: '68%',
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
  },
}
</script>

<template>
  <div class="flex flex-col items-center gap-6">
    <div class="relative h-44 w-44 shrink-0">
      <Chart type="doughnut" :data="chartData" :options="chartOptions" class="h-full w-full" />
      <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
        <span class="text-3xl font-extrabold text-slate-900">{{ total }}</span>
        <span class="text-xs text-slate-500">produk</span>
      </div>
    </div>
    <ul class="flex w-full flex-col gap-3">
      <li v-for="option in PRODUCT_STATUSES" :key="option.value" class="flex items-center justify-between gap-3 text-sm">
        <span class="flex items-center gap-2">
          <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: option.color }" />
          {{ option.label }}
        </span>
        <span class="font-semibold whitespace-nowrap text-slate-900">
          {{ counts[option.value] ?? 0 }}
          <span class="ml-1 font-normal text-slate-400">
            ({{ total ? Math.round(((counts[option.value] ?? 0) / total) * 100) : 0 }}%)
          </span>
        </span>
      </li>
    </ul>
  </div>
</template>
