<script setup lang="ts">
import Button from 'primevue/button'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import IconField from 'primevue/iconfield'
import InputIcon from 'primevue/inputicon'
import InputText from 'primevue/inputtext'
import Skeleton from 'primevue/skeleton'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import { computed, onMounted, ref } from 'vue'
import { parseApiError, useApiError } from '@/composables/useApiError'
import EmptyState from '@/shared/components/EmptyState.vue'
import ErrorState from '@/shared/components/ErrorState.vue'
import { formatDateTime } from '@/shared/format'
import { categoriesApi } from '../api'
import CategoryFormDialog from '../components/CategoryFormDialog.vue'
import type { Category } from '../types'

const confirm = useConfirm()
const toast = useToast()
const { handleError } = useApiError()

const categories = ref<Category[]>([])
const loading = ref(true)
const loadError = ref<string | null>(null)
const search = ref('')
const dialogVisible = ref(false)
const editing = ref<Category | null>(null)
const deletingId = ref<number | null>(null)

const roots = computed(() => categories.value.filter((category) => category.parent_id === null))

const filtered = computed(() => {
  const term = search.value.trim().toLowerCase()
  if (!term) return categories.value
  return categories.value.filter((category) => category.name.toLowerCase().includes(term))
})

async function load(): Promise<void> {
  loading.value = true
  loadError.value = null
  try {
    categories.value = await categoriesApi.list()
  } catch (error) {
    loadError.value = parseApiError(error).message
  } finally {
    loading.value = false
  }
}

function openCreate(): void {
  editing.value = null
  dialogVisible.value = true
}

function openEdit(category: Category): void {
  editing.value = category
  dialogVisible.value = true
}

function confirmDelete(category: Category): void {
  const count = category.products_count ?? 0
  const children = category.children_count ?? 0
  confirm.require({
    header: 'Hapus kategori?',
    message:
      children > 0
        ? `Kategori "${category.name}" masih memiliki ${children} subkategori. Sistem akan menolak penghapusan sampai subkategorinya dihapus atau dipindahkan. Tetap coba hapus?`
        : count > 0
        ? `Kategori "${category.name}" masih memiliki ${count} produk. Sistem akan menolak penghapusan sampai produknya dipindahkan atau dihapus. Tetap coba hapus?`
        : `Kategori "${category.name}" akan dihapus permanen.`,
    icon: 'pi pi-exclamation-triangle',
    acceptProps: { label: 'Hapus', severity: 'danger' },
    rejectProps: { label: 'Batal', severity: 'secondary', text: true },
    accept: () => remove(category),
  })
}

async function remove(category: Category): Promise<void> {
  deletingId.value = category.id
  try {
    await categoriesApi.remove(category.id)
    categories.value = categories.value.filter((item) => item.id !== category.id)
    toast.add({ severity: 'success', summary: 'Kategori dihapus', detail: category.name, life: 3000 })
  } catch (error) {
    handleError(error)
  } finally {
    deletingId.value = null
  }
}

onMounted(load)
</script>

<template>
  <div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold">Kategori Produk</h2>
        <p class="text-sm text-slate-500">Kelompokkan produk agar mudah difilter di katalog.</p>
      </div>
      <Button label="Tambah Kategori" icon="pi pi-plus" @click="openCreate" />
    </div>

    <ErrorState v-if="loadError" :message="loadError" @retry="load" />

    <section v-else class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <IconField class="w-full sm:w-72">
          <InputIcon class="pi pi-search" />
          <InputText v-model="search" placeholder="Cari kategori" fluid />
        </IconField>
        <span class="text-sm text-slate-500">{{ filtered.length }} kategori</span>
      </div>

      <div v-if="loading" class="flex flex-col gap-3">
        <Skeleton v-for="n in 5" :key="n" height="3rem" />
      </div>

      <DataTable v-else :value="filtered" data-key="id" striped-rows size="small" class="text-sm">
        <template #empty>
          <EmptyState
            v-if="search"
            icon="pi pi-search"
            title="Kategori tidak ditemukan"
            :description="`Tidak ada kategori yang cocok dengan &quot;${search}&quot;.`"
          />
          <EmptyState v-else title="Belum ada kategori" description="Tambahkan kategori pertama untuk mulai mengelompokkan produk.">
            <Button label="Tambah Kategori" icon="pi pi-plus" size="small" class="mt-2" @click="openCreate" />
          </EmptyState>
        </template>

        <Column field="name" header="Nama" sortable>
          <template #body="{ data }">
            <div :class="data.parent_id ? 'border-l-2 border-slate-200 pl-4 ml-3' : ''">
              <p class="font-semibold text-slate-900">
                {{ data.name }}
                <span v-if="data.children_count" class="ml-2 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ data.children_count }} subkategori</span>
              </p>
              <p class="text-xs text-slate-400">{{ data.parent ? `Subkategori dari ${data.parent.name}` : `/${data.slug}` }}</p>
            </div>
          </template>
        </Column>
        <Column field="description" header="Deskripsi" class="hidden md:table-cell">
          <template #body="{ data }">
            <p class="line-clamp-2 max-w-md text-slate-600">{{ data.description || '-' }}</p>
          </template>
        </Column>
        <Column field="products_count" header="Jumlah Produk" sortable>
          <template #body="{ data }">
            <RouterLink
              :to="{ name: 'admin-products', query: { category_id: data.id } }"
              class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-red-50 hover:text-brand"
            >
              {{ data.products_count ?? 0 }} produk
            </RouterLink>
          </template>
        </Column>
        <Column field="updated_at" header="Diperbarui" sortable class="hidden lg:table-cell">
          <template #body="{ data }">
            <span class="text-slate-500">{{ formatDateTime(data.updated_at) }}</span>
          </template>
        </Column>
        <Column header="Aksi" class="w-28 text-right">
          <template #body="{ data }">
            <div class="flex justify-end gap-1">
              <Button
                v-tooltip.top="'Ubah'"
                icon="pi pi-pencil"
                text
                rounded
                severity="secondary"
                aria-label="Ubah kategori"
                @click="openEdit(data)"
              />
              <Button
                v-tooltip.top="'Hapus'"
                icon="pi pi-trash"
                text
                rounded
                severity="danger"
                aria-label="Hapus kategori"
                :loading="deletingId === data.id"
                @click="confirmDelete(data)"
              />
            </div>
          </template>
        </Column>
      </DataTable>
    </section>

    <CategoryFormDialog v-model:visible="dialogVisible" :category="editing" :parents="roots" @saved="load" />
  </div>
</template>
