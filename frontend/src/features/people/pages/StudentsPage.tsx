import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { StudentDocumentsButton } from '@/features/documents/components/StudentDocumentsButton'
import type { Student } from '../types'

const statuses = ['active', 'suspended', 'graduated', 'withdrawn'].map((value) => ({ value, label: value }))

export function StudentsPage() {
  return (
    <ResourcePage<Student>
      title="Students" singular="student" endpoint="/admin/students"
      description="Students are created by approving an admission."
      canCreate={false} canDelete={() => false}
      rowActions={(row) => <StudentDocumentsButton student={row} />}
      filter={{ name: 'status', label: 'Status', options: statuses }}
      columns={[
        { header: 'Student no.', cell: (row) => row.student_number },
        { header: 'Name', cell: (row) => row.user.name },
        { header: 'Email', cell: (row) => row.user.email },
        { header: 'Programme', cell: (row) => row.active_enrolment?.programme.name ?? '–' },
        { header: 'Status', cell: (row) => <StatusBadge status={row.status} /> },
      ]}
      fields={[
        { name: 'phone', label: 'Phone', required: false },
        { name: 'address', label: 'Address', type: 'textarea', required: false },
        { name: 'status', label: 'Status', type: 'select', options: statuses },
      ]}
    />
  )
}
