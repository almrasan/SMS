import type { Named } from '@/features/academics/types'

export interface Account { id: number; name: string; email: string; is_active: boolean }
export interface UserRow extends Account { roles: { id: number; name: string }[] }
export interface Lecturer { id: number; staff_number: string; title: string | null; phone: string | null; user: Account; department: Named }
export interface Student {
  id: number
  student_number: string
  status: string
  user: Account
  active_enrolment: { programme: Named; curriculum: { version: string } } | null
}
