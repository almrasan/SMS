import type { StoredFile } from '@/components/files/FileList'

/** updated_at is when the current file was handed in. */
export interface Submission extends StoredFile { student_id: number; updated_at: string }

export interface Assignment {
  id: number
  title: string
  instructions: string | null
  /** Institute local time, as 2027-01-31T23:59. */
  due_at: string
  submissions: Submission[]
}

export interface StudentAssignment extends Omit<Assignment, 'submissions'> {
  class: string
  is_open: boolean
  submission: Submission | null
}

export const dueLabel = (dueAt: string) => dueAt.replace('T', ' ')
export const submissionTypes = ['.pdf', '.docx', '.pptx', '.xlsx', '.jpg', '.jpeg', '.png', '.zip']
