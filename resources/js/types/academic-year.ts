
// Types untuk Academic Year
export interface AcademicYear {
  id: string
  code: string
  name: string
  active: boolean
  created_at?: string
  updated_at?: string
}

export interface CreateAcademicYearData {
  code: string
  name: string
  active?: boolean
}

export interface UpdateAcademicYearData {
  code?: string
  name?: string
  active?: boolean
}