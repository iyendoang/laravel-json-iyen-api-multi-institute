<!-- resources/js/views/admin/users/partials/FormUser.vue -->
<template>
  <form @submit.prevent="onSubmit" class="space-y-6">
    <!-- Avatar -->
    <section>
      <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold">
        <UserCircle class="text-primary h-4 w-4" />
        Avatar
      </h3>
      <div class="flex items-center gap-4">
        <img
          :src="
            previewAvatar ||
            currentAvatar ||
            'https://ui-avatars.com/api/?name=User&background=6366f1&color=fff&size=128'
          "
          alt="Avatar"
          class="ring-border/40 h-16 w-16 rounded-full object-cover ring-2"
        />
        <div class="space-y-1.5">
          <label
            class="border-border/40 hover:bg-muted/40 inline-flex cursor-pointer items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-medium transition-colors"
          >
            <Upload class="h-3.5 w-3.5" />
            {{ previewAvatar || currentAvatar ? 'Ganti Avatar' : 'Upload Avatar' }}
            <input
              type="file"
              accept="image/jpeg,image/png,image/gif,image/webp"
              class="hidden"
              @change="handleAvatarChange"
            />
          </label>
          <button
            v-if="previewAvatar || currentAvatar"
            type="button"
            class="text-destructive text-[10px] hover:underline"
            @click="removeAvatar"
          >
            Hapus Avatar
          </button>
          <p class="text-muted-foreground text-[10px]">Max 2MB (JPEG, PNG, WebP)</p>
        </div>
      </div>
    </section>

    <div class="border-border/40 border-t"></div>

    <!-- Informasi Dasar -->
    <section>
      <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold">
        <Info class="text-primary h-4 w-4" />
        Informasi Dasar
      </h3>
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <InputControl
          v-model="form.name"
          id="name"
          label="Nama Lengkap"
          type="text"
          placeholder="John Doe"
          :error="errors.name?.[0]"
          :disabled="formLoading"
          @blur="() => validateField('name')"
        >
          <template #prefix>
            <User class="text-muted-foreground/50 h-3.5 w-3.5" />
          </template>
        </InputControl>

        <InputControl
          v-model="form.email"
          id="email"
          label="Email"
          type="email"
          placeholder="john@example.com"
          :error="errors.email?.[0]"
          :disabled="formLoading"
          @blur="() => validateField('email')"
        >
          <template #prefix>
            <Mail class="text-muted-foreground/50 h-3.5 w-3.5" />
          </template>
        </InputControl>

        <InputControl
          v-model="form.phone"
          id="phone"
          label="Nomor Telepon"
          type="text"
          placeholder="08123456789"
          :error="errors.phone?.[0]"
          :disabled="formLoading"
        >
          <template #prefix>
            <Phone class="text-muted-foreground/50 h-3.5 w-3.5" />
          </template>
        </InputControl>

        <SelectControl
          v-model="form.role"
          name="role"
          label="Role"
          :options="roleOptions"
          placeholder="Pilih role"
          :error="errors.role?.[0]"
          :disabled="formLoading"
        />
      </div>
    </section>

    <div class="border-border/40 border-t"></div>

    <!-- Institusi -->
    <section v-if="form.role && form.role !== 'super-admin'">
      <div class="mb-4 flex items-center justify-between">
        <h3 class="flex items-center gap-2 text-sm font-semibold">
          <School class="text-primary h-4 w-4" />
          Institusi
        </h3>
        <span class="text-muted-foreground text-[10px]">
          {{ selectedInstitutions.length }} dipilih
        </span>
      </div>

      <!-- Search -->
      <div class="relative mb-3">
        <Search
          class="text-muted-foreground/50 absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2"
        />
        <input
          v-model="institutionSearch"
          type="text"
          placeholder="Cari institusi..."
          class="border-border/50 bg-muted/20 focus:border-primary/40 focus:bg-background focus:ring-ring h-8 w-full rounded-md border pr-3 pl-8 text-xs transition-all focus:ring-1 focus:outline-none"
        />
      </div>

      <!-- Institution List -->
      <div class="max-h-56 space-y-1.5 overflow-y-auto rounded-md border p-1.5">
        <div
          v-for="institution in filteredInstitutionOptions"
          :key="institution.value"
          class="flex cursor-pointer items-center gap-2 rounded-lg border p-2.5 transition-colors"
          :class="
            selectedInstitutions.includes(institution.value)
              ? 'border-primary/50 bg-primary/5'
              : 'border-border/40 hover:bg-muted/30'
          "
          @click="toggleInstitution(institution.value)"
        >
          <input
            type="checkbox"
            :checked="selectedInstitutions.includes(institution.value)"
            class="border-border/40 h-4 w-4 rounded"
            @change="toggleInstitution(institution.value)"
          />
          <div class="flex-1">
            <div class="text-xs font-medium">{{ institution.label }}</div>
            <div class="text-muted-foreground font-mono text-[10px]">
              {{ institution.value }}
            </div>
          </div>
          <Badge
            v-if="primaryInstitution === institution.value"
            variant="default"
            class="text-[9px]"
          >
            Primary
          </Badge>
          <Button
            v-else-if="selectedInstitutions.includes(institution.value)"
            type="button"
            variant="ghost"
            size="sm"
            class="h-6 text-[10px]"
            @click.stop="setPrimaryInstitution(institution.value)"
          >
            Jadikan Primary
          </Button>
        </div>

        <!-- Empty search -->
        <div v-if="filteredInstitutionOptions.length === 0" class="py-6 text-center">
          <School class="text-muted-foreground/50 mx-auto mb-2 h-6 w-6" />
          <p class="text-muted-foreground text-xs">
            {{ institutionSearch ? 'Institusi tidak ditemukan' : 'Tidak ada institusi tersedia' }}
          </p>
        </div>
      </div>
    </section>

    <div class="border-border/40 border-t"></div>

    <!-- Password -->
    <section>
      <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold">
        <Lock class="text-primary h-4 w-4" />
        Password
      </h3>
      <InputControl
        v-model="form.password"
        id="password"
        label="Password"
        type="password"
        placeholder="••••••••"
        :error="errors.password?.[0]"
        :hint="isEdit ? 'Kosongkan jika tidak ingin mengubah password' : 'Minimal 8 karakter'"
        :disabled="formLoading"
        @blur="() => validateField('password')"
      >
        <template #prefix>
          <Lock class="text-muted-foreground/50 h-3.5 w-3.5" />
        </template>
      </InputControl>
    </section>

    <div class="border-border/40 border-t"></div>

    <!-- Bio -->
    <section>
      <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold">
        <FileText class="text-primary h-4 w-4" />
        Bio
      </h3>
      <TextareaControl
        v-model="form.bio"
        id="bio"
        label="Bio"
        placeholder="Ceritakan tentang user ini"
        :error="errors.bio?.[0]"
        :disabled="formLoading"
        hint="Maksimal 500 karakter"
      />
    </section>

    <div class="border-border/40 border-t"></div>

    <!-- Alamat -->
    <section>
      <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold">
        <MapPin class="text-primary h-4 w-4" />
        Alamat
      </h3>
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="md:col-span-2">
          <InputControl
            v-model="form.address"
            id="address"
            label="Alamat"
            type="text"
            placeholder="Jl. Contoh No. 123"
            :error="errors.address?.[0]"
            :disabled="formLoading"
          >
            <template #prefix>
              <MapPin class="text-muted-foreground/50 h-3.5 w-3.5" />
            </template>
          </InputControl>
        </div>

        <InputControl
          v-model="form.city"
          id="city"
          label="Kota"
          type="text"
          placeholder="Jakarta"
          :error="errors.city?.[0]"
          :disabled="formLoading"
        >
          <template #prefix>
            <Building class="text-muted-foreground/50 h-3.5 w-3.5" />
          </template>
        </InputControl>

        <InputControl
          v-model="form.postal_code"
          id="postal_code"
          label="Kode Pos"
          type="text"
          placeholder="12345"
          :error="errors.postal_code?.[0]"
          :disabled="formLoading"
        >
          <template #prefix>
            <Hash class="text-muted-foreground/50 h-3.5 w-3.5" />
          </template>
        </InputControl>

        <div class="md:col-span-2">
          <InputControl
            v-model="form.country"
            id="country"
            label="Negara"
            type="text"
            placeholder="Indonesia"
            :error="errors.country?.[0]"
            :disabled="formLoading"
          >
            <template #prefix>
              <Globe class="text-muted-foreground/50 h-3.5 w-3.5" />
            </template>
          </InputControl>
        </div>
      </div>
    </section>

    <!-- Error General -->
    <div
      v-if="errors._general"
      class="bg-destructive/5 border-destructive/20 text-destructive rounded-md border px-4 py-3 text-sm"
    >
      {{ errors._general }}
    </div>

    <!-- Actions -->
    <div class="border-border/40 flex items-center justify-end gap-2 border-t pt-4">
      <Button
        type="button"
        variant="outline"
        size="sm"
        :disabled="formLoading"
        @click="emit('cancel')"
      >
        Batal
      </Button>
      <Button type="submit" size="sm" :disabled="formLoading">
        <Loader2 v-if="formLoading" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
        <Save v-else class="mr-1.5 h-3.5 w-3.5" />
        {{ formLoading ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Simpan User' }}
      </Button>
    </div>
  </form>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import * as z from 'zod'
import {
  Loader2,
  User,
  Mail,
  Lock,
  Phone,
  FileText,
  MapPin,
  Building,
  Globe,
  Hash,
  UserCircle,
  Info,
  Upload,
  X,
  Save,
  School,
  Search
} from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import InputControl from '@/components/shared/input/input-control.vue'
import SelectControl from '@/components/shared/input/select-control.vue'
import TextareaControl from '@/components/shared/input/textarea-control.vue'
import { Badge } from '@/components/ui/badge'
import { useForm } from '@/composables/useForm'
import { userService } from '@/services/admin/user.service'
import { optionService } from '@/services/admin/option.service'
import type { OptionItem, User as UserType } from '@/types'

const props = defineProps<{
  user?: UserType | null
}>()

const emit = defineEmits<{
  (e: 'saved'): void
  (e: 'cancel'): void
}>()

const isEdit = computed(() => !!props.user)

const roleOptions = ref<OptionItem[]>([])
const institutionOptions = ref<OptionItem[]>([])
const previewAvatar = ref<string | null>(null)
const currentAvatar = ref<string | null>(null)
const avatarFile = ref<File | null>(null)
const avatarRemoved = ref(false)
const selectedInstitutions = ref<string[]>([])
const primaryInstitution = ref<string | null>(null)
const institutionSearch = ref('')

// Filtered institutions
const filteredInstitutionOptions = computed(() => {
  const query = institutionSearch.value.toLowerCase().trim()
  if (!query) return institutionOptions.value
  return institutionOptions.value.filter(
    (inst) => inst.label.toLowerCase().includes(query) || inst.value.toLowerCase().includes(query)
  )
})

const schema = z.object({
  name: z.string().min(1, 'Nama wajib diisi').max(255, 'Nama maksimal 255 karakter'),
  email: z.string().min(1, 'Email wajib diisi').email('Format email tidak valid'),
  phone: z.string().max(20).optional().or(z.literal('')),
  password: isEdit.value
    ? z.string().min(8).optional().or(z.literal(''))
    : z.string().min(8, 'Password minimal 8 karakter'),
  role: z.string().optional(),
  bio: z.string().max(500).optional().or(z.literal('')),
  address: z.string().max(255).optional().or(z.literal('')),
  city: z.string().max(100).optional().or(z.literal('')),
  country: z.string().max(100).optional().or(z.literal('')),
  postal_code: z.string().max(10).optional().or(z.literal(''))
})

const {
  form,
  errors,
  loading: formLoading,
  submit,
  validateField,
  reset
} = useForm(
  {
    name: '',
    email: '',
    phone: '',
    password: '',
    role: '',
    bio: '',
    address: '',
    city: '',
    country: '',
    postal_code: ''
  },
  { schema, autoFocusError: true }
)

onMounted(async () => {
  try {
    const [roles, institutions] = await Promise.all([
      optionService.getRoleOptionsAll(),
      optionService.getInstitutionOptions()
    ])
    roleOptions.value = roles
    institutionOptions.value = institutions

    // Jika edit, set form data
    if (props.user) {
      form.name = props.user.name || ''
      form.email = props.user.email || ''
      form.phone = props.user.phone || ''
      form.role = props.user.role || ''
      form.bio = props.user.bio || ''
      form.address = props.user.address || ''
      form.city = props.user.city || ''
      form.country = props.user.country || ''
      form.postal_code = props.user.postal_code || ''
      currentAvatar.value = props.user.avatar || null

      // Set institutions
      if (props.user.institutions) {
        selectedInstitutions.value = props.user.institutions.map((inst) => inst.npsn)
        primaryInstitution.value =
          props.user.primary_institution_npsn ||
          props.user.institutions.find((inst) => inst.is_primary)?.npsn ||
          null
      }
    }
  } catch (error) {
    console.warn('Load options error:', error)
  }
})

// Reset institusi saat role berubah
watch(
  () => form.role,
  (newRole) => {
    if (newRole === 'super-admin') {
      selectedInstitutions.value = []
      primaryInstitution.value = null
    }
  }
)

const handleAvatarChange = (event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files && input.files[0]) {
    avatarFile.value = input.files[0]
    previewAvatar.value = URL.createObjectURL(input.files[0])
    avatarRemoved.value = false
  }
}

const removeAvatar = () => {
  avatarFile.value = null
  previewAvatar.value = null
  currentAvatar.value = null
  avatarRemoved.value = true
}

const toggleInstitution = (npsn: string) => {
  const index = selectedInstitutions.value.indexOf(npsn)
  if (index === -1) {
    selectedInstitutions.value.push(npsn)
    if (selectedInstitutions.value.length === 1) {
      primaryInstitution.value = npsn
    }
  } else {
    selectedInstitutions.value = selectedInstitutions.value.filter((item) => item !== npsn)
    if (primaryInstitution.value === npsn) {
      primaryInstitution.value = selectedInstitutions.value[0] || null
    }
  }
}

const setPrimaryInstitution = (npsn: string) => {
  primaryInstitution.value = npsn
}

const onSubmit = () => {
  submit(
    async (values) => {
      const payload: any = {
        ...values,
        institutions: selectedInstitutions.value,
        primary_institution_npsn: primaryInstitution.value
      }

      if (avatarFile.value) {
        const formData = new FormData()
        Object.entries(payload).forEach(([key, value]) => {
          if (value !== null && value !== undefined && value !== '') {
            if (Array.isArray(value)) {
              value.forEach((item) => formData.append(`${key}[]`, item))
            } else {
              formData.append(key, value as any)
            }
          }
        })
        formData.append('avatar', avatarFile.value)

        if (isEdit.value && props.user) {
          await userService.updateUser(props.user.id, formData)
        } else {
          await userService.createUser(formData)
        }
      } else {
        if (isEdit.value) {
          if (avatarRemoved.value) {
            payload.remove_avatar = true
          }
          await userService.updateUser(props.user!.id, payload)
        } else {
          await userService.createUser(payload)
        }
      }
    },
    {
      showSuccessToast: true,
      successMessage: isEdit.value ? 'User berhasil diperbarui' : 'User berhasil dibuat',
      showErrorToast: true,
      onSuccess: () => {
        emit('saved')
      }
    }
  )
}
</script>
