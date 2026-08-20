import type {User} from './user'

// ============================================
// AUTH TYPES
// ============================================

export interface LoginCredentials {
  email: string
  password: string
}

export interface RegisterData {
  name: string
  email: string
  password: string
  password_confirmation: string
}

export interface AcademicYearContext {
  id: string
  name: string
  code: string
  active: boolean
}

export interface LoginContext {
  need_select_context: boolean
  is_super_admin: boolean
  institution_count: number
  default_institution?: {
    npsn: string
    name: string
    logo?: string | null
  }
  default_academic_year?: {
    id: string
    name: string
    code: string
  } | null
  academic_years?: AcademicYearContext[]
  message?: string
}

export interface AuthResponse {
  user: User
  access_token: string
  token_type: string
  expires_in: number
  context?: LoginContext
}

export interface LoginResponse {
  status: 'success'
  message: string
  data: AuthResponse
}

export interface RegisterResponse {
  status: 'success'
  message: string
  data: AuthResponse
}