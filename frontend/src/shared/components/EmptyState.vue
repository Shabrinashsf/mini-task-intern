<script setup lang="ts">
withDefaults(defineProps<{ icon?: string; title: string; description?: string }>(), {
  icon: 'pi pi-inbox',
  description: '',
})
</script>

<template>
  <div class="flex flex-col items-center gap-2 px-6 py-10 text-center">
    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
      <i :class="icon" class="text-2xl" />
    </span>
    <p class="font-semibold text-slate-900">{{ title }}</p>
    <p v-if="description" class="max-w-sm text-sm text-slate-500">{{ description }}</p>
    <slot />
  </div>
</template>
