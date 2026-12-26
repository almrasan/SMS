export type FilterName =
  | 'programme_id' | 'academic_year_id' | 'semester_id' | 'student_status' | 'admission_status' | 'from' | 'to'

export type Filters = Partial<Record<FilterName, string>>

export interface ReportDefinition {
  key: string
  title: string
  filters: FilterName[]
}

export interface ReportData {
  title: string
  columns: string[]
  rows: (string | number)[][]
  total: number
}
