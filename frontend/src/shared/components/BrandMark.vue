<script setup lang="ts">
withDefaults(defineProps<{ inverse?: boolean; tagline?: string }>(), { inverse: false, tagline: '' })
</script>

<template>
  <span class="inline-flex items-center gap-2 select-none">
    <span
      class="flex h-8 w-8 items-center justify-center rounded-lg text-sm font-black"
      :class="inverse ? 'bg-white text-brand' : 'bg-brand text-white'"
    >
      K
    </span>
    <span class="flex flex-col leading-none">
      <span class="text-xl font-extrabold tracking-[0.18em]" :class="inverse ? 'text-white' : 'text-slate-900'">KENCANA</span>
      <span v-if="tagline" class="mt-1 text-[0.6rem] font-semibold tracking-wider text-brand">{{ tagline }}</span>
    </span>
  </span>
</template>
