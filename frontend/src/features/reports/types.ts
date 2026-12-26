export type FilterName =
  | 'programme_id' | 'department_id' | 'subject_id' | 'class_section_id' | 'student_number' | 'academic_year_id' | 'semester_id' | 'student_status' | 'admission_status'
  | 'ticket_status' | 'account_status' | 'from' | 'to'

export type Filters = Partial<Record<FilterName, string>>

export interface ReportDefinition {
  key: string
  group: string
  title: string
  filters: FilterName[]
}

export interface ReportData {
  title: string
  columns: string[]
  rows: (string | number)[][]
  total: number
}
