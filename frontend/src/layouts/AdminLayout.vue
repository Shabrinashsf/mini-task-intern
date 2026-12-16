<script setup lang="ts">
import Button from 'primevue/button'
import { useToast } from 'primevue/usetoast'
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import BrandMark from '@/shared/components/BrandMark.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const toast = useToast()

const sidebarOpen = ref(false)
const loggingOut = ref(false)

const menu = [
  { name: 'admin-dashboard', label: 'Dashboard', icon: 'pi pi-th-large' },
  { name: 'admin-products', label: 'Produk', icon: 'pi pi-box' },
  { name: 'admin-categories', label: 'Kategori', icon: 'pi pi-tags' },
]

const initial = computed(() => auth.user?.name.charAt(0).toUpperCase() ?? 'A')

watch(
  () => route.fullPath,
  () => {
    sidebarOpen.value = false
  },
)

async function logout(): Promise<void> {
  loggingOut.value = true
  await auth.logout()
  loggingOut.value = false
  toast.add({ severity: 'info', summary: 'Anda telah keluar', life: 2500 })
  await router.replace({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 lg:pl-64">
    <aside
      class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
      :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    >
      <div class="flex h-16 items-center border-b border-slate-200 px-6">
        <BrandMark />
      </div>
      <p class="px-6 pt-4 pb-2 text-xs font-semibold tracking-widest text-slate-400 uppercase">Menu</p>
      <nav class="flex flex-1 flex-col gap-1 px-3">
        <RouterLink
          v-for="item in menu"
          :key="item.name"
          :to="{ name: item.name }"
          class="relative flex items-center gap-3 rounded-lg px-4 py-2.5 text-sm font-semibold transition-colors"
          :class="route.name === item.name ? 'bg-red-50 text-brand before:absolute before:inset-y-2 before:-left-3 before:w-1 before:rounded-r-full before:bg-brand' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
        >
          <i :class="item.icon" />
          {{ item.label }}
        </RouterLink>
      </nav>
      <div class="border-t border-slate-200 p-3">
        <a
          href="/catalog"
          target="_blank"
          rel="noopener"
          class="flex items-center gap-3 rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900"
        >
          <i class="pi pi-external-link" />
          Lihat Katalog
        </a>
      </div>
    </aside>

    <div v-if="sidebarOpen" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" @click="sidebarOpen = false" />

    <header
      class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 lg:px-8"
    >
      <div class="flex items-center gap-3">
        <Button
          icon="pi pi-bars"
          text
          rounded
          severity="secondary"
          class="lg:hidden"
          aria-label="Buka menu"
          @click="sidebarOpen = true"
        />
        <h1 class="text-lg font-bold">{{ route.meta.title }}</h1>
      </div>
      <div class="flex items-center gap-3">
        <div class="hidden text-right sm:block">
          <p class="text-sm font-semibold text-slate-900">{{ auth.user?.name ?? 'Admin' }}</p>
          <p class="text-xs text-slate-500">{{ auth.user?.email }}</p>
        </div>
        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-900 text-sm font-bold text-white">{{ initial }}</span>
        <Button
          icon="pi pi-sign-out"
          label="Keluar"
          severity="secondary"
          outlined
          size="small"
          :loading="loggingOut"
          @click="logout"
        />
      </div>
    </header>

    <main class="p-4 lg:p-8">
      <RouterView />
    </main>
  </div>
</template>
