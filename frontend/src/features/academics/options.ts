import type { OptionSource } from '@/components/resource/types'
import type { AcademicYear, Curriculum, Named, Semester } from './types'

const named = (endpoint: string): OptionSource => ({ endpoint, label: (row: Named) => `${row.code} – ${row.name}` })

export const facultyOptions = named('/admin/faculties')
export const departmentOptions = named('/admin/departments')
export const programmeOptions = named('/admin/programmes')
export const subjectOptions = named('/admin/subjects')
export const curriculumLabel = (row: Curriculum) => `${row.programme.code} – version ${row.version}`
export const yearOptions: OptionSource = { endpoint: '/admin/academic-years', label: (row: AcademicYear) => row.name }
export const semesterLabel = (row: Semester) => `${row.academic_year.name} · ${row.name}`
export const semesterOptions: OptionSource = { endpoint: '/admin/semesters', label: semesterLabel }
