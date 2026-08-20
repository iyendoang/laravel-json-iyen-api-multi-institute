<!--resources/js/views/admin/institution-levels/partials/FormInstitutionLevelDialog.vue-->
<script setup lang="ts">
import { watch } from 'vue'
import * as z from 'zod'
import { Loader2, GraduationCap } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import InputControl from '@/components/shared/input/input-control.vue'
import SelectControl from '@/components/shared/input/select-control.vue'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle
} from '@/components/ui/dialog'
import { useForm } from '@/composables/useForm'
import { institutionLevelService } from '@/services/admin/institution-level.service'
import type { InstitutionLevel } from '@/types'

const props = defineProps<{
  open: boolean
  institutionLevel: InstitutionLevel | null
  loading?: boolean
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'saved'): void
}>()

// Options untuk ministry
const ministryOptions = [
  { value: 'kemendikbud', label: 'Kemendikbud' },
  { value: 'kemenag', label: 'Kemenag' }
]

// Zod Schema
const schema = z.object({
  code: z
    .string()
    .min(1, 'Kode jenjang wajib diisi')
    .max(50, 'Kode jenjang maksimal 50 karakter')
    .regex(/^[A-Za-z0-9]+$/, 'Hanya boleh huruf dan angka')
    .transform((val) => val.toUpperCase()),
  name: z
    .string()
    .min(1, 'Nama jenjang wajib diisi')
    .max(100, 'Nama jenjang maksimal 100 karakter'),
  ministry: z.enum(['kemendikbud', 'kemenag'], {
    errorMap: () => ({ message: 'Kementerian wajib dipilih' })
  })
})

const {
  form,
  errors,
  loading: formLoading,
  submit,
  reset,
  validateField
} = useForm(
  { code: '', name: '', ministry: 'kemendikbud' as 'kemendikbud' | 'kemenag' },
  { schema, autoFocusError: true }
)

// Reset form saat dialog dibuka
watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      reset()
      form.code = props.institutionLevel?.code || ''
      form.name = props.institutionLevel?.name || ''
      form.ministry = props.institutionLevel?.ministry || 'kemendikbud'
    }
  }
)

// Auto uppercase untuk code
watch(
  () => form.code,
  (val) => {
    if (val) {
      form.code = val.toUpperCase()
    }
  }
)

// Submit handler
const onSubmit = () => {
  submit(
    async (values) => {
      const payload = {
        code: values.code.trim().toUpperCase(),
        name: values.name.trim(),
        ministry: values.ministry
      }

      if (props.institutionLevel) {
        await institutionLevelService.updateInstitutionLevel(props.institutionLevel.id, payload)
      } else {
        await institutionLevelService.createInstitutionLevel(payload)
      }
    },
    {
      showSuccessToast: true,
      successMessage: 'Jenjang lembaga berhasil disimpan',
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
          <GraduationCap class="text-primary h-4 w-4" />
          {{ institutionLevel ? 'Edit Jenjang Lembaga' : 'Tambah Jenjang Lembaga' }}
        </DialogTitle>
        <DialogDescription>
          {{
            institutionLevel ? 'Perbarui data jenjang lembaga.' : 'Tambahkan jenjang lembaga baru.'
          }}
        </DialogDescription>
      </DialogHeader>

      <form @submit.prevent="onSubmit" class="space-y-4">
        <!-- Kode -->
        <InputControl
          v-model="form.code"
          id="code"
          label="Kode"
          type="text"
          placeholder="contoh: SD, SMP, SMA"
          :error="errors.code?.[0]"
          hint="Gunakan huruf kapital, contoh: SD, SMP, SMA"
          :disabled="props.loading || formLoading"
          @blur="() => validateField('code')"
        >
          <template #prefix>
            <GraduationCap class="text-muted-foreground/50 h-3.5 w-3.5" />
          </template>
        </InputControl>

        <!-- Nama -->
        <InputControl
          v-model="form.name"
          id="name"
          label="Nama Jenjang"
          type="text"
          placeholder="contoh: Sekolah Dasar"
          :error="errors.name?.[0]"
          :disabled="props.loading || formLoading"
          @blur="() => validateField('name')"
        />

        <!-- Ministry -->
        <SelectControl
          v-model="form.ministry"
          name="ministry"
          id="ministry"
          label="Kementerian"
          :options="ministryOptions"
          :error="errors.ministry?.[0]"
          hint="Pilih kementerian yang menaungi"
          :disabled="props.loading || formLoading"
          @blur="() => validateField('ministry')"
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
