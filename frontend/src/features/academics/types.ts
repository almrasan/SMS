export interface Named { id: number; code: string; name: string }
export type Faculty = Named
export interface Department extends Named { faculty: Faculty }
export interface Programme extends Named { department: Named; duration_semesters: number; is_active: boolean }
export interface Subject extends Named { department: Named; credits: string; prerequisites: Named[] }
export interface Curriculum { id: number; version: string; is_active: boolean; programme: Named }
export interface CurriculumSubject { id: number; semester_number: number; is_core: boolean; subject: Named & { credits: string } }
export interface AcademicYear { id: number; name: string; starts_on: string; ends_on: string }
export interface Semester extends AcademicYear {
  academic_year: AcademicYear
  registration_opens_on: string
  registration_closes_on: string
}
