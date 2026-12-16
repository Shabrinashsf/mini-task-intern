<script setup lang="ts">
import BrandMark from '@/shared/components/BrandMark.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const year = new Date().getFullYear()
</script>

<template>
  <div class="flex min-h-screen flex-col bg-white">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
      <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
        <RouterLink :to="{ name: 'catalog' }" aria-label="Beranda katalog">
          <BrandMark />
        </RouterLink>
        <nav class="flex items-center gap-1 text-sm font-semibold sm:gap-3">
          <RouterLink
            :to="{ name: 'catalog' }"
            class="hidden rounded-full px-4 py-2 text-slate-700 hover:text-brand sm:inline-flex"
            active-class="text-brand"
          >
            Katalog
          </RouterLink>
          <RouterLink
            :to="auth.isAuthenticated ? { name: 'admin-dashboard' } : { name: 'login' }"
            class="inline-flex items-center gap-2 rounded-full border border-slate-200 px-4 py-2 text-slate-600 hover:border-brand hover:text-brand"
          >
            <i class="pi pi-user text-xs" />
            {{ auth.isAuthenticated ? 'Dashboard' : 'Admin' }}
          </RouterLink>
        </nav>
      </div>
    </header>

    <main class="flex-1">
      <RouterView />
    </main>

    <footer class="mt-16 bg-slate-900 text-slate-400">
      <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-10 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div class="flex flex-col gap-2">
          <BrandMark inverse />
          <p class="max-w-sm text-sm">Produk baja ringan, atap, dan rangka untuk kebutuhan konstruksi Anda.</p>
        </div>
        <p class="text-sm">&copy; {{ year }} PT Kencana Maju Bersama</p>
      </div>
    </footer>
  </div>
</template>
