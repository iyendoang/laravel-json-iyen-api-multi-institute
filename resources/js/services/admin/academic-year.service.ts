import api from '@/lib/api'
import { unwrapOrThrow } from '@/utils/services-helper'
import type {
  AcademicYear,
  ApiResponse,
  CreateAcademicYearData,
  PaginatedApiResponse,
  UpdateAcademicYearData
} from '@/types'
import type { DataTableQuery } from '@/composables/useDataTable'

export const academicYearService = {
  /**
   * Get academic years dengan params untuk DataTable
   * DataTable handle error sendiri
   */
  async getAcademicYearsWithParams(
    params: DataTableQuery
  ): Promise<PaginatedApiResponse<AcademicYear>> {
    const { data } = await api.get<PaginatedApiResponse<AcademicYear>>('/admin/academic-years', {
      params
    })
    return data
  },

  /**
   * Get semua academic years (tanpa pagination)
   * Untuk dropdown/select
   */
  async getAllAcademicYears(): Promise<AcademicYear[]> {
    const { data } = await api.get<ApiResponse<AcademicYear[]>>('/admin/academic-years/all')
    return unwrapOrThrow(data, {
      showError: true,
      errorMessage: 'Gagal mengambil data tahun akademik'
    })
  },

  /**
   * Get academic year aktif
   */
  async getActiveAcademicYear(): Promise<AcademicYear | null> {
    try {
      const { data } = await api.get<ApiResponse<AcademicYear>>('/admin/academic-years/active')
      return unwrapOrThrow(data, {
        showError: true,
        errorMessage: 'Gagal mengambil tahun akademik aktif'
      })
    } catch (error) {
      return null
    }
  },

  /**
   * Get detail academic year by ID
   */
  async getAcademicYearById(id: string): Promise<AcademicYear> {
    const { data } = await api.get<ApiResponse<AcademicYear>>(`/admin/academic-years/${id}`)
    return unwrapOrThrow(data, {
      showError: true,
      errorMessage: 'Gagal mengambil detail tahun akademik'
    })
  },

  /**
   * Create academic year - useForm handle error
   */
  async createAcademicYear(
    academicYearData: CreateAcademicYearData
  ): Promise<ApiResponse<AcademicYear>> {
    const { data } = await api.post<ApiResponse<AcademicYear>>(
      '/admin/academic-years',
      academicYearData
    )
    return data
  },

  /**
   * Update academic year - useForm handle error
   */
  async updateAcademicYear(
    id: string,
    academicYearData: UpdateAcademicYearData
  ): Promise<ApiResponse<AcademicYear>> {
    const { data } = await api.put<ApiResponse<AcademicYear>>(
      `/admin/academic-years/${id}`,
      academicYearData
    )
    return data
  },

  /**
   * Activate academic year (set active dan nonaktifkan lainnya)
   * unwrapOrThrow untuk toast + error handling
   */
  async activateAcademicYear(id: string): Promise<boolean> {
    try {
      const { data } = await api.post<ApiResponse<AcademicYear>>(
        `/admin/academic-years/${id}/activate`
      )
      unwrapOrThrow(data, {
        showSuccess: true,
        successMessage: 'Tahun akademik berhasil diaktifkan',
        showError: true,
        errorMessage: 'Gagal mengaktifkan tahun akademik'
      })
      return true
    } catch (error) {
      return false
    }
  },

  /**
   * Delete academic year - unwrapOrThrow untuk toast + error handling
   */
  async deleteAcademicYear(id: string): Promise<boolean> {
    try {
      const { data } = await api.delete<ApiResponse>(`/admin/academic-years/${id}`)
      unwrapOrThrow(data, {
        showSuccess: true,
        successMessage: 'Tahun akademik berhasil dihapus',
        showError: true,
        errorMessage: 'Gagal menghapus tahun akademik'
      })
      return true
    } catch (error) {
      return false
    }
  }
}
