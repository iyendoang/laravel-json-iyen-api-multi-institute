<script setup lang="ts">
import { watch, ref, onMounted, computed } from 'vue'
import * as z from 'zod'
import { Loader2, UserCircle, Upload, X } from 'lucide-vue-next'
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
import { institutionHeadmasterService } from '@/services/admin/institution-headmaster.service'
import { optionService } from '@/services/admin/option.service'
import type { InstitutionHeadmaster, OptionItem } from '@/types'

const props = defineProps<{
  open: boolean
  headmaster: InstitutionHeadmaster | null
  fixedInstitutionNpsn?: string
  headmasters?: InstitutionHeadmaster[]
  loading?: boolean
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'saved'): void
}>()

// Options
const academicYearOptions = ref<OptionItem[]>([])
const institutionOptions = ref<OptionItem[]>([])

// Signature state
const fileInputRef = ref<HTMLInputElement | null>(null)
const signatureFile = ref<File | null>(null)
const signaturePreview = ref<string | null>(null)
const removeSignatureFlag = ref(false)

// Mode: tab (fixed) atau table (pilih institusi)
const isTabMode = computed(() => !!props.fixedInstitutionNpsn)

// Computed: tahun akademik yang tersedia (belum dipakai) untuk create mode
const availableAcademicYearOptions = computed(() => {
  if (props.headmaster) {
    // Edit mode: tampilkan semua tahun (karena tahun sekarang juga perlu tampil)
    return academicYearSelectOptions.value
  }

  // Create mode: filter tahun yang sudah dipakai untuk institusi yang dipilih
  const usedYearIds = new Set(
    (props.headmasters || [])
      .filter((h) => {
        // Filter berdasarkan institusi
        if (isTabMode.value) {
          // Tab mode: semua headmasters untuk institusi ini
          return true
        } else {
          // Table mode: filter berdasarkan institusi yang dipilih
          return h.institution_npsn === form.institution_npsn
        }
      })
      .map((h) => h.academic_year_id)
  )

  return academicYearSelectOptions.value.filter((year) => !usedYearIds.has(year.value))
})

// Computed untuk select options (gunakan meta.id sebagai value)
const academicYearSelectOptions = computed(() => {
  return academicYearOptions.value.map((year) => ({
    value: year.meta?.id || year.value,
    label: year.meta?.name || year.label
  }))
})

// Zod Schema
const schema = z.object({
  institution_npsn: z.string().min(1, 'Institusi wajib dipilih'),
  academic_year_id: z.string().min(1, 'Tahun akademik wajib dipilih'),
  name: z
    .string()
    .min(1, 'Nama kepala sekolah wajib diisi')
    .max(100, 'Nama kepala sekolah maksimal 100 karakter'),
  nip: z
    .string()
    .optional()
    .refine((val) => !val || /^[0-9]+$/.test(val), {
      message: 'NIP hanya boleh berisi angka'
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
  {
    institution_npsn: '',
    academic_year_id: '',
    name: '',
    nip: ''
  },
  { schema, autoFocusError: true }
)

// Load options
onMounted(async () => {
  try {
    // Load academic years selalu
    academicYearOptions.value = await optionService.getAllAcademicYears()

    // Load institutions hanya jika table mode (tidak fixed)
    if (!isTabMode.value) {
      institutionOptions.value = await optionService.getInstitutionOptions()
    }
  } catch (error) {
    console.warn('Load options error:', error)
  }
})

// Reset form saat dialog dibuka
watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      reset()
      signatureFile.value = null
      signaturePreview.value = null
      removeSignatureFlag.value = false

      // Set institution_npsn dari props jika tab mode
      if (isTabMode.value && props.fixedInstitutionNpsn) {
        form.institution_npsn = props.fixedInstitutionNpsn
      }

      if (props.headmaster) {
        // Edit mode
        form.institution_npsn = props.headmaster.institution_npsn
        form.academic_year_id = props.headmaster.academic_year_id
        form.name = props.headmaster.name
        form.nip = props.headmaster.nip || ''

        // Set signature preview
        if (props.headmaster.signature) {
          signaturePreview.value = props.headmaster.signature
        }
      } else {
        // Create mode - reset academic year
        form.academic_year_id = ''

        // Set default academic year aktif
        setDefaultAcademicYear()
      }
    }
  }
)

// Watch institution_npsn untuk table mode (reset academic year saat ganti institusi)
watch(
  () => form.institution_npsn,
  () => {
    if (!isTabMode.value && !props.headmaster) {
      form.academic_year_id = ''
      setDefaultAcademicYear()
    }
  }
)

// Set default academic year
const setDefaultAcademicYear = () => {
  const availableYears = availableAcademicYearOptions.value

  if (availableYears.length === 0) {
    return
  }

  // Pilih tahun aktif jika tersedia
  const activeYear = academicYearOptions.value.find(
    (year) =>
      year.meta?.active && availableYears.some((av) => av.value === (year.meta?.id || year.value))
  )

  if (activeYear?.meta) {
    form.academic_year_id = activeYear.meta.id
  } else {
    // Fallback ke tahun pertama yang tersedia
    form.academic_year_id = availableYears[0].value
  }
}

// Handle signature change
const handleSignatureChange = (event: Event) => {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]

  if (file) {
    const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/svg+xml']
    if (!allowedTypes.includes(file.type)) {
      alert('Format file tidak didukung. Gunakan JPG, PNG, atau SVG')
      return
    }

    if (file.size > 2 * 1024 * 1024) {
      alert('Ukuran file maksimal 2MB')
      return
    }

    signatureFile.value = file
    removeSignatureFlag.value = false

    const reader = new FileReader()
    reader.onload = (e) => {
      signaturePreview.value = e.target?.result as string
    }
    reader.readAsDataURL(file)
  }
}

// Remove signature
const removeSignature = () => {
  signatureFile.value = null
  signaturePreview.value = null
  removeSignatureFlag.value = true

  if (fileInputRef.value) {
    fileInputRef.value.value = ''
  }
}

// Submit handler
const onSubmit = () => {
  submit(
    async (values) => {
      if (props.headmaster) {
        // Update - tidak mengubah institution_npsn dan academic_year_id
        const updateData: any = {
          name: values.name.trim(),
          nip: values.nip?.trim() || null
        }

        if (signatureFile.value) {
          updateData.signature = signatureFile.value
        }

        if (removeSignatureFlag.value) {
          updateData.remove_signature = true
        }

        await institutionHeadmasterService.updateInstitutionHeadmaster(
          props.headmaster.id,
          updateData
        )
      } else {
        // Create
        const createData: any = {
          institution_npsn: isTabMode.value ? props.fixedInstitutionNpsn : values.institution_npsn,
          academic_year_id: values.academic_year_id,
          name: values.name.trim(),
          nip: values.nip?.trim() || null
        }

        if (signatureFile.value) {
          createData.signature = signatureFile.value
        }

        await institutionHeadmasterService.createInstitutionHeadmaster(createData)
      }
    },
    {
      showSuccessToast: true,
      successMessage: 'Kepala sekolah berhasil disimpan',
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
    <DialogContent class="sm:max-w-lg">
      <DialogHeader>
        <DialogTitle class="flex items-center gap-2">
          <UserCircle class="text-primary h-4 w-4" />
          {{ headmaster ? 'Edit Kepala Sekolah' : 'Tambah Kepala Sekolah' }}
        </DialogTitle>
        <DialogDescription>
          {{
            headmaster
              ? 'Perbarui data kepala sekolah.'
              : 'Tambahkan kepala sekolah untuk tahun akademik.'
          }}
        </DialogDescription>
      </DialogHeader>

      <form @submit.prevent="onSubmit" class="space-y-4">
        <!-- Institusi (hanya untuk table mode dan create) -->
        <SelectControl
          v-if="!isTabMode && !headmaster"
          v-model="form.institution_npsn"
          name="institution_npsn"
          id="institution_npsn"
          label="Institusi"
          :options="institutionOptions"
          :error="errors.institution_npsn?.[0]"
          placeholder="Pilih institusi"
          :disabled="props.loading || formLoading"
        />

        <!-- Tahun Akademik -->
        <SelectControl
          v-model="form.academic_year_id"
          name="academic_year_id"
          id="academic_year_id"
          label="Tahun Akademik"
          :options="headmaster ? academicYearSelectOptions : availableAcademicYearOptions"
          :error="errors.academic_year_id?.[0]"
          :placeholder="headmaster ? undefined : 'Pilih tahun akademik'"
          :disabled="props.loading || formLoading || !!headmaster"
          :hint="headmaster ? 'Tahun akademik tidak dapat diubah' : undefined"
        />

        <!-- Nama Kepala Sekolah -->
        <InputControl
          v-model="form.name"
          id="name"
          label="Nama Kepala Sekolah"
          type="text"
          placeholder="contoh: Drs. Budi Santoso"
          :error="errors.name?.[0]"
          :disabled="props.loading || formLoading"
          @blur="() => validateField('name')"
        >
          <template #prefix>
            <UserCircle class="text-muted-foreground/50 h-3.5 w-3.5" />
          </template>
        </InputControl>

        <!-- NIP -->
        <InputControl
          v-model="form.nip"
          id="nip"
          label="NIP"
          type="text"
          placeholder="contoh: 197001012000011001"
          :error="errors.nip?.[0]"
          hint="Nomor Induk Pegawai (opsional)"
          :disabled="props.loading || formLoading"
          maxlength="30"
          @blur="() => validateField('nip')"
        />

        <!-- Upload Tanda Tangan -->
        <div>
          <label class="text-sm leading-none font-medium">Tanda Tangan</label>

          <div class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-start">
            <!-- Preview Signature -->
            <div class="relative w-fit">
              <img
                v-if="signaturePreview"
                :src="signaturePreview"
                alt="Tanda Tangan"
                class="bg-background h-16 w-32 rounded-lg border object-contain p-1"
              />
              <div
                v-else
                class="bg-muted/30 flex h-16 w-32 items-center justify-center rounded-lg border border-dashed"
              >
                <Upload class="text-muted-foreground/50 h-5 w-5" />
              </div>

              <!-- Remove button -->
              <button
                v-if="signaturePreview"
                type="button"
                class="bg-destructive absolute -top-2 -right-2 rounded-full p-1 text-white shadow-sm hover:bg-red-600"
                @click="removeSignature"
              >
                <X class="h-3 w-3" />
              </button>
            </div>

            <!-- Upload button -->
            <div>
              <input
                ref="fileInputRef"
                type="file"
                accept="image/jpeg,image/png,image/jpg,image/svg+xml"
                class="hidden"
                @change="handleSignatureChange"
              />
              <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="props.loading || formLoading"
                @click="fileInputRef?.click()"
              >
                <Upload class="mr-1.5 h-3.5 w-3.5" />
                {{ signaturePreview ? 'Ganti TTD' : 'Upload TTD' }}
              </Button>
              <p class="text-muted-foreground mt-1 text-[10px]">Max 2MB, format: JPG, PNG, SVG</p>
            </div>
          </div>
        </div>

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
