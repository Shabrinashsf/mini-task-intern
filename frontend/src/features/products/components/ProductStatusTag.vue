<script setup lang="ts">
import Tag from 'primevue/tag'
import { computed } from 'vue'
import { statusOption, type ProductStatus } from '../types'

const props = defineProps<{ status: ProductStatus }>()

const option = computed(() => statusOption(props.status))
</script>

<template>
  <Tag :value="option.label" :severity="option.severity" rounded />
</template>
