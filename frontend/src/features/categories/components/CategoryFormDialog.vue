<script setup lang="ts">
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Textarea from 'primevue/textarea'
import { useToast } from 'primevue/usetoast'
import { computed, reactive, ref, watch } from 'vue'
import { useApiError } from '@/composables/useApiError'
import { categoriesApi } from '../api'
import type { Category } from '../types'

const props = defineProps<{ category: Category | null; parents: Category[] }>()
const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ saved: [category: Category] }>()

const toast = useToast()
const { fieldErrors, clearErrors, clearFieldErrorsOnChange, handleError } = useApiError()

const form = reactive({ name: '', description: '', parentId: null as number | null })

clearFieldErrorsOnChange({
  name: () => form.name,
  description: () => form.description,
  parent_id: () => form.parentId,
})
const saving = ref(false)
const isEdit = computed(() => props.category !== null)
const hasChildren = computed(() => (props.category?.children_count ?? 0) > 0)
const parentOptions = computed(() => props.parents.filter((parent) => parent.id !== props.category?.id))

watch(visible, (open) => {
  if (!open) return
  clearErrors()
  form.name = props.category?.name ?? ''
  form.description = props.category?.description ?? ''
  form.parentId = props.category?.parent_id ?? null
})

function validate(): boolean {
  const name = form.name.trim()
  const errors: Record<string, string> = {}
  if (!name) errors.name = 'Nama wajib diisi.'
  else if (name.length < 2) errors.name = 'Nama minimal 2 karakter.'
  else if (name.length > 100) errors.name = 'Nama maksimal 100 karakter.'
  if (form.description.length > 1000) errors.description = 'Deskripsi maksimal 1000 karakter.'
  fieldErrors.value = errors
  return Object.keys(errors).length === 0
}

async function submit(): Promise<void> {
  clearErrors()
  if (!validate()) return

  const payload = { name: form.name.trim(), description: form.description.trim() || null, parent_id: form.parentId }
  saving.value = true
  try {
    const saved = props.category
      ? await categoriesApi.update(props.category.id, payload)
      : await categoriesApi.create(payload)
    toast.add({
      severity: 'success',
      summary: isEdit.value ? 'Kategori diperbarui' : 'Kategori ditambahkan',
      detail: saved.name,
      life: 3000,
    })
    emit('saved', saved)
    visible.value = false
  } catch (error) {
    handleError(error)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Dialog
    v-model:visible="visible"
    modal
    :header="isEdit ? 'Ubah Kategori' : 'Tambah Kategori'"
    :style="{ width: '32rem' }"
    :breakpoints="{ '640px': '94vw' }"
    :closable="!saving"
  >
    <form id="category-form" class="flex flex-col gap-5" novalidate @submit.prevent="submit">
      <div class="flex flex-col gap-2">
        <label for="category-name" class="text-sm font-semibold text-slate-700">Nama kategori <span class="text-brand">*</span></label>
        <InputText
          id="category-name"
          v-model="form.name"
          placeholder="Contoh: Roofing & Walling"
          maxlength="100"
          :invalid="!!fieldErrors.name"
          fluid
          autofocus
        />
        <small v-if="fieldErrors.name" class="text-red-600">{{ fieldErrors.name }}</small>
      </div>
      <div class="flex flex-col gap-2">
        <label for="category-parent" class="text-sm font-semibold text-slate-700">Kategori induk</label>
        <Select
          v-model="form.parentId"
          input-id="category-parent"
          :options="parentOptions"
          option-label="name"
          option-value="id"
          placeholder="Tidak ada (kategori utama)"
          :disabled="hasChildren"
          :invalid="!!fieldErrors.parent_id"
          show-clear
          fluid
        />
        <small v-if="hasChildren" class="text-slate-500">Kategori ini memiliki subkategori, jadi tidak bisa dijadikan subkategori.</small>
        <small v-if="fieldErrors.parent_id" class="text-red-600">{{ fieldErrors.parent_id }}</small>
      </div>
      <div class="flex flex-col gap-2">
        <label for="category-description" class="text-sm font-semibold text-slate-700">Deskripsi</label>
        <Textarea
          id="category-description"
          v-model="form.description"
          rows="4"
          maxlength="1000"
          placeholder="Jelaskan jenis produk dalam kategori ini"
          :invalid="!!fieldErrors.description"
          auto-resize
          fluid
        />
        <small v-if="fieldErrors.description" class="text-red-600">{{ fieldErrors.description }}</small>
      </div>
    </form>

    <template #footer>
      <Button label="Batal" severity="secondary" text :disabled="saving" @click="visible = false" />
      <Button type="submit" form="category-form" label="Simpan" icon="pi pi-check" :loading="saving" />
    </template>
  </Dialog>
</template>
