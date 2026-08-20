<template>
  <div class="space-y-4">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold">Edit Institusi</h2>
        <p class="text-muted-foreground text-xs">Perbarui data institusi pendidikan</p>
      </div>
      <Button variant="outline" size="sm" @click="router.push('/admin/institutions')">
        <ArrowLeft class="mr-1.5 h-3.5 w-3.5" />
        Kembali
      </Button>
    </div>

    <!-- Tabs -->
    <Tabs v-model="activeTab" class="w-full">
      <TabsList class="grid w-full max-w-md grid-cols-2">
        <TabsTrigger value="profile">
          <Building2 class="mr-1.5 h-3.5 w-3.5" />
          Data Institusi
        </TabsTrigger>
        <TabsTrigger value="headmaster">
          <UserCircle class="mr-1.5 h-3.5 w-3.5" />
          Kepala Sekolah
          <Badge v-if="headmasters.length > 0" variant="secondary" class="ml-1.5 text-[9px]">
            {{ headmasters.length }}
          </Badge>
        </TabsTrigger>
      </TabsList>

      <!-- Tab: Data Institusi -->
      <TabsContent value="profile" class="mt-4">
        <Card class="border-border/40">
          <CardContent class="p-6">
            <FormInstitution
              :institution="institution"
              @saved="handleSaved"
              @cancel="router.push('/admin/institutions')"
            />
          </CardContent>
        </Card>
      </TabsContent>

      <!-- Tab: Kepala Sekolah -->
      <TabsContent value="headmaster" class="mt-4">
        <InstitutionHeadmasterTab
          :institution-npsn="npsn"
          :headmasters="headmasters"
          :is-loading="isLoadingHeadmasters"
          @reload="loadInstitution"
        />
      </TabsContent>
    </Tabs>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, Building2, UserCircle } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { institutionService } from '@/services/admin/institution.service'
import type { Institution, InstitutionHeadmaster } from '@/types'
import FormInstitution from '@/components/app/FormInstitution.vue'
import InstitutionHeadmasterTab from './partials/InstitutionHeadmasterTab.vue'

const route = useRoute()
const router = useRouter()

const npsn = computed(() => route.params.npsn as string)

const activeTab = ref('profile')
const institution = ref<Institution | null>(null)

// Headmaster state
const headmasters = ref<InstitutionHeadmaster[]>([])
const isLoadingHeadmasters = ref(false)

// Load institution data (sudah termasuk headmasters)
onMounted(async () => {
  await loadInstitution()
})

// Load institution dengan headmasters
const loadInstitution = async () => {
  isLoadingHeadmasters.value = true
  try {
    institution.value = await institutionService.getInstitutionByNpsn(npsn.value)

    // Set headmasters dari institution
    if (institution.value?.headmasters) {
      headmasters.value = institution.value.headmasters
    } else {
      headmasters.value = []
    }
  } catch (error) {
    console.warn('Load institution error:', error)
  } finally {
    isLoadingHeadmasters.value = false
  }
}

const handleSaved = () => {
  router.push('/admin/institutions')
}
</script>
