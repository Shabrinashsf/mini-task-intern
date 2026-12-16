<script setup lang="ts">
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'
import Password from 'primevue/password'
import { useToast } from 'primevue/usetoast'
import { reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useApiError } from '@/composables/useApiError'
import { safeRedirect } from '@/router/redirect'
import BrandMark from '@/shared/components/BrandMark.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const toast = useToast()
const { fieldErrors, clearErrors, handleError } = useApiError()

const form = reactive({ email: '', password: '' })
const submitting = ref(false)
const sessionExpired = ref(route.query.expired === '1')

if (sessionExpired.value) {
  const { expired: _expired, ...query } = route.query
  router.replace({ query })
}

watch(
  () => [form.email, form.password],
  () => {
    sessionExpired.value = false
  },
)

function validate(): boolean {
  const errors: Record<string, string> = {}
  if (!form.email.trim()) errors.email = 'Email wajib diisi.'
  if (!form.password) errors.password = 'Password wajib diisi.'
  fieldErrors.value = errors
  return Object.keys(errors).length === 0
}

async function submit(): Promise<void> {
  clearErrors()
  sessionExpired.value = false
  if (!validate()) return

  submitting.value = true
  try {
    await auth.login({ email: form.email.trim(), password: form.password })
    toast.add({ severity: 'success', summary: 'Berhasil masuk', detail: `Selamat datang, ${auth.user?.name}.`, life: 3000 })
    await router.replace(safeRedirect(route.query.redirect))
  } catch (error) {
    handleError(error)
    form.password = ''
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="grid min-h-screen lg:grid-cols-2">
    <section class="relative hidden overflow-hidden bg-brand p-12 text-white lg:flex lg:flex-col lg:justify-between">
      <BrandMark inverse />
      <div class="relative z-10 max-w-md">
        <p class="mb-3 text-sm font-semibold tracking-widest text-red-100 uppercase">Admin Dashboard</p>
        <h1 class="text-4xl leading-tight font-extrabold text-white">Kelola katalog produk Kencana dari satu tempat.</h1>
        <p class="mt-4 text-red-100">
          Atur kategori, harga, stok, dan status publikasi. Setiap perubahan langsung tampil di katalog publik.
        </p>
      </div>
      <div class="absolute -right-24 -bottom-24 h-96 w-96 rounded-full bg-white/10" />
      <div class="absolute -right-8 bottom-40 h-40 w-40 rounded-full bg-white/10" />
      <p class="relative z-10 text-sm text-red-100">PT Kencana Maju Bersama</p>
    </section>

    <section class="flex items-center justify-center bg-slate-50 px-6 py-12">
      <div class="w-full max-w-md">
        <div class="mb-8 lg:hidden">
          <BrandMark />
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-8">
          <h2 class="text-2xl font-bold">Masuk Admin</h2>
          <p class="mt-1 text-sm text-slate-500">Gunakan akun admin untuk mengelola produk.</p>

          <Message v-if="sessionExpired" severity="warn" class="mt-6" closable @close="sessionExpired = false">
            Sesi Anda telah berakhir. Silakan login kembali.
          </Message>

          <form class="mt-6 flex flex-col gap-5" novalidate @submit.prevent="submit">
            <div class="flex flex-col gap-2">
              <label for="email" class="text-sm font-semibold text-slate-700">Email</label>
              <InputText
                id="email"
                v-model="form.email"
                type="email"
                autocomplete="username"
                placeholder="admin@example.com"
                :invalid="!!fieldErrors.email"
                fluid
                autofocus
              />
              <small v-if="fieldErrors.email" class="text-red-600">{{ fieldErrors.email }}</small>
            </div>

            <div class="flex flex-col gap-2">
              <label for="password" class="text-sm font-semibold text-slate-700">Password</label>
              <Password
                v-model="form.password"
                input-id="password"
                autocomplete="current-password"
                :feedback="false"
                :invalid="!!fieldErrors.password"
                toggle-mask
                fluid
              />
              <small v-if="fieldErrors.password" class="text-red-600">{{ fieldErrors.password }}</small>
            </div>

            <Button type="submit" label="Masuk" icon="pi pi-sign-in" :loading="submitting" class="mt-2" fluid />
          </form>
        </div>

        <RouterLink
          :to="{ name: 'catalog' }"
          class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-brand"
        >
          <i class="pi pi-arrow-left text-xs" />
          Kembali ke katalog
        </RouterLink>
      </div>
    </section>
  </main>
</template>
