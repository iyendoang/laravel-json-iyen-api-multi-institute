import api from '@/lib/api'
import {unwrapOrThrow} from '@/utils/services-helper'
import type {
  ApiResponse,
  CreateInstitutionLevelData,
  InstitutionLevel,
  PaginatedApiResponse,
  UpdateInstitutionLevelData
} from '@/types'
import type {DataTableQuery} from '@/composables/useDataTable'

export const institutionLevelService = {
  /**
   * Get institution levels dengan params untuk DataTable
   * DataTable handle error sendiri
   */
  async getInstitutionLevelsWithParams(
    params: DataTableQuery
  ): Promise<PaginatedApiResponse<InstitutionLevel>> {
    const {data} = await api.get<PaginatedApiResponse<InstitutionLevel>>(
      '/admin/institution-levels',
      {params}
    )
    return data
  },

  /**
   * Get semua institution levels untuk dropdown/select
   */
  async getAllInstitutionLevels(): Promise<InstitutionLevel[]> {
    const {data} = await api.get<ApiResponse<InstitutionLevel[]>>(
      '/admin/institution-levels/all'
    )
    return unwrapOrThrow(data, {
      showError: true,
      errorMessage: 'Gagal mengambil data jenjang lembaga'
    })
  },

  /**
   * Get detail institution level by ID
   */
  async getInstitutionLevelById(id: number): Promise<InstitutionLevel> {
    const {data} = await api.get<ApiResponse<InstitutionLevel>>(
      `/admin/institution-levels/${id}`
    )
    return unwrapOrThrow(data, {
      showError: true,
      errorMessage: 'Gagal mengambil detail jenjang lembaga'
    })
  },

  /**
   * Create institution level - useForm handle error
   */
  async createInstitutionLevel(
    institutionLevelData: CreateInstitutionLevelData
  ): Promise<ApiResponse<InstitutionLevel>> {
    const {data} = await api.post<ApiResponse<InstitutionLevel>>(
      '/admin/institution-levels',
      institutionLevelData
    )
    return data
  },

  /**
   * Update institution level - useForm handle error
   */
  async updateInstitutionLevel(
    id: number,
    institutionLevelData: UpdateInstitutionLevelData
  ): Promise<ApiResponse<InstitutionLevel>> {
    const {data} = await api.put<ApiResponse<InstitutionLevel>>(
      `/admin/institution-levels/${id}`,
      institutionLevelData
    )
    return data
  },

  /**
   * Delete institution level - unwrapOrThrow untuk toast + error handling
   */
  async deleteInstitutionLevel(id: number): Promise<boolean> {
    try {
      const {data} = await api.delete<ApiResponse>(`/admin/institution-levels/${id}`)
      unwrapOrThrow(data, {
        showSuccess: true,
        successMessage: 'Jenjang lembaga berhasil dihapus',
        showError: true,
        errorMessage: 'Gagal menghapus jenjang lembaga'
      })
      return true
    } catch (error) {
      return false
    }
  }
}