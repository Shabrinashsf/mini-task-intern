<script setup lang="ts">
import Button from 'primevue/button'

withDefaults(defineProps<{ message?: string }>(), {
  message: 'Data gagal dimuat. Periksa koneksi Anda lalu coba lagi.',
})

defineEmits<{ retry: [] }>()
</script>

<template>
  <div class="flex flex-col items-center gap-3 rounded-2xl border border-red-100 bg-red-50/60 px-6 py-10 text-center">
    <i class="pi pi-exclamation-triangle text-3xl text-brand" />
    <p class="max-w-md text-sm text-slate-600">{{ message }}</p>
    <Button label="Coba lagi" icon="pi pi-refresh" size="small" outlined @click="$emit('retry')" />
  </div>
</template>
