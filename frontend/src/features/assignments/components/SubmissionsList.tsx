import { DataTable } from '@/components/common/DataTable'
import { DownloadButton } from '@/components/common/DownloadButton'
import type { ClassStudent } from '@/features/classes/types'
import type { Assignment } from '../types'

interface Props {
  assignment: Assignment
  students: ClassStudent[]
  endpoint: string
}

export function SubmissionsList({ assignment, students, endpoint }: Props) {
  const rows = students.map((student) => ({
    ...student, submission: assignment.submissions.find(({ student_id }) => student_id === student.id),
  }))
  return (
    <DataTable
      rows={rows} rowKey={({ id }) => id} empty="No students have registered yet."
      columns={[
        { header: 'Student', cell: (row) => <>{row.name}<br /><span className="text-muted-foreground">{row.student_number}</span></> },
        { header: 'Submitted', cell: ({ submission }) => (submission ? new Date(submission.updated_at).toLocaleString() : 'Not yet') },
        {
          header: 'File',
          cell: ({ student_number, submission }) => submission && (
            <DownloadButton label="Download" url={`${endpoint}/submissions/${submission.id}/download`} filename={`${student_number}-${submission.original_name}`} />
          ),
        },
      ]}
    />
  )
}
