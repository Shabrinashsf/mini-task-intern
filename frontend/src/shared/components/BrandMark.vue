<script setup lang="ts">
withDefaults(defineProps<{ inverse?: boolean }>(), { inverse: false })
</script>

<template>
  <span class="inline-flex items-center gap-2 select-none">
    <span
      class="flex h-8 w-8 items-center justify-center rounded-lg text-sm font-black"
      :class="inverse ? 'bg-white text-brand' : 'bg-brand text-white'"
    >
      K
    </span>
    <span class="text-xl font-extrabold tracking-[0.18em]" :class="inverse ? 'text-white' : 'text-slate-900'">KENCANA</span>
  </span>
</template>
