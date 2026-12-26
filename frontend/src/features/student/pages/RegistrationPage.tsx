import { ActionButton } from '@/components/common/ActionButton'
import { DataTable, type Column } from '@/components/common/DataTable'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { useRecord } from '@/hooks/useApi'

interface Registration {
  id: number
  code: string
  subject: string
  credits: string
  section: string
  semester: string
  lecturer: string
  timetable: string | null
}
interface AvailableClass extends Registration { places_left: number; blocked_reason: string | null }

const columns: Column<Registration>[] = [
  { header: 'Subject', cell: (row) => `${row.code} – ${row.subject} (${row.section})` },
  { header: 'Credits', cell: (row) => row.credits },
  { header: 'Semester', cell: (row) => row.semester },
  { header: 'Lecturer', cell: (row) => row.lecturer },
  { header: 'Timetable', cell: (row) => row.timetable ?? '–' },
]

export function RegistrationPage() {
  const registered = useRecord<Registration[]>('/student/registrations')
  const available = useRecord<AvailableClass[]>('/student/available-classes')
  return (
    <>
      <PageHeader title="Registration" />
      <h2 className="mb-3 text-lg font-semibold">My subjects</h2>
      <QueryState query={registered}>
        {(rows) => (
          <DataTable
            rows={rows} rowKey={({ id }) => id} empty="You have not registered for any subjects."
            columns={[...columns, { header: 'Actions', cell: (row) => <ActionButton label="Drop" method="delete" url={`/student/registrations/${row.id}`} title={`Drop ${row.subject}?`} description="You can register again while registration is open." /> }]}
          />
        )}
      </QueryState>
      <h2 className="mt-8 mb-3 text-lg font-semibold">Classes open for registration</h2>
      <QueryState query={available}>
        {(rows) => (
          <DataTable<AvailableClass>
            rows={rows} rowKey={({ id }) => id} empty="Registration is not open right now."
            columns={[
              ...columns,
              { header: 'Places left', cell: (row) => row.places_left },
              {
                header: 'Actions',
                cell: (row) => row.blocked_reason
                  ? <span className="text-sm whitespace-normal text-muted-foreground">{row.blocked_reason}</span>
                  : <ActionButton label="Register" variant="default" url="/student/registrations" data={{ class_section_id: row.id }} title={`Register for ${row.subject}?`} description={`${row.credits} credits with ${row.lecturer}.`} />,
              },
            ]}
          />
        )}
      </QueryState>
    </>
  )
}
