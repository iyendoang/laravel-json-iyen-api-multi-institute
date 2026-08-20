import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { authService } from '@/services/auth.service'
import { sidoelEncrypt, sidoelDecrypt } from '@/utils/encryption'
import type { User, LoginCredentials, RegisterData, AuthResponse, LoginContext } from '@/types'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const token = ref<string | null>(localStorage.getItem('token'))
  const permissions = ref<string[]>([])
  const roles = ref<string[]>([])
  const role = ref<string | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)

  // ============================================
  // Context State
  // ============================================
  const loginContext = ref<LoginContext | null>(
    localStorage.getItem('login_context')
      ? JSON.parse(localStorage.getItem('login_context')!)
      : null
  )
  const activeInstitution = ref<string | null>(localStorage.getItem('active_institution'))
  const activeAcademicYear = ref<string | null>(localStorage.getItem('active_academic_year'))

  // ============================================
  // Getters
  // ============================================
  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => role.value === 'admin' || role.value === 'super-admin')
  const isSuperAdmin = computed(() => role.value === 'super-admin')

  const activeInstitutionNpsn = computed(() => {
    return activeInstitution.value ? sidoelDecrypt(activeInstitution.value) : null
  })

  const activeAcademicYearId = computed(() => {
    return activeAcademicYear.value ? sidoelDecrypt(activeAcademicYear.value) : null
  })

  // 🔥 1. Cek dari backend (user.active_institution)
  const currentInstitution = computed(() => {
    if (user.value?.active_institution) {
      return user.value.active_institution
    }

    const npsn = activeInstitutionNpsn.value
    return user.value?.institutions?.find((i) => i.npsn === npsn) || null
  })

  const currentInstitutionName = computed(() => {
    return currentInstitution.value?.name || 'Pilih Lembaga'
  })

  // 🔥 Current academic year dari backend
  const currentAcademicYear = computed(() => {
    return user.value?.active_academic_year || null
  })

  const currentAcademicYearName = computed(() => {
    return currentAcademicYear.value?.name || 'Pilih Tahun'
  })

  // ============================================
  // Actions
  // ============================================
  function setAuth(data: AuthResponse) {
    token.value = data.access_token
    user.value = data.user
    role.value = data.user.role
    roles.value = data.user.role ? [data.user.role] : []
    permissions.value = data.user.permissions || []
    loginContext.value = data.context || null
    localStorage.setItem('token', data.access_token)

    if (loginContext.value) {
      localStorage.setItem('login_context', JSON.stringify(loginContext.value))
    } else {
      localStorage.removeItem('login_context')
    }

    error.value = null

    if (data.context) {
      autoSetContext(data.context)
    }
  }

  function autoSetContext(context: LoginContext) {
    if (context.is_super_admin) {
      clearContext()
      return
    }

    if (!context.need_select_context && context.default_institution) {
      setActiveInstitution(context.default_institution.npsn)

      if (context.default_academic_year) {
        setActiveAcademicYear(context.default_academic_year.id)
      }
    }
  }

  function setActiveInstitution(npsn: string) {
    const encrypted = sidoelEncrypt(npsn)
    activeInstitution.value = encrypted
    localStorage.setItem('active_institution', encrypted || '')
  }

  function setActiveAcademicYear(yearId: string) {
    const encrypted = sidoelEncrypt(yearId)
    activeAcademicYear.value = encrypted
    localStorage.setItem('active_academic_year', encrypted || '')
  }

  function clearContext() {
    activeInstitution.value = null
    activeAcademicYear.value = null
    localStorage.removeItem('active_institution')
    localStorage.removeItem('active_academic_year')
  }

  function clearAuth() {
    user.value = null
    token.value = null
    role.value = null
    roles.value = []
    permissions.value = []
    loginContext.value = null
    error.value = null
    clearContext()
    localStorage.removeItem('token')
    localStorage.removeItem('login_context')
  }

  async function login(credentials: LoginCredentials): Promise<boolean> {
    loading.value = true
    error.value = null
    try {
      const response = await authService.login(credentials)
      setAuth(response)
      return true
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Login gagal'
      return false
    } finally {
      loading.value = false
    }
  }

  async function register(userData: RegisterData): Promise<boolean> {
    loading.value = true
    error.value = null
    try {
      const response = await authService.register(userData)
      setAuth(response)
      return true
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Registrasi gagal'
      return false
    } finally {
      loading.value = false
    }
  }

  async function logout(): Promise<void> {
    try {
      await authService.logout()
    } catch (err) {
      console.warn('Logout error:', err)
    } finally {
      clearAuth()
      window.location.href = '/'
    }
  }

  async function fetchUser(): Promise<boolean> {
    try {
      const userData = await authService.me()
      user.value = userData
      role.value = userData.role
      roles.value = userData.role ? [userData.role] : []
      permissions.value = userData.permissions || []

      // 🔥 Set context dari backend response
      if (userData.active_institution) {
        setActiveInstitution(userData.active_institution.npsn)
      }

      if (userData.active_academic_year) {
        setActiveAcademicYear(userData.active_academic_year.id)
      }

      // Load loginContext dari localStorage jika belum ada
      if (!loginContext.value) {
        const storedContext = localStorage.getItem('login_context')
        if (storedContext) {
          loginContext.value = JSON.parse(storedContext)
        } else {
          const institutionCount = userData.institutions?.length || 0

          if (userData.role === 'super-admin') {
            loginContext.value = {
              need_select_context: false,
              is_super_admin: true,
              institution_count: 0
            }
          } else if (institutionCount > 1) {
            loginContext.value = {
              need_select_context: true,
              is_super_admin: false,
              institution_count: institutionCount,
              academic_years: []
            }
          } else if (institutionCount === 1) {
            loginContext.value = {
              need_select_context: false,
              is_super_admin: false,
              institution_count: 1,
              default_institution: {
                npsn: userData.institutions![0].npsn,
                name: userData.institutions![0].name,
                logo: userData.institutions![0].logo
              },
              default_academic_year: userData.active_academic_year || null
            }
          } else {
            loginContext.value = {
              need_select_context: false,
              is_super_admin: false,
              institution_count: 0,
              message: 'Anda belum memiliki lembaga. Hubungi administrator.'
            }
          }

          localStorage.setItem('login_context', JSON.stringify(loginContext.value))
        }
      }

      return true
    } catch (err) {
      console.warn('Fetch user error:', err)
      return false
    }
  }

  function hasPermission(permission: string): boolean {
    if (permissions.value.includes('*')) return true
    return permissions.value.includes(permission)
  }

  function hasAnyPermission(permissionsList: string[]): boolean {
    if (permissions.value.includes('*')) return true
    return permissionsList.some((p) => permissions.value.includes(p))
  }

  function hasAllPermissions(permissionsList: string[]): boolean {
    if (permissions.value.includes('*')) return true
    return permissionsList.every((p) => permissions.value.includes(p))
  }

  function hasRole(roleName: string): boolean {
    return role.value === roleName || roles.value.includes(roleName)
  }

  function hasAnyRole(rolesList: string[]): boolean {
    return rolesList.some((r) => role.value === r || roles.value.includes(r))
  }

  return {
    // State
    user,
    token,
    permissions,
    roles,
    role,
    loading,
    error,
    loginContext,
    activeInstitution,
    activeAcademicYear,
    // Getters
    isAuthenticated,
    isAdmin,
    isSuperAdmin,
    activeInstitutionNpsn,
    activeAcademicYearId,
    currentInstitution,
    currentInstitutionName,
    currentAcademicYear,
    currentAcademicYearName,
    // Actions
    setAuth,
    clearAuth,
    login,
    register,
    logout,
    fetchUser,
    setActiveInstitution,
    setActiveAcademicYear,
    clearContext,
    hasPermission,
    hasAnyPermission,
    hasAllPermissions,
    hasRole,
    hasAnyRole
  }
})
