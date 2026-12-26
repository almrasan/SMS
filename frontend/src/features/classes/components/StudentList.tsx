import { DataTable } from '@/components/common/DataTable'
import type { ClassDetail } from '../types'

export function StudentList({ section }: { section: ClassDetail }) {
  return (
    <DataTable
      rows={section.students} rowKey={({ id }) => id} empty="No students have registered yet."
      columns={[
        { header: 'Student no.', cell: (row) => row.student_number },
        { header: 'Name', cell: (row) => row.name },
      ]}
    />
  )
}
