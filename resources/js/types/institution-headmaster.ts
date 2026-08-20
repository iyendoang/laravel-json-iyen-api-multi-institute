import { Institution } from '@/types/institution'
import { AcademicYear } from '@/types/academic-year'

export interface InstitutionHeadmaster {
  id: number
  institution_npsn: string
  institution?: Institution
  academic_year_id: string
  academic_year?: AcademicYear
  name: string
  nip?: string | null
  signature?: string | null
  created_at?: string
  updated_at?: string
  deleted_at?: string
}

export interface CreateInstitutionHeadmasterData {
  institution_npsn: string
  academic_year_id: string
  name: string
  nip?: string | null
  signature?: File | null
}

export interface UpdateInstitutionHeadmasterData {
  name?: string
  nip?: string | null
  signature?: File | null
  remove_signature?: boolean
}