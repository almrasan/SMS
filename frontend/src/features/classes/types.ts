import type { Named, Semester } from '@/features/academics/types'

export type ResultsStatus = 'draft' | 'submitted' | 'approved' | 'published'

export interface ClassSection {
  id: number
  code: string
  capacity: number
  timetable: string | null
  results_status: ResultsStatus
  results_note: string | null
  registrations_count: number
  subject: Named & { credits: string }
  semester: Semester
}

export interface AdminClassSection extends ClassSection {
  lecturer: { user: { name: string } }
}

export interface ClassStudent { id: number; student_number: string; name: string }
export interface ClassSession {
  id: number
  held_on: string
  starts_at: string
  topic: string | null
  attendance_records: { student_id: number; status: string }[]
}
export interface Assessment {
  id: number
  name: string
  weight: string
  max_marks: string
  marks: { student_id: number; marks: string }[]
}
export interface ClassDetail extends ClassSection {
  students: ClassStudent[]
  sessions: ClassSession[]
  assessments: Assessment[]
}
