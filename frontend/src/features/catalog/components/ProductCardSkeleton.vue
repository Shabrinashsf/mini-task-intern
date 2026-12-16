<script setup lang="ts">
import Skeleton from 'primevue/skeleton'
</script>

<template>
  <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <Skeleton class="aspect-[4/3]" height="auto" border-radius="0" />
    <div class="flex flex-col gap-2 p-4">
      <Skeleton width="40%" height="0.75rem" />
      <Skeleton width="85%" height="1rem" />
      <Skeleton width="50%" height="1.25rem" class="mt-2" />
    </div>
  </div>
</template>
