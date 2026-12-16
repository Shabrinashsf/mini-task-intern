<script setup lang="ts">
import { ref, watch } from 'vue'

const props = withDefaults(defineProps<{ src: string | null; alt: string; iconSize?: string }>(), {
  iconSize: 'text-2xl',
})

const failed = ref(false)

watch(
  () => props.src,
  () => {
    failed.value = false
  },
)
</script>

<template>
  <img
    v-if="src && !failed"
    :src="src"
    :alt="alt"
    loading="lazy"
    class="h-full w-full object-cover"
    @error="failed = true"
  />
  <div
    v-else
    class="flex h-full w-full items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 text-slate-400"
    role="img"
    :aria-label="alt"
  >
    <i class="pi pi-box" :class="iconSize" />
  </div>
</template>
