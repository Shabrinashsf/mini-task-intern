import axios from 'axios'
import { useToast } from 'primevue/usetoast'
import { ref, watch } from 'vue'
import type { ApiErrorBody, FieldErrors } from '@/shared/types'

export interface ParsedApiError {
  status: number
  message: string
  fieldErrors: FieldErrors
}

const NETWORK_MESSAGE = 'Tidak dapat terhubung ke server. Periksa koneksi Anda atau pastikan backend sedang berjalan.'

export function parseApiError(error: unknown): ParsedApiError {
  if (!axios.isAxiosError(error)) {
    return { status: -1, message: 'Terjadi kesalahan yang tidak terduga.', fieldErrors: {} }
  }

  if (!error.response) {
    return { status: 0, message: NETWORK_MESSAGE, fieldErrors: {} }
  }

  const body = (error.response.data ?? {}) as ApiErrorBody
  const fieldErrors = Object.fromEntries(
    Object.entries(body.errors ?? {}).map(([field, messages]) => [field, messages[0] ?? '']),
  )

  return {
    status: error.response.status,
    message: body.message ?? 'Terjadi kesalahan pada server. Silakan coba lagi.',
    fieldErrors,
  }
}

function summaryFor(status: number): string {
  if (status === 0) return 'Koneksi gagal'
  if (status === 401) return 'Sesi berakhir'
  if (status === 404) return 'Tidak ditemukan'
  if (status === 409) return 'Tidak dapat diproses'
  if (status === 422) return 'Periksa kembali isian'
  if (status === 429) return 'Terlalu banyak percobaan'
  return 'Terjadi kesalahan'
}

export function useApiError() {
  const toast = useToast()
  const fieldErrors = ref<FieldErrors>({})

  function clearErrors(): void {
    fieldErrors.value = {}
  }

  function clearFieldErrorsOnChange(fields: Record<string, () => unknown>): void {
    for (const [field, source] of Object.entries(fields)) {
      watch(source, () => {
        if (field in fieldErrors.value) {
          const { [field]: _removed, ...rest } = fieldErrors.value
          fieldErrors.value = rest
        }
      })
    }
  }

  function handleError(error: unknown): ParsedApiError {
    const parsed = parseApiError(error)
    fieldErrors.value = parsed.fieldErrors

    toast.add({
      severity: [401, 409, 422, 429].includes(parsed.status) ? 'warn' : 'error',
      summary: summaryFor(parsed.status),
      detail: parsed.message,
      life: 5000,
    })

    return parsed
  }

  return { fieldErrors, clearErrors, clearFieldErrorsOnChange, handleError }
}
