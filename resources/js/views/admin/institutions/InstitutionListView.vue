<template>
  <div class="space-y-4">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold">Institusi</h2>
        <p class="text-muted-foreground text-xs">Kelola data institusi pendidikan</p>
      </div>
      <Button
        v-if="authStore.hasPermission('create-institutions')"
        size="sm"
        @click="router.push('/admin/institutions/create')"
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
          :filter="levelFilter"
          :filter-options="levelFilterOptions"
          filter-label="Jenjang"
          filter-placeholder="Semua Jenjang"
          :loading="isInitialLoading"
          :selectable="authStore.hasPermission('delete-institutions')"
          :show-bulk-delete="authStore.hasPermission('delete-institutions')"
          :show-all-per-page="true"
          :skeleton-rows="5"
          :skeleton-columns="[
            { label: 'Institusi', type: 'avatar-text', width: '250px' },
            { label: 'Jenjang', type: 'badge', width: '80px' },
            { label: 'Status', type: 'badge', width: '80px' },
            { label: 'Alamat', type: 'text', width: '200px' },
            { label: 'Aksi', type: 'actions' }
          ]"
          empty-title="Tidak ada institusi"
          empty-description="Institusi tidak ditemukan atau belum ada data."
          @sort-change="handleSortChange"
          @page-change="changePage"
          @per-page-change="changePerPage"
          @update:search="(v) => (search = v)"
          @update:filter="(v) => (levelFilter = v)"
          @selection-change="handleSelectionChange"
          @bulk-delete="handleBulkDelete"
        >
          <!-- Cell: name -->
          <template #cell-name="{ row }">
            <div class="flex items-center gap-2.5">
              <!-- Logo Institusi -->
              <img
                v-if="row.logo"
                :src="row.logo"
                :alt="row.name"
                class="bg-background h-8 w-8 rounded-full border object-contain p-0.5"
                @error="handleLogoError($event)"
              />
              <div
                v-else
                class="bg-primary/10 flex h-8 w-8 items-center justify-center rounded-full"
              >
                <School class="text-primary h-4 w-4" />
              </div>

              <div class="leading-tight">
                <div class="text-xs font-medium">{{ row.name }}</div>
                <div class="text-muted-foreground font-mono text-[10px]">
                  NPSN: {{ row.npsn }}
                  <span v-if="row.nsm" class="text-muted-foreground/70"> • NSM: {{ row.nsm }}</span>
                </div>
              </div>
            </div>
          </template>

          <!-- Cell: institution_level -->
          <template #cell-institution_level="{ row }">
            <Badge variant="outline" class="font-mono text-[10px]">
              {{ row.institution_level?.code }}
            </Badge>
          </template>

          <!-- Cell: status -->
          <template #cell-status="{ row }">
            <div class="flex flex-col gap-1">
              <Badge
                :variant="row.status === 'negeri' ? 'default' : 'secondary'"
                class="text-[10px]"
              >
                {{ row.status_label }}
              </Badge>
              <Badge :variant="row.is_active ? 'outline' : 'destructive'" class="text-[9px]">
                {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
              </Badge>
            </div>
          </template>

          <!-- Cell: address -->
          <template #cell-address="{ row }">
            <span class="text-muted-foreground text-xs">{{ row.short_address || '-' }}</span>
          </template>

          <!-- Cell: actions -->
          <template #cell-actions="{ row }">
            <div class="flex items-center gap-0.5">
              <!-- Toggle Status Aktif -->
              <Button
                v-if="authStore.hasPermission('edit-institutions')"
                variant="ghost"
                size="icon-sm"
                class="h-8 w-8"
                :title="row.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                :disabled="togglingNpsn === row.npsn"
                @click.stop="handleToggleStatus(row)"
              >
                <Loader2 v-if="togglingNpsn === row.npsn" class="h-3.5 w-3.5 animate-spin" />
                <CheckCircle2 v-else-if="row.is_active" class="h-3.5 w-3.5 text-green-600" />
                <Circle v-else class="h-3.5 w-3.5 text-gray-400" />
              </Button>

              <DataTableActions
                mode="buttons"
                :has-edit="authStore.hasPermission('edit-institutions')"
                :has-delete="authStore.hasPermission('delete-institutions')"
                @edit="router.push(`/admin/institutions/${row.npsn}/edit`)"
                @delete="openDeleteDialog(row)"
              />
            </div>
          </template>
        </DataTable>
      </CardContent>
    </Card>

    <!-- Delete Single Confirmation -->
    <ConfirmDialog
      v-model:open="deleteDialogOpen"
      title="Hapus Institusi"
      :description="`Yakin ingin menghapus institusi ${institutionToDelete?.name}?`"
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
      :description="`Yakin ingin menghapus ${selectedRows.length} institusi terpilih?`"
      :confirm-text="`Hapus ${selectedRows.length} Institusi`"
      cancel-text="Batal"
      :loading="bulkDeleting"
      variant="danger"
      @confirm="confirmBulkDelete"
      @cancel="bulkDeleteDialogOpen = false"
    >
      <div class="bg-muted/30 max-h-32 overflow-y-auto rounded-md p-2">
        <div v-for="row in selectedRows" :key="row.npsn" class="flex items-center gap-2 py-0.5">
          <img
            v-if="row.logo"
            :src="row.logo"
            :alt="row.name"
            class="h-5 w-5 rounded-full border object-contain"
            @error="handleLogoError($event)"
          />
          <School v-else class="text-muted-foreground h-3 w-3" />
          <span class="text-[11px]">{{ row.name }}</span>
          <span class="text-muted-foreground font-mono text-[10px]">({{ row.npsn }})</span>
        </div>
      </div>
    </ConfirmDialog>
  </div>
</template>

<script setup lang="ts">
import {h, ref, watch, onMounted} from 'vue'
import {useRouter} from 'vue-router'
import {useAuthStore} from '@/stores/auth-store'
import {useDataTable} from '@/composables/useDataTable'
import {institutionService} from '@/services/admin/institution.service'
import {institutionLevelService} from '@/services/admin/institution-level.service'
import DataTable from '@/components/data-table/DataTable.vue'
import DataTableColumnHeader from '@/components/data-table/DataTableColumnHeader.vue'
import DataTableActions from '@/components/data-table/DataTableActions.vue'
import ConfirmDialog from '@/components/shared/confirm-dialog.vue'
import {Button} from '@/components/ui/button'
import {Card, CardContent} from '@/components/ui/card'
import {Badge} from '@/components/ui/badge'
import {Plus, School, Loader2, CheckCircle2, Circle} from 'lucide-vue-next'
import type {ColumnDef} from '@tanstack/vue-table'
import type {Institution, PaginatedApiResponse} from '@/types'
import type {DataTableQuery} from '@/composables/useDataTable'
import type {FilterOption} from '@/components/data-table/DataTableFilter.vue'

const router = useRouter()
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
} = useDataTable<Institution>(
  (params: DataTableQuery): Promise<PaginatedApiResponse<Institution>> => {
    return institutionService.getInstitutionsWithParams(params)
  },
  10
)

const dataTableRef = ref()

// Filter Jenjang
const levelFilter = ref('all')
const levelFilterOptions = ref<FilterOption[]>([])

// Toggle state
const togglingNpsn = ref<string | null>(null)

// Watch filter jenjang
watch(levelFilter, (value) => {
  setFilter('institution_level_id', value === 'all' ? undefined : value)
})

// Load jenjang options untuk filter
onMounted(async () => {
  const levels = await institutionLevelService.getAllInstitutionLevels()
  levelFilterOptions.value = levels.map((level) => ({
    value: String(level.id),
    label: level.name
  }))
})

const deleteDialogOpen = ref(false)
const bulkDeleteDialogOpen = ref(false)
const loading = ref(false)
const bulkDeleting = ref(false)
const institutionToDelete = ref<Institution | null>(null)
const selectedRows = ref<Institution[]>([])

const columns: ColumnDef<Institution, any>[] = [
  {
    id: 'name',
    accessorKey: 'name',
    header: ({column}) => h(DataTableColumnHeader, {column, title: 'Institusi'})
  },
  {
    id: 'institution_level',
    accessorKey: 'institution_level',
    header: 'Jenjang'
  },
  {
    id: 'status',
    accessorKey: 'status',
    header: 'Status'
  },
  {
    id: 'address',
    accessorKey: 'address',
    header: 'Alamat'
  },
  {
    id: 'actions',
    header: 'Aksi',
    cell: () => h('div')
  }
]

// Handle logo error (fallback ke icon)
const handleLogoError = (event: Event) => {
  const img = event.target as HTMLImageElement
  img.style.display = 'none'
  // Tampilkan fallback icon
  const parent = img.parentElement
  if (parent) {
    const fallback = document.createElement('div')
    fallback.className = 'bg-primary/10 flex h-8 w-8 items-center justify-center rounded-full'
    fallback.innerHTML = '<svg class="text-primary h-4 w-4">...</svg>'
    parent.insertBefore(fallback, img)
  }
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

const handleSelectionChange = (rows: Institution[]) => {
  selectedRows.value = rows
}

const openDeleteDialog = (institution: Institution) => {
  institutionToDelete.value = institution
  deleteDialogOpen.value = true
}

const handleBulkDelete = (rows: Institution[]) => {
  selectedRows.value = rows
  bulkDeleteDialogOpen.value = true
}

// Toggle status handler
const handleToggleStatus = async (institution: Institution) => {
  if (togglingNpsn.value) return

  togglingNpsn.value = institution.npsn

  try {
    const success = await institutionService.toggleInstitutionStatus(institution.npsn)
    if (success) {
      await refresh()
    }
  } catch (error) {
    console.warn('Toggle status error:', error)
  } finally {
    togglingNpsn.value = null
  }
}

const confirmDelete = async () => {
  if (loading.value) return
  if (!institutionToDelete.value) return

  loading.value = true
  try {
    const success = await institutionService.deleteInstitution(institutionToDelete.value.npsn)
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
      selectedRows.value.map((institution) =>
        institutionService.deleteInstitution(institution.npsn)
      )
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