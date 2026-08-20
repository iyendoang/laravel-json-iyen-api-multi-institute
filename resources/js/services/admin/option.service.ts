import api from '@/lib/api'
import { unwrapOrDefault } from '@/utils/services-helper'
import type { ApiResponse, OptionItem } from '@/types'

export const optionService = {
  /**
   * Get permissions untuk dropdown
   * Endpoint: GET /api/v1/admin/options/permissions
   */
  async getPermissionOptions(): Promise<OptionItem[]> {
    const { data } = await api.get<ApiResponse<OptionItem[]>>('/admin/options/permissions')
    return unwrapOrDefault(data, [], {
      showError: true,
      errorMessage: 'Gagal memuat daftar permission'
    })
  },

  /**
   * Get roles untuk dropdown
   * Endpoint: GET /api/v1/admin/options/roles
   */
  async getRoleOptions(): Promise<OptionItem[]> {
    const { data } = await api.get<ApiResponse<OptionItem[]>>('/admin/options/roles')
    return unwrapOrDefault(data, [], {
      showError: true,
      errorMessage: 'Gagal memuat daftar role'
    })
  },

  /**
   * Get users untuk dropdown
   * Endpoint: GET /api/v1/admin/options/users
   */
  async getUserOptions(): Promise<OptionItem[]> {
    const { data } = await api.get<ApiResponse<OptionItem[]>>('/admin/options/users')
    return unwrapOrDefault(data, [], {
      showError: true,
      errorMessage: 'Gagal memuat daftar user'
    })
  },

  /**
   * Get semua permissions untuk role form (dengan detail)
   * Endpoint: GET /api/v1/admin/options/permissions-all
   */
  async getPermissionOptionsAll(): Promise<OptionItem[]> {
    const { data } = await api.get<ApiResponse<OptionItem[]>>('/admin/options/permissions-all')
    return unwrapOrDefault(data, [], {
      showError: true,
      errorMessage: 'Gagal memuat daftar permission'
    })
  },

  /**
   * Get roles untuk assign ke user
   * Endpoint: GET /api/v1/admin/options/roles-all
   */
  async getRoleOptionsAll(): Promise<OptionItem[]> {
    const { data } = await api.get<ApiResponse<OptionItem[]>>('/admin/options/roles-all')
    return unwrapOrDefault(data, [], {
      showError: true,
      errorMessage: 'Gagal memuat daftar role'
    })
  },

  /**
   * Get academic years untuk dropdown
   * Endpoint: GET /api/v1/admin/options/academic-years
   */
  async getAllAcademicYears(): Promise<OptionItem[]> {
    const { data } = await api.get<ApiResponse<OptionItem[]>>('/admin/options/academic-years')
    return unwrapOrDefault(data, [], {
      showError: true,
      errorMessage: 'Gagal memuat daftar tahun akademik'
    })
  },

  /**
   * Get institution levels untuk dropdown
   * Endpoint: GET /api/v1/admin/options/institution-levels
   */
  async getInstitutionLevelOptions(): Promise<OptionItem[]> {
    const { data } = await api.get<ApiResponse<OptionItem[]>>('/admin/options/institution-levels')
    return unwrapOrDefault(data, [], {
      showError: true,
      errorMessage: 'Gagal memuat daftar jenjang lembaga'
    })
  },

  /**
   * Get institutions untuk dropdown
   * Endpoint: GET /api/v1/admin/options/institutions
   */
  async getInstitutionOptions(): Promise<OptionItem[]> {
    const { data } = await api.get<ApiResponse<OptionItem[]>>('/admin/options/institutions')
    return unwrapOrDefault(data, [], {
      showError: true,
      errorMessage: 'Gagal memuat daftar institusi'
    })
  },

  /**
   * Get institutions by level untuk dropdown
   * Endpoint: GET /api/v1/admin/options/institutions/by-level/{levelId}
   */
  async getInstitutionOptionsByLevel(levelId: number): Promise<OptionItem[]> {
    const { data } = await api.get<ApiResponse<OptionItem[]>>(
      `/admin/options/institutions/by-level/${levelId}`
    )
    return unwrapOrDefault(data, [], {
      showError: true,
      errorMessage: 'Gagal memuat daftar institusi'
    })
  }
}
