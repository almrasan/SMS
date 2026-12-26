import { ActionButton } from '@/components/common/ActionButton'
import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { programmeOptions, yearOptions } from '@/features/academics/options'
import type { AcademicYear, Named } from '@/features/academics/types'

interface Admission {
  id: number
  application_number: string
  name: string
  email: string
  status: string
  rejection_reason: string | null
  programme: Named
  academic_year: AcademicYear
}

const isPending = (row: Admission) => row.status === 'pending'

export function AdmissionsPage() {
  return (
    <ResourcePage<Admission>
      title="Admissions" singular="application" endpoint="/admin/admissions"
      description="Approving an application creates the student record and account. An administrator then issues a password from the Users page."
      filter={{ name: 'status', label: 'Status', options: ['pending', 'approved', 'rejected'].map((value) => ({ value, label: value })) }}
      canEdit={isPending} canDelete={isPending}
      columns={[
        { header: 'Application', cell: (row) => row.application_number },
        { header: 'Name', cell: (row) => row.name },
        { header: 'Email', cell: (row) => row.email },
        { header: 'Programme', cell: (row) => `${row.programme.code} (${row.academic_year.name})` },
        {
          header: 'Status',
          cell: (row) => (
            <>
              <StatusBadge status={row.status} />
              {row.rejection_reason && <p className="mt-1 text-xs text-muted-foreground">{row.rejection_reason}</p>}
            </>
          ),
        },
      ]}
      fields={[
        { name: 'name', label: 'Full name' },
        { name: 'email', label: 'Email', type: 'email' },
        { name: 'phone', label: 'Phone', required: false },
        { name: 'date_of_birth', label: 'Date of birth', type: 'date' },
        { name: 'address', label: 'Address', type: 'textarea', required: false },
        { name: 'programme_id', label: 'Programme', type: 'select', options: programmeOptions },
        { name: 'academic_year_id', label: 'Academic year', type: 'select', options: yearOptions },
      ]}
      rowActions={(row) => isPending(row) && (
        <>
          <ActionButton
            label="Approve" variant="default" url={`/admin/admissions/${row.id}/approve`}
            title={`Approve ${row.name}?`} description="This creates a student number, account and programme enrolment."
          />
          <ActionButton
            label="Reject" withReason url={`/admin/admissions/${row.id}/reject`}
            title={`Reject ${row.name}?`} description="The decision and reason are kept on record."
          />
        </>
      )}
    />
  )
}
