export interface InstitutionLevel {
  id: number
  code: string
  name: string
  ministry: 'kemendikbud' | 'kemenag'
  created_at?: string
  updated_at?: string
}

export interface CreateInstitutionLevelData {
  code: string
  name: string
  ministry: 'kemendikbud' | 'kemenag'
}

export interface UpdateInstitutionLevelData {
  code?: string
  name?: string
  ministry?: 'kemendikbud' | 'kemenag'
}
