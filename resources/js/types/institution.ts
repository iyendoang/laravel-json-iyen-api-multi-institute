import { InstitutionLevel } from '@/types/institution-level'
import { InstitutionHeadmaster } from '@/types/institution-headmaster'

export interface Institution {
  npsn: string
  nsm?: string | null
  name: string
  slug: string
  logo?: string | null
  logo_url?: string | null
  institution_level_id: number
  institution_level?: InstitutionLevel
  status: 'negeri' | 'swasta'
  status_label?: string
  address?: string
  village?: string
  sub_district?: string
  district?: string
  province?: string
  postal_code?: string
  full_address?: string
  short_address?: string
  phone?: string
  email?: string
  website?: string
  is_active: boolean
  is_madrasah?: boolean
  identifier?: string
  headmasters?: InstitutionHeadmaster[]
  created_at?: string
  updated_at?: string
  deleted_at?: string
}

export interface CreateInstitutionData {
  npsn: string
  nsm?: string | null
  name: string
  logo?: File | null
  institution_level_id: number
  status: 'negeri' | 'swasta'
  address?: string
  village?: string
  sub_district?: string
  district?: string
  province?: string
  postal_code?: string
  phone?: string
  email?: string
  website?: string
  is_active?: boolean
}

export interface UpdateInstitutionData {
  nsm?: string | null
  name?: string
  logo?: File | null
  remove_logo?: boolean
  institution_level_id?: number
  status?: 'negeri' | 'swasta'
  address?: string
  village?: string
  sub_district?: string
  district?: string
  province?: string
  postal_code?: string
  phone?: string
  email?: string
  website?: string
  is_active?: boolean
}
