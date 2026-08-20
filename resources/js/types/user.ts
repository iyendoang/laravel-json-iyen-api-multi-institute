export interface User {
  id: string
  name: string
  email: string
  avatar: string | null
  phone: string | null
  bio: string | null
  address: string | null
  city: string | null
  country: string | null
  postal_code: string | null
  email_verified_at: string | null
  role: string | null
  permissions: string[]
  institutions?: {
    npsn: string
    name: string
    logo?: string | null
    status?: string
    status_label?: string
    address?: string
    is_primary: boolean
  }[]
  primary_institution_npsn?: string | null
  // ============================================
  // 🔥 Active Context
  // ============================================
  active_institution?: {
    npsn: string
    name: string
    logo?: string | null
    status?: string
    status_label?: string
    address?: string
    is_primary: boolean
  } | null
  active_academic_year?: {
    id: string
    name: string
    code: string
    active: boolean
  } | null
  // ============================================
  created_at: string
  updated_at: string
}

export interface CreateUserData {
  name: string
  email: string
  password: string
  avatar?: File | string | null
  phone?: string | null
  bio?: string | null
  address?: string | null
  city?: string | null
  country?: string | null
  postal_code?: string | null
  role?: string
  permissions?: string[]
  institutions?: string[]
  primary_institution_npsn?: string | null
}

export interface UpdateUserData {
  name?: string
  email?: string
  password?: string
  avatar?: File | string | null
  remove_avatar?: boolean
  phone?: string | null
  bio?: string | null
  address?: string | null
  city?: string | null
  country?: string | null
  postal_code?: string | null
  role?: string
  permissions?: string[]
  institutions?: string[]
  primary_institution_npsn?: string | null
}

export interface ProfileData {
  name?: string
  email?: string
  phone?: string | null
  bio?: string | null
  address?: string | null
  city?: string | null
  country?: string | null
  postal_code?: string | null
}

export interface UpdatePasswordData {
  current_password: string
  new_password: string
  new_password_confirmation: string
}
