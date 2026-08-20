<template>
  <div class="space-y-4">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold">Tahun Akademik</h2>
        <p class="text-muted-foreground text-xs">Kelola tahun akademik</p>
      </div>
      <Button
        v-if="authStore.hasPermission('create-academic-years')"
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
          :selectable="authStore.hasPermission('delete-academic-years')"
          :show-bulk-delete="authStore.hasPermission('delete-academic-years')"
          :show-all-per-page="true"
          :skeleton-rows="5"
          :skeleton-columns="[
            { label: 'Kode', type: 'text', width: '100px' },
            { label: 'Nama', type: 'text', width: '200px' },
            { label: 'Status', type: 'badge', width: '100px' },
            { label: 'Dibuat', type: 'text', width: '120px' },
            { label: 'Aksi', type: 'actions' }
          ]"
          empty-title="Tidak ada tahun akademik"
          empty-description="Tahun akademik tidak ditemukan atau belum ada data."
          @sort-change="handleSortChange"
          @page-change="changePage"
          @per-page-change="changePerPage"
          @update:search="(v) => (search = v)"
          @selection-change="handleSelectionChange"
          @bulk-delete="handleBulkDelete"
        >
          <!-- Cell: code -->
          <template #cell-code="{ row }">
            <span class="font-mono text-xs font-medium">{{ row.code }}</span>
          </template>

          <!-- Cell: name -->
          <template #cell-name="{ row }">
            <div class="flex items-center gap-2">
              <CalendarDays class="text-primary/70 h-3.5 w-3.5" />
              <span class="text-xs font-medium">{{ row.name }}</span>
            </div>
          </template>

          <!-- Cell: active -->
          <template #cell-active="{ row }">
            <Badge :variant="row.active ? 'default' : 'secondary'" class="text-[10px]">
              {{ row.active ? 'Aktif' : 'Tidak Aktif' }}
            </Badge>
          </template>

          <!-- Cell: created_at -->
          <template #cell-created_at="{ row }">
            <span class="text-muted-foreground text-xs">{{ formatDate(row.created_at) }}</span>
          </template>

          <!-- Cell: actions -->
          <template #cell-actions="{ row }">
            <DataTableActions
              mode="buttons"
              :has-edit="authStore.hasPermission('edit-academic-years')"
              :has-delete="authStore.hasPermission('delete-academic-years') && !row.active"
              :has-activate="authStore.hasPermission('edit-academic-years') && !row.active"
              activate-label="Aktifkan"
              @edit="openEditModal(row)"
              @delete="openDeleteDialog(row)"
              @activate="handleActivate(row)"
            />
          </template>
        </DataTable>
      </CardContent>
    </Card>

    <!-- Form Dialog -->
    <FormAcademicYearDialog
      v-model:open="modalOpen"
      :academic-year="editingAcademicYear"
      @saved="handleSaved"
    />

    <!-- Delete Single Confirmation -->
    <ConfirmDialog
      v-model:open="deleteDialogOpen"
      title="Hapus Tahun Akademik"
      :description="`Yakin ingin menghapus tahun akademik ${academicYearToDelete?.name}?`"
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
      :description="`Yakin ingin menghapus ${selectedRows.length} tahun akademik terpilih?`"
      :confirm-text="`Hapus ${selectedRows.length} Tahun Akademik`"
      cancel-text="Batal"
      :loading="bulkDeleting"
      variant="danger"
      @confirm="confirmBulkDelete"
      @cancel="bulkDeleteDialogOpen = false"
    >
      <div class="bg-muted/30 max-h-32 overflow-y-auto rounded-md p-2">
        <div v-for="row in selectedRows" :key="row.id" class="flex items-center gap-2 py-0.5">
          <CalendarDays class="text-muted-foreground h-3 w-3" />
          <span class="text-[11px]">{{ row.name }}</span>
          <Badge v-if="row.active" variant="default" class="text-[9px]">Aktif</Badge>
        </div>
      </div>
    </ConfirmDialog>

    <!-- Activate Confirmation -->
    <ConfirmDialog
      v-model:open="activateDialogOpen"
      title="Aktifkan Tahun Akademik"
      :description="`Aktifkan tahun akademik ${academicYearToActivate?.name}? Tahun akademik lain akan dinonaktifkan.`"
      confirm-text="Aktifkan"
      cancel-text="Batal"
      :loading="activating"
      @confirm="confirmActivate"
      @cancel="activateDialogOpen = false"
    />
  </div>
</template>

<script setup lang="ts">
import { h, ref } from 'vue'
import { useAuthStore } from '@/stores/auth-store'
import { useDataTable } from '@/composables/useDataTable'
import { academicYearService } from '@/services/admin/academic-year.service'
import DataTable from '@/components/data-table/DataTable.vue'
import DataTableColumnHeader from '@/components/data-table/DataTableColumnHeader.vue'
import DataTableActions from '@/components/data-table/DataTableActions.vue'
import ConfirmDialog from '@/components/shared/confirm-dialog.vue'
import FormAcademicYearDialog from './partials/FormAcademicYearDialog.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Plus, CalendarDays } from 'lucide-vue-next'
import type { ColumnDef } from '@tanstack/vue-table'
import type { AcademicYear, PaginatedApiResponse } from '@/types'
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
} = useDataTable<AcademicYear>(
  (params: DataTableQuery): Promise<PaginatedApiResponse<AcademicYear>> => {
    return academicYearService.getAcademicYearsWithParams(params)
  },
  10
)

const dataTableRef = ref()

// Modal state
const modalOpen = ref(false)
const deleteDialogOpen = ref(false)
const bulkDeleteDialogOpen = ref(false)
const activateDialogOpen = ref(false)
const loading = ref(false)
const bulkDeleting = ref(false)
const activating = ref(false)
const editingAcademicYear = ref<AcademicYear | null>(null)
const academicYearToDelete = ref<AcademicYear | null>(null)
const academicYearToActivate = ref<AcademicYear | null>(null)
const selectedRows = ref<AcademicYear[]>([])

// Columns
const columns: ColumnDef<AcademicYear, any>[] = [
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
    id: 'active',
    accessorKey: 'active',
    header: 'Status'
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

const handleSelectionChange = (rows: AcademicYear[]) => {
  selectedRows.value = rows
}

const openCreateModal = () => {
  editingAcademicYear.value = null
  modalOpen.value = true
}

const openEditModal = (academicYear: AcademicYear) => {
  editingAcademicYear.value = academicYear
  modalOpen.value = true
}

const openDeleteDialog = (academicYear: AcademicYear) => {
  academicYearToDelete.value = academicYear
  deleteDialogOpen.value = true
}

const handleActivate = (academicYear: AcademicYear) => {
  academicYearToActivate.value = academicYear
  activateDialogOpen.value = true
}

const handleBulkDelete = (rows: AcademicYear[]) => {
  // Filter out active academic years
  selectedRows.value = rows.filter((r) => !r.active)

  if (selectedRows.value.length === 0) {
    // Show message if all selected are active
    return
  }

  bulkDeleteDialogOpen.value = true
}

// Actions
const handleSaved = async () => {
  await refresh()
}

const confirmDelete = async () => {
  if (loading.value) return
  if (!academicYearToDelete.value) return

  loading.value = true
  try {
    const success = await academicYearService.deleteAcademicYear(academicYearToDelete.value.id)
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

const confirmActivate = async () => {
  if (activating.value) return
  if (!academicYearToActivate.value) return

  activating.value = true
  try {
    const success = await academicYearService.activateAcademicYear(academicYearToActivate.value.id)
    if (success) {
      activateDialogOpen.value = false
      await refresh()
    }
  } catch (error: any) {
    console.warn('Activate error:', error)
  } finally {
    activating.value = false
  }
}

const confirmBulkDelete = async () => {
  if (bulkDeleting.value) return
  if (selectedRows.value.length === 0) return

  bulkDeleting.value = true
  try {
    const results = await Promise.all(
      selectedRows.value.map((r) => academicYearService.deleteAcademicYear(r.id))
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
