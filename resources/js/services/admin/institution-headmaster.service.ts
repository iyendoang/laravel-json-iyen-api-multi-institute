import api from '@/lib/api'
import { unwrapOrThrow } from '@/utils/services-helper'
import type {
  ApiResponse, CreateInstitutionHeadmasterData,
  InstitutionHeadmaster,
  PaginatedApiResponse, UpdateInstitutionHeadmasterData
} from '@/types'
import type { DataTableQuery } from '@/composables/useDataTable'

export const institutionHeadmasterService = {
  /**
   * Get institution headmasters dengan params untuk DataTable
   * DataTable handle error sendiri
   */
  async getInstitutionHeadmastersWithParams(
    params: DataTableQuery
  ): Promise<PaginatedApiResponse<InstitutionHeadmaster>> {
    const { data } = await api.get<PaginatedApiResponse<InstitutionHeadmaster>>(
      '/admin/institution-headmasters',
      { params }
    )
    return data
  },

  /**
   * Get semua institution headmasters untuk dropdown/select
   */
  async getAllInstitutionHeadmasters(): Promise<InstitutionHeadmaster[]> {
    const { data } = await api.get<ApiResponse<InstitutionHeadmaster[]>>(
      '/admin/institution-headmasters?per_page=all'
    )
    return unwrapOrThrow(data, {
      showError: true,
      errorMessage: 'Gagal mengambil data kepala sekolah'
    })
  },

  /**
   * Get headmaster by institution dan tahun akademik
   */
  async getHeadmasterByInstitutionAndYear(
    npsn: string,
    academicYearId: string
  ): Promise<InstitutionHeadmaster | null> {
    try {
      const { data } = await api.get<ApiResponse<InstitutionHeadmaster>>(
        `/admin/institution-headmasters/by-institution-year/${npsn}/${academicYearId}`
      )
      return unwrapOrThrow(data, {
        showError: true,
        errorMessage: 'Gagal mengambil data kepala sekolah'
      })
    } catch (error) {
      return null
    }
  },

  /**
   * Get detail institution headmaster by ID
   */
  async getInstitutionHeadmasterById(id: number): Promise<InstitutionHeadmaster> {
    const { data } = await api.get<ApiResponse<InstitutionHeadmaster>>(
      `/admin/institution-headmasters/${id}`
    )
    return unwrapOrThrow(data, {
      showError: true,
      errorMessage: 'Gagal mengambil detail kepala sekolah'
    })
  },

  /**
   * Create institution headmaster - useForm handle error
   * Support upload signature dengan FormData
   */
  async createInstitutionHeadmaster(
    headmasterData: CreateInstitutionHeadmasterData
  ): Promise<ApiResponse<InstitutionHeadmaster>> {
    const formData = new FormData()

    // Append semua field ke FormData
    Object.entries(headmasterData).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        if (key === 'signature' && value instanceof File) {
          // Jika file signature
          formData.append('signature', value)
        } else {
          // Field lainnya
          formData.append(key, String(value))
        }
      }
    })

    const { data } = await api.post<ApiResponse<InstitutionHeadmaster>>(
      '/admin/institution-headmasters',
      formData,
      {
        headers: {
          'Content-Type': 'multipart/form-data'
        }
      }
    )
    return data
  },

  /**
   * Update institution headmaster - useForm handle error
   * Support upload signature dengan FormData
   */
  async updateInstitutionHeadmaster(
    id: number,
    headmasterData: UpdateInstitutionHeadmasterData
  ): Promise<ApiResponse<InstitutionHeadmaster>> {
    const formData = new FormData()

    // Append semua field ke FormData
    Object.entries(headmasterData).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        if (key === 'signature' && value instanceof File) {
          // Jika file signature baru
          formData.append('signature', value)
        } else if (key === 'remove_signature' && value === true) {
          // Jika request hapus signature
          formData.append('remove_signature', '1')
        } else {
          // Field lainnya
          formData.append(key, String(value))
        }
      }
    })

    // Laravel tidak support PUT dengan FormData secara native
    // Gunakan POST dengan _method PUT
    formData.append('_method', 'PUT')

    const { data } = await api.post<ApiResponse<InstitutionHeadmaster>>(
      `/admin/institution-headmasters/${id}`,
      formData,
      {
        headers: {
          'Content-Type': 'multipart/form-data'
        }
      }
    )
    return data
  },

  /**
   * Delete institution headmaster - unwrapOrThrow untuk toast + error handling
   */
  async deleteInstitutionHeadmaster(id: number): Promise<boolean> {
    try {
      const { data } = await api.delete<ApiResponse>(`/admin/institution-headmasters/${id}`)
      unwrapOrThrow(data, {
        showSuccess: true,
        successMessage: 'Kepala sekolah berhasil dihapus',
        showError: true,
        errorMessage: 'Gagal menghapus kepala sekolah'
      })
      return true
    } catch (error) {
      return false
    }
  },

  /**
   * Bulk delete institution headmasters
   */
  async bulkDeleteInstitutionHeadmasters(ids: number[]): Promise<boolean> {
    try {
      const results = await Promise.all(ids.map((id) => this.deleteInstitutionHeadmaster(id)))
      return results.every(Boolean)
    } catch (error) {
      return false
    }
  }
}
