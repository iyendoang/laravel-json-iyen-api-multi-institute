<!-- resources/js/views/admin/institution-headmasters/InstitutionHeadmasterListView.vue -->
<template>
  <div class="space-y-4">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold">Kepala Sekolah</h2>
        <p class="text-muted-foreground text-xs">Kelola kepala sekolah per tahun akademik</p>
      </div>
      <Button
        v-if="authStore.hasPermission('create-institution-headmasters')"
        size="sm"
        @click="openCreateModal"
      >
        <Plus class="mr-1.5 h-3.5 w-3.5" />
        Tambah
      </Button>
    </div>

    <!-- Data Table -->
    <Card class="border-border/40">
      <CardContent class="p-0">
        <DataTable
          ref="dataTableRef"
          :columns="columns"
          :data="items"
          :pagination="pagination"
          :per-page="perPage"
          :search="search"
          :filter="academicYearFilter"
          :filter-options="academicYearFilterOptions"
          filter-label="Tahun Akademik"
          filter-placeholder="Semua Tahun"
          :loading="isInitialLoading"
          :selectable="authStore.hasPermission('delete-institution-headmasters')"
          :show-bulk-delete="authStore.hasPermission('delete-institution-headmasters')"
          :show-all-per-page="true"
          :skeleton-rows="5"
          :skeleton-columns="[
            { label: 'Kepala Sekolah', type: 'avatar-text', width: '250px' },
            { label: 'Institusi', type: 'text', width: '200px' },
            { label: 'Tahun Akademik', type: 'badge', width: '120px' },
            { label: 'TTD', type: 'badge', width: '80px' },
            { label: 'Aksi', type: 'actions' }
          ]"
          empty-title="Tidak ada kepala sekolah"
          empty-description="Kepala sekolah tidak ditemukan atau belum ada data."
          @sort-change="handleSortChange"
          @page-change="changePage"
          @per-page-change="changePerPage"
          @update:search="(v) => (search = v)"
          @update:filter="(v) => (academicYearFilter = v)"
          @selection-change="handleSelectionChange"
          @bulk-delete="handleBulkDelete"
        >
          <!-- Cell: name -->
          <template #cell-name="{ row }">
            <div class="flex items-center gap-2.5">
              <div class="bg-primary/10 flex h-8 w-8 items-center justify-center rounded-full">
                <UserCircle class="text-primary h-4 w-4" />
              </div>
              <div class="leading-tight">
                <div class="text-xs font-medium">{{ row.name }}</div>
                <div class="text-muted-foreground font-mono text-[10px]">
                  NIP: {{ row.nip || '-' }}
                </div>
              </div>
            </div>
          </template>

          <!-- Cell: institution -->
          <template #cell-institution="{ row }">
            <div class="flex items-center gap-2">
              <img
                v-if="row.institution?.logo"
                :src="row.institution.logo"
                :alt="row.institution.name"
                class="bg-background h-6 w-6 rounded-full border object-contain p-0.5"
              />
              <div
                v-else
                class="bg-primary/10 flex h-6 w-6 items-center justify-center rounded-full"
              >
                <School class="text-primary h-3 w-3" />
              </div>
              <div class="leading-tight">
                <div class="max-w-[150px] truncate text-xs font-medium">
                  {{ row.institution?.name }}
                </div>
                <div class="text-muted-foreground font-mono text-[10px]">
                  {{ row.institution?.npsn }}
                </div>
              </div>
            </div>
          </template>

          <!-- Cell: academic_year -->
          <template #cell-academic_year="{ row }">
            <div class="flex flex-col gap-0.5">
              <Badge variant="outline" class="font-mono text-[9px]">
                {{ row.academic_year?.code || '-' }}
              </Badge>
              <span class="text-muted-foreground text-[9px]">
                {{ row.academic_year?.name }}
              </span>
            </div>
          </template>

          <!-- Cell: signature -->
          <template #cell-signature="{ row }">
            <div class="flex items-center gap-1.5">
              <Badge :variant="row.signature ? 'default' : 'secondary'" class="text-[9px]">
                {{ row.signature ? '✓ TTD' : 'Belum' }}
              </Badge>
              <img
                v-if="row.signature"
                :src="row.signature"
                :alt="`TTD ${row.name}`"
                class="bg-background h-6 w-12 cursor-pointer rounded border object-contain p-0.5 transition-transform hover:scale-105"
                :title="`Tanda tangan ${row.name}`"
                @click="previewSignature(row)"
              />
            </div>
          </template>

          <!-- Cell: actions -->
          <template #cell-actions="{ row }">
            <DataTableActions
              mode="buttons"
              :has-edit="authStore.hasPermission('edit-institution-headmasters')"
              :has-delete="authStore.hasPermission('delete-institution-headmasters')"
              @edit="openEditModal(row)"
              @delete="openDeleteDialog(row)"
            />
          </template>
        </DataTable>
      </CardContent>
    </Card>

    <!-- Form Dialog -->
    <FormInstitutionHeadmasterDialog
      v-model:open="modalOpen"
      :headmaster="editingHeadmaster"
      :headmasters="items"
      @saved="handleSaved"
    />

    <!-- Delete Single Confirmation -->
    <ConfirmDialog
      v-model:open="deleteDialogOpen"
      title="Hapus Kepala Sekolah"
      :description="`Yakin ingin menghapus kepala sekolah ${headmasterToDelete?.name}?`"
      confirm-text="Hapus"
      cancel-text="Batal"
      :loading="loading"
      variant="danger"
      @confirm="confirmDelete"
      @cancel="deleteDialogOpen = false"
    />

    <!-- Bulk Delete Confirmation -->
    <ConfirmDialog
      v-model:open="bulkDeleteDialogOpen"
      title="Hapus Massal"
      :description="`Yakin ingin menghapus ${selectedRows.length} kepala sekolah terpilih?`"
      :confirm-text="`Hapus ${selectedRows.length} Kepala Sekolah`"
      cancel-text="Batal"
      :loading="bulkDeleting"
      variant="danger"
      @confirm="confirmBulkDelete"
      @cancel="bulkDeleteDialogOpen = false"
    >
      <div class="bg-muted/30 max-h-32 overflow-y-auto rounded-md p-2">
        <div v-for="row in selectedRows" :key="row.id" class="flex items-center gap-2 py-0.5">
          <UserCircle class="text-muted-foreground h-3 w-3" />
          <span class="text-[11px]">{{ row.name }}</span>
          <span class="text-muted-foreground text-[10px]">({{ row.institution?.name }})</span>
        </div>
      </div>
    </ConfirmDialog>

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
  </div>
</template>

<script setup lang="ts">
import { h, ref, watch, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth-store'
import { useDataTable } from '@/composables/useDataTable'
import { institutionHeadmasterService } from '@/services/admin/institution-headmaster.service'
import { optionService } from '@/services/admin/option.service'
import DataTable from '@/components/data-table/DataTable.vue'
import DataTableColumnHeader from '@/components/data-table/DataTableColumnHeader.vue'
import DataTableActions from '@/components/data-table/DataTableActions.vue'
import ConfirmDialog from '@/components/shared/confirm-dialog.vue'
import FormInstitutionHeadmasterDialog from './partials/FormInstitutionHeadmasterDialog.vue'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Plus, UserCircle, School } from 'lucide-vue-next'
import type { ColumnDef } from '@tanstack/vue-table'
import type { InstitutionHeadmaster, PaginatedApiResponse } from '@/types'
import type { DataTableQuery } from '@/composables/useDataTable'
import type { FilterOption } from '@/components/data-table/DataTableFilter.vue'

const authStore = useAuthStore()

const {
  items,
  pagination,
  perPage,
  search,
  isInitialLoading,
  changePage,
  changePerPage,
  changeSorting,
  setFilter,
  refresh
} = useDataTable<InstitutionHeadmaster>(
  (params: DataTableQuery): Promise<PaginatedApiResponse<InstitutionHeadmaster>> => {
    return institutionHeadmasterService.getInstitutionHeadmastersWithParams(params)
  },
  10
)

const dataTableRef = ref()

// Filter Tahun Akademik
const academicYearFilter = ref('all')
const academicYearFilterOptions = ref<FilterOption[]>([])

// Signature preview state
const signaturePreviewOpen = ref(false)
const signaturePreviewHeadmaster = ref<InstitutionHeadmaster | null>(null)

watch(academicYearFilter, (value) => {
  setFilter('academic_year_id', value === 'all' ? undefined : value)
})

// Load tahun akademik options untuk filter
onMounted(async () => {
  const years = await optionService.getAllAcademicYears()
  academicYearFilterOptions.value = years.map((year) => ({
    value: year.meta?.id || year.value,
    label: year.meta?.name || year.label
  }))
})

// Modal state
const modalOpen = ref(false)
const deleteDialogOpen = ref(false)
const bulkDeleteDialogOpen = ref(false)
const loading = ref(false)
const bulkDeleting = ref(false)
const editingHeadmaster = ref<InstitutionHeadmaster | null>(null)
const headmasterToDelete = ref<InstitutionHeadmaster | null>(null)
const selectedRows = ref<InstitutionHeadmaster[]>([])

const columns: ColumnDef<InstitutionHeadmaster, any>[] = [
  {
    id: 'name',
    accessorKey: 'name',
    header: ({ column }) => h(DataTableColumnHeader, { column, title: 'Kepala Sekolah' })
  },
  {
    id: 'institution',
    accessorKey: 'institution',
    header: 'Institusi'
  },
  {
    id: 'academic_year',
    accessorKey: 'academic_year',
    header: 'Tahun Akademik'
  },
  {
    id: 'signature',
    accessorKey: 'signature',
    header: 'TTD'
  },
  {
    id: 'actions',
    header: 'Aksi',
    cell: () => h('div')
  }
]

// Preview signature
const previewSignature = (headmaster: InstitutionHeadmaster) => {
  signaturePreviewHeadmaster.value = headmaster
  signaturePreviewOpen.value = true
}

const handleSortChange = ({
  column,
  direction
}: {
  column: string
  direction: 'asc' | 'desc' | null
}) => {
  changeSorting(column, direction)
}

const handleSelectionChange = (rows: InstitutionHeadmaster[]) => {
  selectedRows.value = rows
}

const openCreateModal = () => {
  editingHeadmaster.value = null
  modalOpen.value = true
}

const openEditModal = (headmaster: InstitutionHeadmaster) => {
  editingHeadmaster.value = headmaster
  modalOpen.value = true
}

const openDeleteDialog = (headmaster: InstitutionHeadmaster) => {
  headmasterToDelete.value = headmaster
  deleteDialogOpen.value = true
}

const handleBulkDelete = (rows: InstitutionHeadmaster[]) => {
  selectedRows.value = rows
  bulkDeleteDialogOpen.value = true
}

const handleSaved = async () => {
  await refresh()
}

const confirmDelete = async () => {
  if (loading.value) return
  if (!headmasterToDelete.value) return

  loading.value = true
  try {
    const success = await institutionHeadmasterService.deleteInstitutionHeadmaster(
      headmasterToDelete.value.id
    )
    if (success) {
      deleteDialogOpen.value = false
      await refresh()
    }
  } catch (error: any) {
    console.warn('Delete error:', error)
  } finally {
    loading.value = false
  }
}

const confirmBulkDelete = async () => {
  if (bulkDeleting.value) return
  if (selectedRows.value.length === 0) return

  bulkDeleting.value = true
  try {
    const results = await Promise.all(
      selectedRows.value.map((h) => institutionHeadmasterService.deleteInstitutionHeadmaster(h.id))
    )

    if (results.every(Boolean)) {
      bulkDeleteDialogOpen.value = false
      dataTableRef.value?.resetSelection()
      selectedRows.value = []
      await refresh()
    }
  } catch (error: any) {
    console.warn('Bulk delete error:', error)
  } finally {
    bulkDeleting.value = false
  }
}
</script>
