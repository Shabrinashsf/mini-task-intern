<script setup lang="ts">
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputNumber from 'primevue/inputnumber'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'
import Select from 'primevue/select'
import SelectButton from 'primevue/selectbutton'
import Textarea from 'primevue/textarea'
import { useToast } from 'primevue/usetoast'
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { useApiError } from '@/composables/useApiError'
import { toCategoryOptions } from '@/features/categories/options'
import type { Category } from '@/features/categories/types'
import ProductImage from '@/shared/components/ProductImage.vue'
import { productsApi } from '../api'
import { PRODUCT_STATUSES, type Product, type ProductStatus } from '../types'

const MAX_IMAGE_BYTES = 2 * 1024 * 1024
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp']

const props = defineProps<{ product: Product | null; categories: Category[] }>()
const categoryOptions = computed(() => toCategoryOptions(props.categories))
const visible = defineModel<boolean>('visible', { required: true })
const emit = defineEmits<{ saved: [product: Product] }>()

const toast = useToast()
const { fieldErrors, clearErrors, clearFieldErrorsOnChange, handleError } = useApiError()

const form = reactive({
  name: '',
  categoryId: null as number | null,
  price: null as number | null,
  stock: null as number | null,
  status: 'draft' as ProductStatus,
  description: '',
})

clearFieldErrorsOnChange({
  name: () => form.name,
  category_id: () => form.categoryId,
  price: () => form.price,
  stock: () => form.stock,
  status: () => form.status,
  description: () => form.description,
})
const imageFile = ref<File | null>(null)
const previewUrl = ref<string | null>(null)
const removeExisting = ref(false)
const fileInput = ref<HTMLInputElement | null>(null)
const saving = ref(false)

const isEdit = computed(() => props.product !== null)
const statusOptions = PRODUCT_STATUSES.map(({ value, label }) => ({ value, label }))
const displayedImage = computed(() => {
  if (previewUrl.value) return previewUrl.value
  if (!removeExisting.value) return props.product?.image_url ?? null
  return null
})

function revokePreview(): void {
  if (previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = null
  }
}

watch(visible, (open) => {
  if (!open) {
    revokePreview()
    return
  }
  clearErrors()
  revokePreview()
  imageFile.value = null
  removeExisting.value = false
  form.name = props.product?.name ?? ''
  form.categoryId = props.product?.category_id ?? null
  form.price = props.product?.price ?? null
  form.stock = props.product?.stock ?? 0
  form.status = props.product?.status ?? 'draft'
  form.description = props.product?.description ?? ''
})

onBeforeUnmount(revokePreview)

function pickImage(): void {
  fileInput.value?.click()
}

function onFileChange(event: Event): void {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return

  const { image, ...rest } = fieldErrors.value
  fieldErrors.value = rest

  if (!ALLOWED_TYPES.includes(file.type)) {
    fieldErrors.value = { ...rest, image: 'Gambar harus berformat JPG, PNG, atau WEBP.' }
    return
  }
  if (file.size > MAX_IMAGE_BYTES) {
    fieldErrors.value = { ...rest, image: 'Ukuran gambar maksimal 2 MB.' }
    return
  }

  revokePreview()
  imageFile.value = file
  previewUrl.value = URL.createObjectURL(file)
}

function removeImage(): void {
  revokePreview()
  imageFile.value = null
  removeExisting.value = true
}

function validate(): boolean {
  const errors: Record<string, string> = {}
  const name = form.name.trim()
  if (!name) errors.name = 'Nama wajib diisi.'
  else if (name.length < 3) errors.name = 'Nama minimal 3 karakter.'
  if (!form.categoryId) errors.category_id = 'Kategori wajib dipilih.'
  if (form.price === null) errors.price = 'Harga wajib diisi.'
  if (form.stock === null) errors.stock = 'Stok wajib diisi.'
  fieldErrors.value = errors
  return Object.keys(errors).length === 0
}

function buildPayload(): FormData {
  const data = new FormData()
  data.append('name', form.name.trim())
  data.append('category_id', String(form.categoryId))
  data.append('price', String(form.price))
  data.append('stock', String(form.stock))
  data.append('status', form.status)
  data.append('description', form.description.trim())
  if (imageFile.value) {
    data.append('image', imageFile.value)
  } else if (removeExisting.value) {
    data.append('remove_image', '1')
  }
  return data
}

async function submit(): Promise<void> {
  clearErrors()
  if (!validate()) return

  saving.value = true
  try {
    const payload = buildPayload()
    const saved = props.product
      ? await productsApi.update(props.product.id, payload)
      : await productsApi.create(payload)
    toast.add({
      severity: 'success',
      summary: isEdit.value ? 'Produk diperbarui' : 'Produk ditambahkan',
      detail: `${saved.name} (${saved.status_label})`,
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
    :header="isEdit ? 'Ubah Produk' : 'Tambah Produk'"
    :style="{ width: '52rem' }"
    :breakpoints="{ '900px': '94vw' }"
    :closable="!saving"
  >
    <Message v-if="!categories.length" severity="warn" class="mb-4" :closable="false">
      Belum ada kategori. Tambahkan kategori terlebih dahulu di menu Kategori.
    </Message>

    <form id="product-form" class="grid gap-6 md:grid-cols-[15rem_1fr]" novalidate @submit.prevent="submit">
      <div class="flex flex-col gap-3">
        <span class="text-sm font-semibold text-slate-700">Gambar produk</span>
        <div class="aspect-square overflow-hidden rounded-2xl border border-slate-200">
          <ProductImage :src="displayedImage" :alt="form.name || 'Pratinjau gambar produk'" icon-size="text-4xl" />
        </div>
        <input
          ref="fileInput"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          class="hidden"
          data-testid="image-input"
          @change="onFileChange"
        />
        <div class="flex gap-2">
          <Button
            type="button"
            :label="displayedImage ? 'Ganti' : 'Pilih gambar'"
            icon="pi pi-image"
            size="small"
            outlined
            class="flex-1"
            @click="pickImage"
          />
          <Button
            v-if="displayedImage"
            v-tooltip.top="'Hapus gambar'"
            type="button"
            icon="pi pi-trash"
            size="small"
            severity="danger"
            outlined
            aria-label="Hapus gambar"
            @click="removeImage"
          />
        </div>
        <small v-if="fieldErrors.image" class="text-red-600">{{ fieldErrors.image }}</small>
        <small v-else class="text-slate-400">JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
      </div>

      <div class="grid gap-5 sm:grid-cols-2">
        <div class="flex flex-col gap-2 sm:col-span-2">
          <label for="product-name" class="text-sm font-semibold text-slate-700">Nama produk <span class="text-brand">*</span></label>
          <InputText
            id="product-name"
            v-model="form.name"
            maxlength="150"
            placeholder="Contoh: Atap Baja Ringan Spandek"
            :invalid="!!fieldErrors.name"
            fluid
          />
          <small v-if="fieldErrors.name" class="text-red-600">{{ fieldErrors.name }}</small>
        </div>

        <div class="flex flex-col gap-2">
          <label for="product-category" class="text-sm font-semibold text-slate-700">Kategori <span class="text-brand">*</span></label>
          <Select
            v-model="form.categoryId"
            input-id="product-category"
            :options="categoryOptions"
            option-label="label"
            option-value="id"
            placeholder="Pilih kategori"
            :invalid="!!fieldErrors.category_id"
            filter
            fluid
          />
          <small v-if="fieldErrors.category_id" class="text-red-600">{{ fieldErrors.category_id }}</small>
        </div>

        <div class="flex flex-col gap-2">
          <label for="product-price" class="text-sm font-semibold text-slate-700">Harga <span class="text-brand">*</span></label>
          <InputNumber
            v-model="form.price"
            input-id="product-price"
            mode="currency"
            currency="IDR"
            locale="id-ID"
            :min-fraction-digits="0"
            :max-fraction-digits="0"
            :min="0"
            :max="999999999999"
            placeholder="Rp 0"
            :invalid="!!fieldErrors.price"
            fluid
          />
          <small v-if="fieldErrors.price" class="text-red-600">{{ fieldErrors.price }}</small>
        </div>

        <div class="flex flex-col gap-2">
          <label for="product-stock" class="text-sm font-semibold text-slate-700">Stok <span class="text-brand">*</span></label>
          <InputNumber
            v-model="form.stock"
            input-id="product-stock"
            locale="id-ID"
            :min="0"
            :max="1000000"
            show-buttons
            :invalid="!!fieldErrors.stock"
            fluid
          />
          <small v-if="fieldErrors.stock" class="text-red-600">{{ fieldErrors.stock }}</small>
        </div>

        <div class="flex flex-col gap-2">
          <span class="text-sm font-semibold text-slate-700">Status <span class="text-brand">*</span></span>
          <SelectButton
            v-model="form.status"
            :options="statusOptions"
            option-label="label"
            option-value="value"
            :allow-empty="false"
            :invalid="!!fieldErrors.status"
            aria-label="Status publikasi"
          />
          <small v-if="fieldErrors.status" class="text-red-600">{{ fieldErrors.status }}</small>
          <small v-else class="text-slate-400">Hanya status Published yang tampil di katalog.</small>
        </div>

        <div class="flex flex-col gap-2 sm:col-span-2">
          <label for="product-description" class="text-sm font-semibold text-slate-700">Deskripsi</label>
          <Textarea
            id="product-description"
            v-model="form.description"
            rows="4"
            maxlength="5000"
            placeholder="Spesifikasi, ukuran, dan keunggulan produk"
            :invalid="!!fieldErrors.description"
            auto-resize
            fluid
          />
          <small v-if="fieldErrors.description" class="text-red-600">{{ fieldErrors.description }}</small>
        </div>
      </div>
    </form>

    <template #footer>
      <Button label="Batal" severity="secondary" text :disabled="saving" @click="visible = false" />
      <Button
        type="submit"
        form="product-form"
        label="Simpan"
        icon="pi pi-check"
        :loading="saving"
        :disabled="!categories.length"
      />
    </template>
  </Dialog>
</template>
