<!--resources/js/views/admin/institution-levels/InstitutionLevelListView.vue-->
<template>
  <div class="space-y-4">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold">Jenjang Lembaga</h2>
        <p class="text-muted-foreground text-xs">Kelola jenjang lembaga pendidikan</p>
      </div>
      <Button
        v-if="authStore.hasPermission('create-institution-levels')"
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
          :loading="isInitialLoading"
          :selectable="authStore.hasPermission('delete-institution-levels')"
          :show-bulk-delete="authStore.hasPermission('delete-institution-levels')"
          :show-all-per-page="true"
          :skeleton-rows="5"
          :skeleton-columns="[
            { label: 'Kode', type: 'text', width: '100px' },
            { label: 'Nama', type: 'text', width: '250px' },
            { label: 'Kementerian', type: 'text', width: '250px' },
            { label: 'Dibuat', type: 'text', width: '120px' },
            { label: 'Aksi', type: 'actions' }
          ]"
          empty-title="Tidak ada jenjang lembaga"
          empty-description="Jenjang lembaga tidak ditemukan atau belum ada data."
          @sort-change="handleSortChange"
          @page-change="changePage"
          @per-page-change="changePerPage"
          @update:search="(v) => (search = v)"
          @selection-change="handleSelectionChange"
          @bulk-delete="handleBulkDelete"
        >
          <!-- Cell: code -->
          <template #cell-code="{ row }">
            <Badge variant="outline" class="font-mono text-[10px] font-semibold">
              {{ row.code }}
            </Badge>
          </template>

          <!-- Cell: name -->
          <template #cell-name="{ row }">
            <div class="flex items-center gap-2">
              <GraduationCap class="text-primary/70 h-3.5 w-3.5" />
              <span class="text-xs font-medium">{{ row.name }}</span>
            </div>
          </template>

          <!-- Cell: created_at -->
          <template #cell-created_at="{ row }">
            <span class="text-muted-foreground text-xs">{{ formatDate(row.created_at) }}</span>
          </template>

          <!-- Cell: actions -->
          <template #cell-actions="{ row }">
            <DataTableActions
              mode="buttons"
              :has-edit="authStore.hasPermission('edit-institution-levels')"
              :has-delete="authStore.hasPermission('delete-institution-levels')"
              @edit="openEditModal(row)"
              @delete="openDeleteDialog(row)"
            />
          </template>
        </DataTable>
      </CardContent>
    </Card>

    <!-- Form Dialog -->
    <FormInstitutionLevelDialog
      v-model:open="modalOpen"
      :institution-level="editingInstitutionLevel"
      @saved="handleSaved"
    />

    <!-- Delete Single Confirmation -->
    <ConfirmDialog
      v-model:open="deleteDialogOpen"
      title="Hapus Jenjang Lembaga"
      :description="`Yakin ingin menghapus jenjang ${institutionLevelToDelete?.name}?`"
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
      :description="`Yakin ingin menghapus ${selectedRows.length} jenjang lembaga terpilih?`"
      :confirm-text="`Hapus ${selectedRows.length} Jenjang`"
      cancel-text="Batal"
      :loading="bulkDeleting"
      variant="danger"
      @confirm="confirmBulkDelete"
      @cancel="bulkDeleteDialogOpen = false"
    >
      <div class="bg-muted/30 max-h-32 overflow-y-auto rounded-md p-2">
        <div v-for="row in selectedRows" :key="row.id" class="flex items-center gap-2 py-0.5">
          <GraduationCap class="text-muted-foreground h-3 w-3" />
          <span class="font-mono text-[10px] font-semibold">{{ row.code }}</span>
          <span class="text-[11px]">{{ row.name }}</span>
        </div>
      </div>
    </ConfirmDialog>
  </div>
</template>

<script setup lang="ts">
import { h, ref } from 'vue'
import { useAuthStore } from '@/stores/auth-store'
import { useDataTable } from '@/composables/useDataTable'
import { institutionLevelService } from '@/services/admin/institution-level.service'
import DataTable from '@/components/data-table/DataTable.vue'
import DataTableColumnHeader from '@/components/data-table/DataTableColumnHeader.vue'
import DataTableActions from '@/components/data-table/DataTableActions.vue'
import ConfirmDialog from '@/components/shared/confirm-dialog.vue'
import FormInstitutionLevelDialog from './partials/FormInstitutionLevelDialog.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Plus, GraduationCap } from 'lucide-vue-next'
import type { ColumnDef } from '@tanstack/vue-table'
import type { InstitutionLevel, PaginatedApiResponse } from '@/types'
import type { DataTableQuery } from '@/composables/useDataTable'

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
  refresh
} = useDataTable<InstitutionLevel>(
  (params: DataTableQuery): Promise<PaginatedApiResponse<InstitutionLevel>> => {
    return institutionLevelService.getInstitutionLevelsWithParams(params)
  },
  10
)

const dataTableRef = ref()

// Modal state
const modalOpen = ref(false)
const deleteDialogOpen = ref(false)
const bulkDeleteDialogOpen = ref(false)
const loading = ref(false)
const bulkDeleting = ref(false)
const editingInstitutionLevel = ref<InstitutionLevel | null>(null)
const institutionLevelToDelete = ref<InstitutionLevel | null>(null)
const selectedRows = ref<InstitutionLevel[]>([])

// Columns
const columns: ColumnDef<InstitutionLevel, any>[] = [
  {
    id: 'code',
    accessorKey: 'code',
    header: ({ column }) => h(DataTableColumnHeader, { column, title: 'Kode' })
  },
  {
    id: 'name',
    accessorKey: 'name',
    header: ({ column }) => h(DataTableColumnHeader, { column, title: 'Nama' })
  },
  {
    id: 'ministry',
    accessorKey: 'ministry',
    header: ({ column }) => h(DataTableColumnHeader, { column, title: 'Kementerian' })
  },
  {
    id: 'created_at',
    accessorKey: 'created_at',
    header: ({ column }) => h(DataTableColumnHeader, { column, title: 'Dibuat' })
  },
  {
    id: 'actions',
    header: 'Aksi',
    cell: () => h('div')
  }
]

// Helpers
const formatDate = (date?: string) => {
  if (!date) return '-'
  return new Date(date).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric'
  })
}

// Handlers
const handleSortChange = ({
  column,
  direction
}: {
  column: string
  direction: 'asc' | 'desc' | null
}) => {
  changeSorting(column, direction)
}

const handleSelectionChange = (rows: InstitutionLevel[]) => {
  selectedRows.value = rows
}

const openCreateModal = () => {
  editingInstitutionLevel.value = null
  modalOpen.value = true
}

const openEditModal = (institutionLevel: InstitutionLevel) => {
  editingInstitutionLevel.value = institutionLevel
  modalOpen.value = true
}

const openDeleteDialog = (institutionLevel: InstitutionLevel) => {
  institutionLevelToDelete.value = institutionLevel
  deleteDialogOpen.value = true
}

const handleBulkDelete = (rows: InstitutionLevel[]) => {
  selectedRows.value = rows
  bulkDeleteDialogOpen.value = true
}

// Actions
const handleSaved = async () => {
  await refresh()
}

const confirmDelete = async () => {
  if (loading.value) return
  if (!institutionLevelToDelete.value) return

  loading.value = true
  try {
    const success = await institutionLevelService.deleteInstitutionLevel(
      institutionLevelToDelete.value.id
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
      selectedRows.value.map((r) => institutionLevelService.deleteInstitutionLevel(r.id))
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
