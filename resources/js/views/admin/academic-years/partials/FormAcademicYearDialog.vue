<script setup lang="ts">
import { watch } from 'vue'
import * as z from 'zod'
import { Loader2, CalendarDays } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import InputControl from '@/components/shared/input/input-control.vue'
import SwitchControl from '@/components/shared/input/switch-control.vue'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle
} from '@/components/ui/dialog'
import { useForm } from '@/composables/useForm'
import { academicYearService } from '@/services/admin/academic-year.service'
import type { AcademicYear } from '@/types'

const props = defineProps<{
  open: boolean
  academicYear: AcademicYear | null
  loading?: boolean
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'saved'): void
}>()

// Zod Schema
const schema = z.object({
  code: z
    .string()
    .min(1, 'Kode wajib diisi')
    .max(50, 'Kode maksimal 50 karakter')
    .regex(
      /^[a-zA-Z0-9\/\-]+$/,
      'Hanya boleh huruf, angka, tanda hubung (-), dan garis miring (/)'
    ),
  name: z.string().min(1, 'Nama tahun akademik wajib diisi').max(255, 'Nama maksimal 255 karakter'),
  active: z.boolean().default(false)
})

const {
  form,
  errors,
  loading: formLoading,
  submit,
  reset,
  validateField
} = useForm({ code: '', name: '', active: false }, { schema, autoFocusError: true })

// Reset form saat dialog dibuka
watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      reset()
      form.code = props.academicYear?.code || ''
      form.name = props.academicYear?.name || ''
      form.active = props.academicYear?.active || false
    }
  }
)

// Submit handler
const onSubmit = () => {
  submit(
    async (values) => {
      const payload = {
        code: values.code.trim(),
        name: values.name.trim(),
        active: values.active
      }

      if (props.academicYear) {
        await academicYearService.updateAcademicYear(props.academicYear.id, payload)
      } else {
        await academicYearService.createAcademicYear(payload)
      }
    },
    {
      showSuccessToast: true,
      successMessage: 'Tahun akademik berhasil disimpan',
      showErrorToast: true,
      onSuccess: () => {
        emit('update:open', false)
        emit('saved')
      }
    }
  )
}
</script>

<template>
  <Dialog :open="open" @update:open="(v) => emit('update:open', v)">
    <DialogContent class="sm:max-w-md">
      <DialogHeader>
        <DialogTitle class="flex items-center gap-2">
          <CalendarDays class="text-primary h-4 w-4" />
          {{ academicYear ? 'Edit Tahun Akademik' : 'Tambah Tahun Akademik' }}
        </DialogTitle>
        <DialogDescription>
          {{ academicYear ? 'Perbarui data tahun akademik.' : 'Tambahkan tahun akademik baru.' }}
        </DialogDescription>
      </DialogHeader>

      <form @submit.prevent="onSubmit" class="space-y-4">
        <!-- Kode -->
        <InputControl
          v-model="form.code"
          id="code"
          label="Kode"
          type="text"
          placeholder="contoh: 2024/2025"
          :error="errors.code?.[0]"
          hint="Gunakan format tahun, contoh: 2024/2025"
          :disabled="props.loading || formLoading"
          @blur="() => validateField('code')"
        >
          <template #prefix>
            <CalendarDays class="text-muted-foreground/50 h-3.5 w-3.5" />
          </template>
        </InputControl>

        <!-- Nama -->
        <InputControl
          v-model="form.name"
          id="name"
          label="Nama Tahun Akademik"
          type="text"
          placeholder="contoh: Tahun Akademik 2024/2025"
          :error="errors.name?.[0]"
          :disabled="props.loading || formLoading"
          @blur="() => validateField('name')"
        />

        <!-- Active Switch -->
        <SwitchControl
          v-model="form.active"
          label="Status Aktif"
          hint="Aktifkan tahun akademik ini untuk digunakan"
          :disabled="props.loading || formLoading || props.academicYear?.active"
          :error="errors.active?.[0]"
        />

        <DialogFooter class="gap-2">
          <Button
            type="button"
            variant="outline"
            size="sm"
            :disabled="props.loading || formLoading"
            @click="emit('update:open', false)"
          >
            Batal
          </Button>
          <Button type="submit" size="sm" :disabled="props.loading || formLoading">
            <Loader2 v-if="props.loading || formLoading" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
            {{ props.loading || formLoading ? 'Menyimpan...' : 'Simpan' }}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
