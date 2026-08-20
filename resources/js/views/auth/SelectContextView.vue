<script setup lang="ts">
import {ref, onMounted} from 'vue'
import {useRouter} from 'vue-router'
import {useAuthStore} from '@/stores/auth-store'
import {useSettingStore} from '@/stores/setting-store'
import {optionService} from '@/services/admin/option.service'
import {Button} from '@/components/ui/button'
import {Card, CardContent, CardDescription, CardHeader, CardTitle} from '@/components/ui/card'
import {Badge} from '@/components/ui/badge'
import {ArrowLeft, ArrowRight, Check, School, CalendarDays} from 'lucide-vue-next'
import type {OptionItem} from '@/types'

const router = useRouter()
const auth = useAuthStore()
const settingStore = useSettingStore()

const selectedNpsn = ref<string | null>(null)
const selectedYearId = ref<string | null>(null)
const academicYears = ref<OptionItem[]>([])
const isLoading = ref(false)

onMounted(async () => {
  // Redirect jika tidak perlu pilih context
  if (!auth.loginContext?.need_select_context && auth.activeInstitutionNpsn) {
    router.push('/admin')
    return
  }

  // Set default ke primary institution dari user data
  const primary = auth.user?.institutions?.find((i) => i.is_primary)
  if (primary) {
    selectedNpsn.value = primary.npsn
  }

  // 🔥 Load academic years dari API (bukan dari loginContext)
  await loadAcademicYears()

  // Set default ke tahun akademik aktif
  const activeYear = academicYears.value.find((y) => y.meta?.active)
  if (activeYear?.meta) {
    selectedYearId.value = activeYear.meta.id
  } else if (academicYears.value.length > 0) {
    selectedYearId.value = academicYears.value[0].meta?.id || null
  }
})

const loadAcademicYears = async () => {
  isLoading.value = true
  try {
    academicYears.value = await optionService.getAllAcademicYears()
  } catch (error) {
    console.warn('Load academic years error:', error)
  } finally {
    isLoading.value = false
  }
}

const continueToDashboard = () => {
  if (!selectedNpsn.value || !selectedYearId.value) return

  console.log('🔒 Simpan context:')
  console.log('   Institution NPSN:', selectedNpsn.value)
  console.log('   Academic Year ID:', selectedYearId.value)

  // Simpan encrypted context
  auth.setActiveInstitution(selectedNpsn.value)
  auth.setActiveAcademicYear(selectedYearId.value)

  // 🔥 Simpan juga di loginContext untuk refresh
  const context = {
    ...auth.loginContext,
    default_institution: {
      npsn: selectedNpsn.value,
      name: auth.user?.institutions?.find((i) => i.npsn === selectedNpsn.value)?.name || '',
      logo: auth.user?.institutions?.find((i) => i.npsn === selectedNpsn.value)?.logo || null,
    },
    default_academic_year: {
      id: selectedYearId.value,
      name: academicYears.value.find((y) => y.meta?.id === selectedYearId.value)?.meta?.name || '',
      code: academicYears.value.find((y) => y.meta?.id === selectedYearId.value)?.meta?.code || '',
    },
  }
  auth.loginContext = context
  localStorage.setItem('login_context', JSON.stringify(context))

  router.push('/admin')
}

const handleLogout = async () => {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="bg-muted/20 flex min-h-screen items-center justify-center p-4">
    <div class="animate-in fade-in zoom-in-95 mx-auto w-full max-w-lg space-y-6 duration-300">
      <!-- Header -->
      <div class="space-y-4 text-center">
        <router-link
          to="/"
          class="text-muted-foreground hover:text-foreground inline-flex items-center gap-1.5 text-xs transition-colors"
        >
          <ArrowLeft class="h-3.5 w-3.5" />
          Kembali ke Halaman Depan
        </router-link>

        <div class="flex flex-col items-center justify-center gap-2">
          <div
            class="border-primary/20 bg-primary/10 flex h-12 w-12 items-center justify-center rounded-2xl border p-2 shadow-xs"
          >
            <img
              v-if="settingStore.appLogo"
              :src="settingStore.appLogo"
              :alt="settingStore.appName"
              class="h-full w-full object-contain"
            />
            <School v-else class="text-primary h-6 w-6" />
          </div>

          <div>
            <h1 class="text-foreground text-xl font-bold tracking-tight">Pilih Lembaga & Tahun</h1>
            <p class="text-muted-foreground text-xs">
              Pilih lembaga dan tahun akademik untuk memulai sesi kerja
            </p>
          </div>
        </div>
      </div>

      <!-- Select Institution Card -->
      <Card class="border-border/60 bg-card/80 shadow-md backdrop-blur-md">
        <CardHeader class="space-y-1 pb-4">
          <CardTitle class="text-foreground flex items-center gap-2 text-base font-semibold">
            <School class="text-primary h-4 w-4" />
            Lembaga
          </CardTitle>
          <CardDescription class="text-xs">
            Pilih lembaga tempat Anda akan bekerja
          </CardDescription>
        </CardHeader>

        <CardContent class="space-y-2">
          <div
            v-for="institution in auth.user?.institutions"
            :key="institution.npsn"
            class="cursor-pointer rounded-lg border p-3 transition-colors"
            :class="
              selectedNpsn === institution.npsn
                ? 'border-primary/50 bg-primary/5'
                : 'border-border/40 hover:bg-muted/30'
            "
            @click="selectedNpsn = institution.npsn"
          >
            <div class="flex items-center gap-3">
              <img
                v-if="institution.logo"
                :src="institution.logo"
                :alt="institution.name"
                class="bg-background h-9 w-9 rounded-full border object-contain p-0.5"
              />
              <div
                v-else
                class="bg-primary/10 flex h-9 w-9 items-center justify-center rounded-full"
              >
                <School class="text-primary h-4 w-4" />
              </div>

              <div class="flex-1">
                <div class="text-xs font-medium">{{ institution.name }}</div>
                <div class="text-muted-foreground font-mono text-[10px]">
                  NPSN: {{ institution.npsn }}
                </div>
              </div>

              <Badge v-if="institution.is_primary" variant="default" class="text-[9px]">
                Primary
              </Badge>
              <Check v-if="selectedNpsn === institution.npsn" class="text-primary h-4 w-4" />
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Select Academic Year Card -->
      <Card class="border-border/60 bg-card/80 shadow-md backdrop-blur-md">
        <CardHeader class="space-y-1 pb-4">
          <CardTitle class="text-foreground flex items-center gap-2 text-base font-semibold">
            <CalendarDays class="text-primary h-4 w-4" />
            Tahun Akademik
          </CardTitle>
          <CardDescription class="text-xs">
            Pilih tahun akademik untuk data yang akan dikelola
          </CardDescription>
        </CardHeader>

        <CardContent class="space-y-2">
          <!-- Loading state -->
          <div v-if="isLoading" class="space-y-2 py-4 text-center">
            <Loader2 class="text-primary mx-auto h-5 w-5 animate-spin" />
            <p class="text-muted-foreground text-xs">Memuat tahun akademik...</p>
          </div>

          <!-- Academic year list -->
          <div
            v-else
            v-for="year in academicYears"
            :key="year.meta?.id"
            class="cursor-pointer rounded-lg border p-3 transition-colors"
            :class="
              selectedYearId === year.meta?.id
                ? 'border-primary/50 bg-primary/5'
                : 'border-border/40 hover:bg-muted/30'
            "
            @click="selectedYearId = year.meta?.id"
          >
            <div class="flex items-center justify-between">
              <div>
                <div class="text-xs font-medium">{{ year.meta?.name }}</div>
                <div class="text-muted-foreground font-mono text-[10px]">
                  {{ year.meta?.code }}
                </div>
              </div>

              <div class="flex items-center gap-2">
                <Badge v-if="year.meta?.active" variant="default" class="text-[9px]"> Aktif </Badge>
                <Check v-if="selectedYearId === year.meta?.id" class="text-primary h-4 w-4" />
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Action Button -->
      <Button
        type="button"
        class="h-10 w-full text-xs font-semibold shadow-sm transition-all active:scale-[0.98]"
        :disabled="!selectedNpsn || !selectedYearId"
        @click="continueToDashboard"
      >
        Lanjutkan ke Dashboard
        <ArrowRight class="ml-2 h-3.5 w-3.5" />
      </Button>

      <!-- Logout Link -->
      <div class="text-center">
        <button
          type="button"
          class="text-muted-foreground hover:text-foreground text-xs transition-colors"
          @click="handleLogout"
        >
          Logout
        </button>
      </div>
    </div>
  </div>
</template>