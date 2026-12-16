<script setup lang="ts">
import Button from 'primevue/button'
</script>

<template>
  <main class="flex min-h-screen flex-col items-center justify-center gap-4 bg-slate-50 px-6 text-center">
    <p class="text-7xl font-extrabold text-brand">404</p>
    <h1 class="text-2xl font-bold">Halaman tidak ditemukan</h1>
    <p class="max-w-md text-slate-500">Halaman yang Anda cari tidak tersedia atau sudah dipindahkan.</p>
    <RouterLink :to="{ name: 'catalog' }">
      <Button label="Kembali ke Katalog" icon="pi pi-arrow-left" />
    </RouterLink>
  </main>
</template>
