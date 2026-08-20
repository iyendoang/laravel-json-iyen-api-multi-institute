<template>
  <form @submit.prevent="onSubmit" class="space-y-6">
    <!-- Data Pokok -->
    <div>
      <h3 class="mb-4 text-sm font-semibold">Data Pokok</h3>

      <!-- Logo Upload -->
      <div class="mb-4 flex items-start gap-4">
        <!-- Preview Logo -->
        <div class="relative">
          <img
            v-if="logoPreview"
            :src="logoPreview"
            alt="Logo"
            class="bg-background h-20 w-20 rounded-lg border object-contain p-1"
          />
          <div
            v-else
            class="bg-muted/30 flex h-20 w-20 items-center justify-center rounded-lg border border-dashed"
          >
            <ImageIcon class="text-muted-foreground/50 h-8 w-8" />
          </div>

          <!-- Remove button -->
          <button
            v-if="logoPreview"
            type="button"
            class="bg-destructive absolute -top-2 -right-2 rounded-full p-1 text-white shadow-sm hover:bg-red-600"
            @click="removeLogo"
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
            @change="handleLogoChange"
          />
          <Button
            type="button"
            variant="outline"
            size="sm"
            :disabled="formLoading"
            @click="fileInputRef?.click()"
          >
            <Upload class="mr-1.5 h-3.5 w-3.5" />
            {{ logoPreview ? 'Ganti Logo' : 'Upload Logo' }}
          </Button>
          <p class="text-muted-foreground mt-1 text-[10px]">Max 2MB, format: JPG, PNG, SVG</p>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <!-- NPSN -->
        <InputControl
          v-if="!isEdit"
          v-model="form.npsn"
          id="npsn"
          label="NPSN"
          type="text"
          placeholder="contoh: 20300101"
          :error="errors.npsn?.[0]"
          hint="Nomor Pokok Sekolah Nasional (10 digit)"
          :disabled="formLoading"
          maxlength="10"
          @blur="() => validateField('npsn')"
        />
        <InputControl
          v-else
          :model-value="institution?.npsn"
          id="npsn"
          label="NPSN"
          type="text"
          disabled
          hint="NPSN tidak dapat diubah"
        />

        <!-- NSM -->
        <InputControl
          v-model="form.nsm"
          id="nsm"
          label="NSM (Opsional)"
          type="text"
          placeholder="contoh: 111233020001"
          :error="errors.nsm?.[0]"
          hint="Nomor Statistik Madrasah (12 digit) - khusus madrasah"
          :disabled="formLoading"
          maxlength="12"
          @blur="() => validateField('nsm')"
        />

        <!-- Nama Institusi -->
        <InputControl
          v-model="form.name"
          id="name"
          label="Nama Institusi"
          type="text"
          placeholder="contoh: SD Negeri 1 Purwokerto"
          :error="errors.name?.[0]"
          :disabled="formLoading"
          @blur="() => validateField('name')"
        />

        <!-- Jenjang -->
        <SelectControl
          v-model="form.institution_level_id"
          name="institution_level_id"
          id="institution_level_id"
          label="Jenjang Lembaga"
          :options="levelOptions"
          :error="errors.institution_level_id?.[0]"
          placeholder="Pilih jenjang"
          :disabled="formLoading"
        />

        <!-- Status -->
        <SelectControl
          v-model="form.status"
          name="status"
          id="status"
          label="Status"
          :options="statusOptions"
          :error="errors.status?.[0]"
          placeholder="Pilih status"
          :disabled="formLoading"
        />

        <!-- Status Aktif (hanya untuk create) -->
        <SwitchControl
          v-if="!isEdit"
          v-model="form.is_active"
          label="Status Aktif"
          hint="Aktifkan institusi ini"
          :disabled="formLoading"
        />
      </div>
    </div>

    <!-- Alamat -->
    <div>
      <h3 class="mb-4 text-sm font-semibold">Alamat</h3>
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <!-- Alamat -->
        <div class="md:col-span-2">
          <InputControl
            v-model="form.address"
            id="address"
            label="Alamat"
            type="text"
            placeholder="contoh: Jl. Jenderal Sudirman No. 100"
            :error="errors.address?.[0]"
            :disabled="formLoading"
          />
        </div>

        <!-- Kelurahan/Desa -->
        <InputControl
          v-model="form.village"
          id="village"
          label="Kelurahan/Desa"
          type="text"
          placeholder="contoh: Purwokerto Lor"
          :error="errors.village?.[0]"
          :disabled="formLoading"
        />

        <!-- Kecamatan -->
        <InputControl
          v-model="form.sub_district"
          id="sub_district"
          label="Kecamatan"
          type="text"
          placeholder="contoh: Purwokerto Timur"
          :error="errors.sub_district?.[0]"
          :disabled="formLoading"
        />

        <!-- Kabupaten/Kota -->
        <InputControl
          v-model="form.district"
          id="district"
          label="Kabupaten/Kota"
          type="text"
          placeholder="contoh: Banyumas"
          :error="errors.district?.[0]"
          :disabled="formLoading"
        />

        <!-- Provinsi -->
        <InputControl
          v-model="form.province"
          id="province"
          label="Provinsi"
          type="text"
          placeholder="contoh: Jawa Tengah"
          :error="errors.province?.[0]"
          :disabled="formLoading"
        />

        <!-- Kode Pos -->
        <InputControl
          v-model="form.postal_code"
          id="postal_code"
          label="Kode Pos"
          type="text"
          placeholder="contoh: 53111"
          :error="errors.postal_code?.[0]"
          :disabled="formLoading"
          maxlength="10"
        />
      </div>
    </div>

    <!-- Kontak -->
    <div>
      <h3 class="mb-4 text-sm font-semibold">Kontak</h3>
      <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <!-- Telepon -->
        <InputControl
          v-model="form.phone"
          id="phone"
          label="Telepon"
          type="text"
          placeholder="contoh: 0281-631234"
          :error="errors.phone?.[0]"
          :disabled="formLoading"
        />

        <!-- Email -->
        <InputControl
          v-model="form.email"
          id="email"
          label="Email"
          type="email"
          placeholder="contoh: info@sekolah.id"
          :error="errors.email?.[0]"
          :disabled="formLoading"
        />

        <!-- Website -->
        <InputControl
          v-model="form.website"
          id="website"
          label="Website"
          type="text"
          placeholder="contoh: www.sekolah.id"
          :error="errors.website?.[0]"
          :disabled="formLoading"
        />
      </div>
    </div>

    <!-- Actions -->
    <div class="flex justify-end gap-2 border-t pt-4">
      <Button
        type="button"
        variant="outline"
        size="sm"
        :disabled="formLoading"
        @click="handleCancel"
      >
        Batal
      </Button>
      <Button type="submit" size="sm" :disabled="formLoading">
        <Loader2 v-if="formLoading" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
        {{ formLoading ? 'Menyimpan...' : 'Simpan' }}
      </Button>
    </div>
  </form>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import * as z from 'zod'
import { Loader2, ImageIcon, Upload, X } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import InputControl from '@/components/shared/input/input-control.vue'
import SelectControl from '@/components/shared/input/select-control.vue'
import SwitchControl from '@/components/shared/input/switch-control.vue'
import { useForm } from '@/composables/useForm'
import { institutionService } from '@/services/admin/institution.service'
import { institutionLevelService } from '@/services/admin/institution-level.service'
import type { CreateInstitutionData, Institution, OptionItem, UpdateInstitutionData } from '@/types'

const props = defineProps<{
  institution?: Institution | null
}>()

const emit = defineEmits<{
  (e: 'saved'): void
  (e: 'cancel'): void
}>()

const isEdit = computed(() => !!props.institution)

const levelOptions = ref<OptionItem[]>([])
const statusOptions: OptionItem[] = [
  { value: 'negeri', label: 'Negeri' },
  { value: 'swasta', label: 'Swasta' }
]

// Logo state
const fileInputRef = ref<HTMLInputElement | null>(null)
const logoFile = ref<File | null>(null)
const logoPreview = ref<string | null>(null)
const removeLogoFlag = ref(false)

// Zod Schema - npsn optional (karena edit mode tidak mengubah npsn)
const schema = z.object({
  npsn: z
    .string()
    .optional()
    .refine((val) => {
      // Jika create, npsn wajib
      if (!isEdit.value && !val) return false
      // Jika edit, npsn tidak perlu divalidasi
      if (isEdit.value) return true
      // Validasi format npsn
      return val.length === 10 && /^[0-9]+$/.test(val)
    }, 'NPSN harus 10 digit angka'),
  nsm: z
    .string()
    .optional()
    .refine((val) => !val || (val.length === 12 && /^[0-9]+$/.test(val)), {
      message: 'NSM harus 12 digit angka'
    }),
  name: z
    .string()
    .min(1, 'Nama institusi wajib diisi')
    .max(255, 'Nama institusi maksimal 255 karakter'),
  institution_level_id: z.string().min(1, 'Jenjang lembaga wajib dipilih'),
  status: z.enum(['negeri', 'swasta'], {
    errorMap: () => ({ message: 'Status wajib dipilih' })
  }),
  address: z.string().optional(),
  village: z.string().optional(),
  sub_district: z.string().optional(),
  district: z.string().optional(),
  province: z.string().optional(),
  postal_code: z.string().optional(),
  phone: z.string().optional(),
  email: z.string().email('Format email tidak valid').optional().or(z.literal('')),
  website: z.string().optional(),
  is_active: z.boolean().default(true)
})

const {
  form,
  errors,
  loading: formLoading,
  submit,
  validateField
} = useForm(
  {
    npsn: '',
    nsm: '',
    name: '',
    institution_level_id: '',
    status: 'negeri' as 'negeri' | 'swasta',
    address: '',
    village: '',
    sub_district: '',
    district: '',
    province: '',
    postal_code: '',
    phone: '',
    email: '',
    website: '',
    is_active: true
  },
  { schema, autoFocusError: true }
)

// Function untuk set form data
const setFormData = (institution: Institution) => {
  form.npsn = institution.npsn
  form.nsm = institution.nsm || ''
  form.name = institution.name
  form.institution_level_id = String(institution.institution_level_id)
  form.status = institution.status
  form.address = institution.address || ''
  form.village = institution.village || ''
  form.sub_district = institution.sub_district || ''
  form.district = institution.district || ''
  form.province = institution.province || ''
  form.postal_code = institution.postal_code || ''
  form.phone = institution.phone || ''
  form.email = institution.email || ''
  form.website = institution.website || ''
  form.is_active = institution.is_active

  // Set logo preview dari data existing
  if (institution.logo) {
    logoPreview.value = institution.logo
  }
}

// Watch institution prop untuk handle async loading
watch(
  () => props.institution,
  (newInstitution) => {
    if (newInstitution) {
      setFormData(newInstitution)
    }
  },
  { immediate: true }
)

// Load jenjang options
onMounted(async () => {
  const levels = await institutionLevelService.getAllInstitutionLevels()
  levelOptions.value = levels.map((level) => ({
    value: String(level.id),
    label: `${level.name} (${level.code})`
  }))
})

// Handle logo change
const handleLogoChange = (event: Event) => {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]

  if (file) {
    // Validasi tipe file
    const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/svg+xml']
    if (!allowedTypes.includes(file.type)) {
      alert('Format file tidak didukung. Gunakan JPG, PNG, atau SVG')
      return
    }

    // Validasi ukuran file (max 2MB)
    if (file.size > 2 * 1024 * 1024) {
      alert('Ukuran file maksimal 2MB')
      return
    }

    logoFile.value = file
    removeLogoFlag.value = false

    // Create preview URL
    const reader = new FileReader()
    reader.onload = (e) => {
      logoPreview.value = e.target?.result as string
    }
    reader.readAsDataURL(file)
  }
}

// Remove logo
const removeLogo = () => {
  logoFile.value = null
  logoPreview.value = null
  removeLogoFlag.value = true

  // Reset file input
  if (fileInputRef.value) {
    fileInputRef.value.value = ''
  }
}

// Submit handler
const onSubmit = () => {
  submit(
    async (values) => {
      if (isEdit.value && props.institution) {
        // Update
        const updateData: UpdateInstitutionData = {
          nsm: values.nsm?.trim() || null,
          name: values.name.trim(),
          institution_level_id: Number(values.institution_level_id),
          status: values.status,
          address: values.address?.trim() || undefined,
          village: values.village?.trim() || undefined,
          sub_district: values.sub_district?.trim() || undefined,
          district: values.district?.trim() || undefined,
          province: values.province?.trim() || undefined,
          postal_code: values.postal_code?.trim() || undefined,
          phone: values.phone?.trim() || undefined,
          email: values.email?.trim() || undefined,
          website: values.website?.trim() || undefined
        }

        // Tambahkan logo jika ada file baru
        if (logoFile.value) {
          updateData.logo = logoFile.value
        }

        // Tambahkan remove_logo jika user menghapus logo
        if (removeLogoFlag.value) {
          updateData.remove_logo = true
        }

        await institutionService.updateInstitution(props.institution.npsn, updateData)
      } else {
        // Create
        const createData: CreateInstitutionData = {
          npsn: values.npsn!.trim(),
          nsm: values.nsm?.trim() || null,
          name: values.name.trim(),
          institution_level_id: Number(values.institution_level_id),
          status: values.status,
          address: values.address?.trim() || undefined,
          village: values.village?.trim() || undefined,
          sub_district: values.sub_district?.trim() || undefined,
          district: values.district?.trim() || undefined,
          province: values.province?.trim() || undefined,
          postal_code: values.postal_code?.trim() || undefined,
          phone: values.phone?.trim() || undefined,
          email: values.email?.trim() || undefined,
          website: values.website?.trim() || undefined,
          is_active: values.is_active
        }

        // Tambahkan logo jika ada file
        if (logoFile.value) {
          createData.logo = logoFile.value
        }

        await institutionService.createInstitution(createData)
      }
    },
    {
      showSuccessToast: true,
      successMessage: isEdit.value ? 'Institusi berhasil diperbarui' : 'Institusi berhasil dibuat',
      showErrorToast: true,
      onSuccess: () => {
        emit('saved')
      }
    }
  )
}

const handleCancel = () => {
  emit('cancel')
}
</script>
