<template>
  <Card class="border-border/40">
    <CardContent class="p-4 sm:p-6">
      <div class="space-y-4">
        <!-- Header Tab Kepala Sekolah -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h3 class="text-sm font-semibold">Daftar Kepala Sekolah</h3>
            <p class="text-muted-foreground text-xs">Kelola kepala sekolah per tahun akademik</p>
          </div>
          <Button
            v-if="authStore.hasPermission('create-institution-headmasters')"
            size="sm"
            class="w-full sm:w-auto"
            @click="openHeadmasterModal()"
          >
            <Plus class="mr-1.5 h-3.5 w-3.5" />
            Tambah
          </Button>
        </div>

        <!-- Loading -->
        <div v-if="isLoading" class="space-y-2 py-4">
          <div v-for="i in 3" :key="i" class="flex items-center gap-3">
            <Skeleton class="h-9 w-9 rounded-full" />
            <div class="flex-1 space-y-2">
              <Skeleton class="h-4 w-40" />
              <Skeleton class="h-3 w-28" />
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <div
          v-else-if="headmasters.length === 0"
          class="bg-muted/20 flex flex-col items-center justify-center rounded-lg border border-dashed py-8 text-center"
        >
          <UserCircle class="text-muted-foreground/50 mb-2 h-8 w-8" />
          <p class="text-sm font-medium">Belum ada kepala sekolah</p>
          <p class="text-muted-foreground mt-1 text-xs">
            Tambahkan kepala sekolah untuk tahun akademik tertentu
          </p>
          <Button
            v-if="authStore.hasPermission('create-institution-headmasters')"
            variant="outline"
            size="sm"
            class="mt-3"
            @click="openHeadmasterModal()"
          >
            <Plus class="mr-1.5 h-3.5 w-3.5" />
            Tambah Kepala Sekolah
          </Button>
        </div>

        <!-- List Kepala Sekolah -->
        <div v-else class="space-y-2">
          <div
            v-for="headmaster in headmasters"
            :key="headmaster.id"
            class="hover:bg-muted/30 group flex flex-col gap-3 rounded-lg border p-3 transition-colors sm:flex-row sm:items-center sm:justify-between"
          >
            <!-- Info Kepala Sekolah -->
            <div class="flex items-start gap-3 sm:items-center">
              <!-- Avatar -->
              <div
                class="bg-primary/10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full"
              >
                <UserCircle class="text-primary h-4.5 w-4.5" />
              </div>

              <!-- Detail -->
              <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-medium">{{ headmaster.name }}</div>
                <div class="text-muted-foreground text-xs">NIP: {{ headmaster.nip || '-' }}</div>

                <!-- Badges -->
                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                  <Badge variant="outline" class="font-mono text-[9px]">
                    {{ headmaster.academic_year?.code || headmaster.academic_year?.name }}
                  </Badge>
                  <Badge
                    :variant="headmaster.signature ? 'default' : 'secondary'"
                    class="text-[9px]"
                  >
                    {{ headmaster.signature ? '✓ TTD' : 'Belum TTD' }}
                  </Badge>
                </div>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-between gap-2 sm:justify-end">
              <!-- Preview TTD (Compact) -->
              <div
                v-if="headmaster.signature"
                class="group relative"
                :title="`Tanda tangan ${headmaster.name}`"
              >
                <img
                  :src="headmaster.signature"
                  :alt="`TTD ${headmaster.name}`"
                  class="bg-background h-8 w-16 cursor-pointer rounded border object-contain p-0.5 transition-transform hover:scale-105"
                  @click="previewSignature(headmaster)"
                />
              </div>
              <span v-else class="text-muted-foreground/50 text-[10px] italic">No signature</span>

              <!-- Action Buttons -->
              <DataTableActions
                mode="buttons"
                :has-edit="authStore.hasPermission('edit-institution-headmasters')"
                :has-delete="authStore.hasPermission('delete-institution-headmasters')"
                @edit="openHeadmasterModal(headmaster)"
                @delete="openDeleteHeadmasterDialog(headmaster)"
              />
            </div>
          </div>
        </div>
      </div>
    </CardContent>

    <!-- Form Headmaster Dialog -->
    <FormInstitutionHeadmasterDialog
      v-model:open="headmasterModalOpen"
      :headmaster="editingHeadmaster"
      :fixed-institution-npsn="institutionNpsn"
      :headmasters="headmasters"
      @saved="handleHeadmasterSaved"
    />

    <!-- Delete Headmaster Confirmation -->
    <ConfirmDialog
      v-model:open="deleteHeadmasterDialogOpen"
      title="Hapus Kepala Sekolah"
      :description="`Yakin ingin menghapus kepala sekolah ${headmasterToDelete?.name}?`"
      confirm-text="Hapus"
      cancel-text="Batal"
      :loading="deletingHeadmaster"
      variant="danger"
      @confirm="confirmDeleteHeadmaster"
      @cancel="deleteHeadmasterDialogOpen = false"
    />

    <!-- Signature Preview Modal -->
    <Dialog v-model:open="signaturePreviewOpen">
      <DialogContent class="sm:max-w-sm">
        <DialogHeader>
          <DialogTitle class="text-sm">Tanda Tangan</DialogTitle>
          <DialogDescription class="text-xs">
            {{ signaturePreviewHeadmaster?.name }}
          </DialogDescription>
        </DialogHeader>
        <div class="flex justify-center py-4">
          <img
            v-if="signaturePreviewHeadmaster?.signature"
            :src="signaturePreviewHeadmaster.signature"
            :alt="`TTD ${signaturePreviewHeadmaster.name}`"
            class="bg-background max-h-40 rounded-lg border object-contain p-2"
          />
        </div>
      </DialogContent>
    </Dialog>
  </Card>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { Plus, UserCircle } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Skeleton } from '@/components/ui/skeleton'
import DataTableActions from '@/components/data-table/DataTableActions.vue'
import ConfirmDialog from '@/components/shared/confirm-dialog.vue'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle
} from '@/components/ui/dialog'
import { institutionHeadmasterService } from '@/services/admin/institution-headmaster.service'
import { useAuthStore } from '@/stores/auth-store'
import type { InstitutionHeadmaster } from '@/types'
import FormInstitutionHeadmasterDialog from '@/views/admin/institution-headmasters/partials/FormInstitutionHeadmasterDialog.vue'

const props = defineProps<{
  institutionNpsn: string
  headmasters: InstitutionHeadmaster[]
  isLoading?: boolean
}>()

const emit = defineEmits<{
  (e: 'reload'): void
}>()

const authStore = useAuthStore()

// Modal state
const headmasterModalOpen = ref(false)
const editingHeadmaster = ref<InstitutionHeadmaster | null>(null)
const deleteHeadmasterDialogOpen = ref(false)
const headmasterToDelete = ref<InstitutionHeadmaster | null>(null)
const deletingHeadmaster = ref(false)

// Signature preview state
const signaturePreviewOpen = ref(false)
const signaturePreviewHeadmaster = ref<InstitutionHeadmaster | null>(null)

// Open headmaster modal
const openHeadmasterModal = (headmaster?: InstitutionHeadmaster) => {
  editingHeadmaster.value = headmaster || null
  headmasterModalOpen.value = true
}

// Preview signature
const previewSignature = (headmaster: InstitutionHeadmaster) => {
  signaturePreviewHeadmaster.value = headmaster
  signaturePreviewOpen.value = true
}

// Handle headmaster saved
const handleHeadmasterSaved = async () => {
  headmasterModalOpen.value = false
  emit('reload')
}

// Open delete headmaster dialog
const openDeleteHeadmasterDialog = (headmaster: InstitutionHeadmaster) => {
  headmasterToDelete.value = headmaster
  deleteHeadmasterDialogOpen.value = true
}

// Confirm delete headmaster
const confirmDeleteHeadmaster = async () => {
  if (deletingHeadmaster.value) return
  if (!headmasterToDelete.value) return

  deletingHeadmaster.value = true
  try {
    const success = await institutionHeadmasterService.deleteInstitutionHeadmaster(
      headmasterToDelete.value.id
    )
    if (success) {
      deleteHeadmasterDialogOpen.value = false
      emit('reload')
    }
  } catch (error: any) {
    console.warn('Delete headmaster error:', error)
  } finally {
    deletingHeadmaster.value = false
  }
}
</script>
