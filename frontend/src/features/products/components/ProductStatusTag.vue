<script setup lang="ts">
import { computed } from 'vue'
import { statusOption, type ProductStatus } from '../types'

const props = defineProps<{ status: ProductStatus }>()

const option = computed(() => statusOption(props.status))
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap ring-1 ring-inset"
    :class="option.pill"
  >
    <span class="h-1.5 w-1.5 rounded-full" :style="{ backgroundColor: option.color }" />
    {{ option.label }}
  </span>
</template>
