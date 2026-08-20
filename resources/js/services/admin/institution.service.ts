import api from '@/lib/api'
import { unwrapOrThrow } from '@/utils/services-helper'
import type {
  ApiResponse,
  CreateInstitutionData,
  Institution,
  PaginatedApiResponse,
  UpdateInstitutionData
} from '@/types'
import type { DataTableQuery } from '@/composables/useDataTable'

export const institutionService = {
  /**
   * Get institutions dengan params untuk DataTable
   * DataTable handle error sendiri
   */
  async getInstitutionsWithParams(
    params: DataTableQuery
  ): Promise<PaginatedApiResponse<Institution>> {
    const { data } = await api.get<PaginatedApiResponse<Institution>>('/admin/institutions', {
      params
    })
    return data
  },

  /**
   * Get semua institutions untuk dropdown/select
   */
  async getAllInstitutions(): Promise<Institution[]> {
    const { data } = await api.get<ApiResponse<Institution[]>>('/admin/institutions/all')
    return unwrapOrThrow(data, {
      showError: true,
      errorMessage: 'Gagal mengambil data institusi'
    })
  },

  /**
   * Get institutions by level untuk dropdown/select
   */
  async getInstitutionsByLevel(levelId: number): Promise<Institution[]> {
    const { data } = await api.get<ApiResponse<Institution[]>>(
      `/admin/institutions/by-level/${levelId}`
    )
    return unwrapOrThrow(data, {
      showError: true,
      errorMessage: 'Gagal mengambil data institusi'
    })
  },

  /**
   * Get jumlah institusi aktif
   */
  async getInstitutionCount(): Promise<number> {
    const { data } = await api.get<ApiResponse<{ count: number }>>('/admin/institutions/count')
    const result = unwrapOrThrow(data, {
      showError: true,
      errorMessage: 'Gagal mengambil jumlah institusi'
    })
    return result.count
  },

  /**
   * Get detail institution by NPSN
   */
  async getInstitutionByNpsn(npsn: string): Promise<Institution> {
    const { data } = await api.get<ApiResponse<Institution>>(`/admin/institutions/${npsn}`)
    return unwrapOrThrow(data, {
      showError: true,
      errorMessage: 'Gagal mengambil detail institusi'
    })
  },

  /**
   * Create institution - useForm handle error
   * Support upload logo dengan FormData
   */
  async createInstitution(
    institutionData: CreateInstitutionData
  ): Promise<ApiResponse<Institution>> {
    const formData = new FormData()

    // Append semua field ke FormData
    Object.entries(institutionData).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        if (key === 'logo' && value instanceof File) {
          // Jika file logo
          formData.append('logo', value)
        } else if (key === 'is_active') {
          // Boolean diubah ke string
          formData.append(key, value ? '1' : '0')
        } else {
          // Field lainnya
          formData.append(key, String(value))
        }
      }
    })

    const { data } = await api.post<ApiResponse<Institution>>('/admin/institutions', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })
    return data
  },

  /**
   * Update institution - useForm handle error
   * Support upload logo dengan FormData
   */
  async updateInstitution(
    npsn: string,
    institutionData: UpdateInstitutionData
  ): Promise<ApiResponse<Institution>> {
    const formData = new FormData()

    // Append semua field ke FormData
    Object.entries(institutionData).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        if (key === 'logo' && value instanceof File) {
          // Jika file logo baru
          formData.append('logo', value)
        } else if (key === 'remove_logo' && value === true) {
          // Jika request hapus logo
          formData.append('remove_logo', '1')
        } else if (key === 'is_active') {
          // Boolean diubah ke string
          formData.append(key, value ? '1' : '0')
        } else {
          // Field lainnya
          formData.append(key, String(value))
        }
      }
    })

    // Jika tidak ada logo yang diupload, gunakan PUT dengan JSON
    // Laravel tidak support PUT dengan FormData secara native
    // Gunakan POST dengan _method PUT
    formData.append('_method', 'PUT')

    const { data } = await api.post<ApiResponse<Institution>>(
      `/admin/institutions/${npsn}`,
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
   * Delete institution - unwrapOrThrow untuk toast + error handling
   */
  async deleteInstitution(npsn: string): Promise<boolean> {
    try {
      const { data } = await api.delete<ApiResponse>(`/admin/institutions/${npsn}`)
      unwrapOrThrow(data, {
        showSuccess: true,
        successMessage: 'Institusi berhasil dihapus',
        showError: true,
        errorMessage: 'Gagal menghapus institusi'
      })
      return true
    } catch (error) {
      return false
    }
  },

  /**
   * Bulk delete institutions
   */
  async bulkDeleteInstitutions(npsns: string[]): Promise<boolean> {
    try {
      const results = await Promise.all(npsns.map((npsn) => this.deleteInstitution(npsn)))
      return results.every(Boolean)
    } catch (error) {
      return false
    }
  },

  /**
   * Toggle status aktif/nonaktif institusi
   */
  async toggleInstitutionStatus(npsn: string): Promise<boolean> {
    try {
      const { data } = await api.patch<ApiResponse<Institution>>(
        `/admin/institutions/${npsn}/toggle-active`
      )
      unwrapOrThrow(data, {
        showSuccess: true,
        successMessage: data.message || 'Status institusi berhasil diubah',
        showError: true,
        errorMessage: 'Gagal mengubah status institusi'
      })
      return true
    } catch (error) {
      return false
    }
  },

  /**
   * Activate institusi
   */
  async activateInstitution(npsn: string): Promise<boolean> {
    try {
      const { data } = await api.patch<ApiResponse<Institution>>(
        `/admin/institutions/${npsn}/activate`
      )
      unwrapOrThrow(data, {
        showSuccess: true,
        successMessage: 'Institusi berhasil diaktifkan',
        showError: true,
        errorMessage: 'Gagal mengaktifkan institusi'
      })
      return true
    } catch (error) {
      return false
    }
  },

  /**
   * Deactivate institusi
   */
  async deactivateInstitution(npsn: string): Promise<boolean> {
    try {
      const { data } = await api.patch<ApiResponse<Institution>>(
        `/admin/institutions/${npsn}/deactivate`
      )
      unwrapOrThrow(data, {
        showSuccess: true,
        successMessage: 'Institusi berhasil dinonaktifkan',
        showError: true,
        errorMessage: 'Gagal menonaktifkan institusi'
      })
      return true
    } catch (error) {
      return false
    }
  }
}
